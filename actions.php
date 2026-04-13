<?php
$db = new PDO("mysql:host=localhost;dbname=myweb;charset=utf8", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function protect($str){
    return htmlentities(strip_tags(trim($str)));
}

function mkPass($pass, $time){
    return hash_pbkdf2("sha256", $pass, $time, 1000);
}

/* ================= РЕГИСТРАЦИЯ ================= */

if ($_REQUEST['action'] === 'signup') {

    if (empty($_POST['login']) || empty($_POST['password']) || empty($_POST['confirm'])) {
        header("Location: register.php?error=required");
        exit();
    }

    if (strlen($_POST['login']) < 4) {
        header("Location: register.php?error=too_short_login");
        exit();
    }

    if (strlen($_POST['password']) < 6) {
        header("Location: register.php?error=too_short_pass");
        exit();
    }

    if ($_POST['password'] !== $_POST['confirm']) {
        header("Location: register.php?error=not_match");
        exit();
    }

    $login = protect($_POST['login']);

    $q = $db->prepare("SELECT id FROM users WHERE login=? LIMIT 1");
    $q->execute([$login]);
    if ($q->fetch()) {
        header("Location: register.php?error=busy");
        exit();
    }

    $signup_date = date('Y-m-d H:i:s');
    $last_enter  = $signup_date;
    $pass_hash  = mkPass($_POST['password'], strtotime($signup_date));

    $q = $db->prepare("
        INSERT INTO users (login, password, signup_date, last_enter)
        VALUES (?, ?, ?, ?)
    ");

    if ($q->execute([$login, $pass_hash, $signup_date, $last_enter])) {
        header("Location: login.php");
        exit();
    } else {
        die("Ошибка записи пользователя.");
    }
}

/* ================= ВХОД ================= */

if ($_REQUEST['action'] === 'login') {

    if (empty($_REQUEST['login']) || empty($_REQUEST['password'])) {
        header("location: login.php?error=required");
        exit();
    }

    $login = protect($_REQUEST['login']);

    $query = $db->prepare("SELECT id, password, signup_date FROM users WHERE login=? LIMIT 1");
    $query->execute([$login]);
    $result = $query->fetch();

    $user_id     = $result['id'] ?? null;
    $pass_hash   = $result['password'] ?? null;
    $signup_date = $result['signup_date'] ?? null;

    if (!$pass_hash || $pass_hash !== mkPass($_REQUEST['password'], strtotime($signup_date))) {
        header("location: login.php?error=incorrect");
        exit();
    }

    session_start();
    $new_session_hash = hash('sha256', rand(0, 999) . $_SERVER['REQUEST_TIME']);

    $query = $db->prepare("DELETE FROM users_sessions WHERE user_id=?");
    $query->execute([$user_id]);

    $query = $db->prepare("
        INSERT INTO users_sessions VALUES (NULL, ?, ?, ?)
    ");

    if ($query->execute([$user_id, $new_session_hash, date('Y-m-d H:i:s')])) {
        $_SESSION['id']   = $user_id;
        $_SESSION['hash'] = $new_session_hash;
        header("Location: index.php");
        exit();
    }
}

/* ========== ДАТЫ КОНЦЕРТОВ ========= */

if($_REQUEST['action'] === 'get_tour_date'){

    if(empty($_REQUEST['tour_id'])){
        echo json_encode("Не указан идентификатор концерта");
        exit();
    }

    $tour_id = intval($_REQUEST['tour_id']);

    $query = $db->prepare("
        SELECT date FROM schedule 
        WHERE tour_id=? AND date>=CURDATE()
        ORDER BY date ASC
    ");

    $query->execute([$tour_id]);
    $result = [];

    foreach($query->fetchAll() as $row){
        $result[] = [
            'value' => $row['date'],                       // Y-m-d
            'label' => date('d.m.Y', strtotime($row['date'])) // для отображения
        ];

    }

    echo json_encode($result);
}
if ($_REQUEST['action'] === 'check_seats') {

    $tour_id    = intval($_POST['tour_id']);
    $tour_date  = $_POST['tour_date']; // формат Y-m-d
    $tour_seats = intval($_POST['tour_seats']);

    $query = $db->prepare("
        SELECT s.id, t.seats
        FROM schedule s
        JOIN tours t ON t.id = s.tour_id
        WHERE s.tour_id=? AND s.date=?
    ");
    $query->execute([$tour_id, $tour_date]);
    $schedule = $query->fetch();

    if (!$schedule) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Дата концерта не найдена']);
        exit();
    }

    $schedule_id = $schedule['id'];
    $total_seats = $schedule['seats'];

    $query = $db->prepare("
        SELECT IFNULL(SUM(seats),0) AS booked
        FROM orders
        WHERE schedule_id=?
    ");
    $query->execute([$schedule_id]);
    $booked = (int)$query->fetch()['booked'];

    header('Content-Type: application/json');

    if ($tour_seats > ($total_seats - $booked)) {
        echo json_encode([
            'error' => 'Запрошено больше билетов, чем доступно'
        ]);
    } else {
        echo json_encode([
            'success' => true
        ]);
    }
    exit();
}


/* ======== ЗАКАЗ ======== */

if($_REQUEST['action'] === 'order'){

    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
              strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    session_start();

    if(!isset($_SESSION['id'], $_SESSION['hash'])){
        if($isAjax){
            echo json_encode(['error' => 'Вы должны войти в систему']);
        } else {
            header('location: login.php');
        }
        exit();
    }

    $query = $db->prepare("
        SELECT COUNT(id) AS cnt, user_id 
        FROM users_sessions 
        WHERE user_id=? AND session_hash=?
    ");
    $query->execute([$_SESSION['id'], $_SESSION['hash']]);
    $session = $query->fetch();

    if(!$session['cnt']){
        if($isAjax){
            echo json_encode(['error' => 'Сессия недействительна']);
        } else {
            header('location: login.php?error=incorrect');
        }
        exit();
    }

    $tour_id    = intval($_REQUEST['tour_id']);
    $tour_date  = date('Y-m-d', strtotime($_REQUEST['tour_date']));
    $tour_seats = intval($_REQUEST['tour_seats']);

    if ($tour_seats <= 0) {
        if($isAjax){
            echo json_encode(['error' => 'Некорректное количество билетов']);
        } else {
            header('location: ticket.php?error=1');
        }
        exit();
    }

    $query = $db->prepare("
        SELECT s.id, t.seats 
        FROM schedule s
        JOIN tours t ON t.id = s.tour_id
        WHERE s.tour_id=? AND s.date=?
    ");
    $query->execute([$tour_id, $tour_date]);
    $schedule = $query->fetch();

    if(!$schedule){
        if($isAjax){
            echo json_encode(['error' => 'Дата концерта не найдена']);
        } else {
            header('location: ticket.php?error=3');
        }
        exit();
    }

    $schedule_id = $schedule['id'];
    $total_seats = $schedule['seats'];

    $query = $db->prepare("
        SELECT IFNULL(SUM(seats), 0) AS booked
        FROM orders
        WHERE schedule_id=?
    ");
    $query->execute([$schedule_id]);
    $booked = $query->fetch()['booked'];

    $free_seats = $total_seats - $booked;

    if ($tour_seats > $free_seats) {
        if($isAjax){
            echo json_encode(['error' => 'Недостаточно свободных мест']);
        } else {
            header('location: ticket.php?error=2');
        }
        exit();
    }

    $query = $db->prepare("INSERT INTO orders VALUES (NULL, ?, ?, ?, ?)");

    if($query->execute([$tour_id, $schedule_id, $session['user_id'], $tour_seats])){
        if($isAjax){
            echo json_encode(['success' => true]);
        } else {
            header('location: ticket.php?success');
        }
        exit();
    } else {
        if($isAjax){
            echo json_encode(['error' => 'Не удалось сохранить бронь']);
        } else {
            header('location: ticket.php?error=3');
        }
        exit();
    }
}
/* ===== УДАЛЕНИЕ ЗАКАЗА ===== */
if ($_REQUEST['action'] === 'delete_order') {

    session_start();

    if (!isset($_SESSION['id'], $_SESSION['hash'])) {
        header('Location: login.php');
        exit();
    }

    $order_id = intval($_POST['order_id']);

    // Проверяем, что заказ принадлежит текущему пользователю
    $query = $db->prepare("SELECT user_id FROM orders WHERE id=?");
    $query->execute([$order_id]);
    $order = $query->fetch();

    if (!$order || $order['user_id'] != $_SESSION['id']) {
        die("Ошибка: попытка удаления чужого заказа или несуществующего.");
    }

    // Удаляем заказ
    $query = $db->prepare("DELETE FROM orders WHERE id=?");
    $query->execute([$order_id]);

    // Редирект обратно на страницу заказов
    header('Location: view_orders.php');
    exit();
}

?>

<?php
// 1. Проверка параметра page
if (!isset($_GET['page']) || !is_numeric($_GET['page'])) {
    die('Концерт не выбран');
}

$tour_id = (int)$_GET['page'];

// 2. Подключение к БД
$host = 'localhost';
$db   = 'myweb';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset('utf8');

if ($conn->connect_error) {
    die('Ошибка подключения к базе данных');
}

// 3. Получение данных о концерте
$stmt = $conn->prepare(
    "SELECT title, seats, description 
     FROM tours 
     WHERE id = ?"
);
$stmt->bind_param("i", $tour_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Концерт не найден');
}

$tour = $result->fetch_assoc();
$title = $tour['title'];
$total_seats = (int)$tour['seats'];
$description = $tour['description'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Концерт — <?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="css/style-afisha.css">
</head>
<body>

<header>
    <div class="header-wrapper">
        <div class="logo">CROWN</div>
        <nav>
            <ul>
                <li><a href="index.php">Главная</a></li>
                <li><a href="afisha.php">Афиша</a></li>
                <li><a href="about.html">О нас</a></li>
                <li><a href="ticket.php">Бронирование</a></li>
                <li><a href="contackts.html">Контакты</a></li>
                <li><a href="login.php">Вход</a></li>
                <li><a href="view_orders.php">Мои заказы</a></li>
            </ul>
        </nav>
    </div>
</header>
<?php include_once('user.php'); ?>
<div class="user-overlay">
    <?php if ($user_name): ?>
        <span>👤 <?= htmlspecialchars($user_name) ?></span>
        <a href="logout.php">Выйти</a>
    <?php else: ?>
        <a href="login.php">Войти</a>
        <span> | </span>
        <a href="register.php">Регистрация</a>
    <?php endif; ?>
</div>
<main>
<section class="tour-description">

    <h2><?= htmlspecialchars($title) ?></h2>

    <div class="description">
        <?= $description ?>
    </div>

    <h3>Даты концерта</h3>

    <?php
    $stmt = $conn->prepare(
        "SELECT id, date 
         FROM schedule 
         WHERE tour_id = ? AND date > CURDATE()
         ORDER BY date"
    );
    $stmt->bind_param("i", $tour_id);
    $stmt->execute();
    $dates = $stmt->get_result();

    if ($dates->num_rows === 0) {
        echo '<p>Нет доступных дат</p>';
    } else {
        echo '<ul>';
        while ($row = $dates->fetch_assoc()) {

            $schedule_id = (int)$row['id'];

            $stmt2 = $conn->prepare(
                "SELECT SUM(seats) AS busy 
                 FROM orders 
                 WHERE schedule_id = ?"
            );
            $stmt2->bind_param("i", $schedule_id);
            $stmt2->execute();
            $busy_result = $stmt2->get_result()->fetch_assoc();

            $busy_seats = (int)$busy_result['busy'];
            $free_seats = $total_seats - $busy_seats;

            echo '<li>';
            echo htmlspecialchars($row['date']) . ' — доступно мест: ' . $free_seats;
            echo '</li>';
        }
        echo '</ul>';
    }
    ?>

    <?php if ($dates->num_rows > 0): ?>
        <h3>Забронировать билеты</h3>

        <form id="concert_order_form">
            <input type="hidden" name="action" value="order">
            <input type="hidden" name="tour_id" value="<?= $tour_id ?>">

            <label>
                Дата концерта:
                <select name="tour_date" required>
                    <option value="">Выберите дату</option>
                    <?php
                    $dates->data_seek(0);
                    while ($row = $dates->fetch_assoc()):
                    ?>
                        <option value="<?= htmlspecialchars($row['date']) ?>">
                            <?= htmlspecialchars($row['date']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>

            <br><br>

            <label>
                Количество билетов:
                <input type="number" name="tour_seats" min="1" required>
            </label>

            <br><br>

            <button type="submit">Забронировать</button>
        </form>

        <div class="order-message"></div>
    <?php endif; ?>

</section>
</main>

<footer>
    <p>© CROWN Concert Hall</p>
</footer>
<script src="js/jquery-3.7.1.js"></script>
<script src="js/order_tour.js"></script>


</body>
</html>

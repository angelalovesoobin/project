<?php
include_once('user.php'); // подключение $user_name и сессии

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Проверка авторизации
if (!isset($_SESSION['id'], $_SESSION['hash'])) {
    header('Location: login.php');
    exit;
}

try {
    $db = new PDO("mysql:host=localhost;dbname=myweb;charset=utf8", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД");
}

// Проверка валидности сессии
$query = $db->prepare("SELECT COUNT(id) AS cnt FROM users_sessions WHERE user_id=? AND session_hash=?");
$query->execute([$_SESSION['id'], $_SESSION['hash']]);
$session = $query->fetch();
if (!$session['cnt']) {
    header('Location: login.php');
    exit;
}

// Получение заказов текущего пользователя
$query = $db->prepare("
    SELECT 
        o.id AS order_id,
        t.title AS tour_title,
        s.date,
        o.seats
    FROM orders o
    JOIN schedule s ON o.schedule_id = s.id
    JOIN tours t ON o.tour_id = t.id
    WHERE o.user_id=?
    ORDER BY s.date ASC
");
$query->execute([$_SESSION['id']]);
$orders = $query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои заказы — CROWN Concert Hall</title>
    <link rel="stylesheet" href="css/style-view.css">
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
<h1>Мои заказы</h1>

<?php if (!$orders): ?>
    <p>У вас пока нет заказов.</p>
<?php else: ?>
    <div class="orders-list">
        <?php foreach ($orders as $order): 
            $is_past = strtotime($order['date']) < time();
        ?>
            <div class="order-item <?= $is_past ? 'past' : 'active' ?>" id="order-<?= $order['order_id'] ?>">
                
                <div class="order-info">
                    <span>
                        <?= htmlspecialchars($order['tour_title']) ?>
                        | Дата: <?= $order['date'] ?>
                        | Мест: <?= $order['seats'] ?>
                    </span>
                </div>


                <?php if (!$is_past): ?>
                    <a
                        href="confirm_delete.php?id=<?= $order['order_id'] ?>"
                        class="delete-btn"
                        onclick="return confirm('Вы действительно хотите удалить заказ?');"
                    >
                        Удалить
                    </a>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</main>


<script src="js/jquery-3.7.1.js"></script>
</body>
</html>

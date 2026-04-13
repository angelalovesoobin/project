<?php
include_once('user.php');
if (!isset($user_name)) {
    header('Location: login.php');
    exit;
}
?>


<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Покупка билета — CROWN Concert Hall</title>
    <link rel="stylesheet" href="css/style-tic.css">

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
                <script src="js/jquery-3.7.1.js"></script>
                <script src="js/order.js"></script>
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
    <h1>Покупка билета</h1>
    <?php
        if (isset($_GET['error'])) {
            switch ($_GET['error']) {
                case 1:
                    echo "<p class='error'>Заполнены не все поля.</p>";
                    break;
                case 2:
                    echo "<p class='error'>Выбрано недопустимое число мест.</p>";
                    break;
                case 3:
                    echo "<p class='error'>Ошибка выполнения запроса.</p>";
                    break;
            }
        }

        if (isset($_GET['success'])) {
            echo "<p class='success'>Ваш заказ успешно оформлен!</p>";
        }
    ?>

    <?php
    try {
        $db = new PDO(
            'mysql:host=localhost;dbname=myweb;charset=utf8',
            'root',
            ''
        );
    } catch (PDOException $e) {
        die("Ошибка подключения к БД");
    }
    ?>
    <?php
    $query = $db->query("SELECT id, title FROM tours");
    $tours = $query->fetchAll();

    if (count($tours)) {
        echo "<form action='actions.php?action=order' method='post' id='order_form'>";

        echo "<p>
            <select name='tour_id'>
                <option value='0' selected>— Выберите концерт —</option>";
        foreach ($tours as $tour) {
            echo "<option value='{$tour['id']}'>{$tour['title']}</option>";
        }
        echo "</select>
        </p>";

        echo "<p>
            <select name='tour_date'></select>
        </p>";

        echo "<p>
            <input type='number' name='tour_seats' placeholder='Введите количество билетов' required>
        </p>";

        echo "<p>
            <button id='submit_order_form'>Оформить заказ</button>
        </p>";

        echo "</form>";
    } else {
        echo "<p>Концерты не запланированы.</p>";
    }
    ?>

    </form>
</main>

<footer>
    <p>© 2025 CROWN Concert Hall | Все права защищены</p>
</footer>

</body>
</html>

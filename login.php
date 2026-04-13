<?php
$error = "";
if(isset($_REQUEST['error'])) {
    switch($_REQUEST['error']) {
        case 'required':
            $error = 'Все поля обязательны к заполнению. Попробуйте еще раз.';
            break;

        case 'incorrect':
            $error = 'Неверное сочетание имени и пароля. Доступ запрещен.';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — CROWN Concert Hall</title>
    <link rel="stylesheet" href="css/style-login.css">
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
    <h1>Вход в аккаунт</h1>

    <?php if(!empty($error)): ?>
        <p style="color:red; font-weight:bold;"><?= $error ?></p>
    <?php endif; ?>

    <form method="post" action="actions.php?action=login">
        <input type="text" name="login" placeholder="Введите Логин" required>
        <input type="password" name="password" placeholder="Введите пароль" required>
        <button type="submit">Войти</button>

        <div class="register-link">
            <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
        </div>
    </form>
</main>

<footer>
    <p>© 2025 CROWN Concert Hall | Все права защищены</p>
</footer>

</body>
</html>

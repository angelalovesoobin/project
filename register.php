<?php
$error = "";
if(isset($_GET['error'])) {
    switch($_GET['error']) {
        case 'busy': $error = 'Указанный вами логин уже зарегистрирован в системе. Используйте другой.'; break;
        case 'not_match': $error = 'Введенные пароли не совпадают. Попробуйте еще раз.'; break;
        case 'too_short_pass': $error = 'Пароль не должен быть короче шести символов. Попробуйте еще раз.'; break;
        case 'too_short_login': $error = 'Логин не должен быть короче четырех символов. Попробуйте еще раз.'; break;
        case 'required': $error = 'Все поля обязательны к заполнению. Попробуйте еще раз.'; break;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="css/style-register.css">
<title>Регистрация — CROWN</title>
</head>
<body>
<div class="register-container">
    <h2>Регистрация</h2>
    <!-- Вывод ошибки -->
    <div id="error-message"><?php echo $error; ?></div>

    <form action="actions.php?action=signup" method="post">
        <input type="text" name="login" placeholder="Логин" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Пароль" required>
        <input type="password" name="confirm" placeholder="Подтвердите пароль" required>
        <button type="submit">Зарегистрироваться</button>
    </form>
    <a href="login.php">Уже есть аккаунт?</a>
</div>
</body>
</html>

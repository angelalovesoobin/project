<?php
session_start();

if (!isset($_SESSION['id'], $_SESSION['hash'])) {
    die("Не авторизован");
}

if (!isset($_POST['id']) || !ctype_digit($_POST['id'])) {
    die("Некорректные данные");
}

$orderId = (int)$_POST['id'];

$db = new PDO("mysql:host=localhost;dbname=myweb;charset=utf8", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Проверка владельца заказа
$stmt = $db->prepare("
    DELETE FROM orders
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$orderId, $_SESSION['id']]);

if ($stmt->rowCount() === 0) {
    die("Удаление запрещено");
}

header("Location: view_orders.php");
exit;

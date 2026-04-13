<?php
session_start();

if (!isset($_SESSION['id'], $_SESSION['hash'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Некорректный запрос");
}

$orderId = (int)$_GET['id'];

$db = new PDO("mysql:host=localhost;dbname=myweb;charset=utf8", "root", "");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Проверка: заказ принадлежит пользователю
$stmt = $db->prepare("
    SELECT o.id, t.title, s.date, o.seats
    FROM orders o
    JOIN tours t ON o.tour_id = t.id
    JOIN schedule s ON o.schedule_id = s.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $_SESSION['id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Доступ запрещён");
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Подтверждение удаления</title>
</head>
<body>

<h2>Подтвердите удаление заказа</h2>

<p>
    <?= htmlspecialchars($order['title']) ?><br>
    Дата: <?= $order['date'] ?><br>
    Мест: <?= $order['seats'] ?>
</p>

<form method="post" action="delete_order.php">
    <input type="hidden" name="id" value="<?= $orderId ?>">
    <button type="submit">Удалить</button>
    <a href="view_orders.php">Отмена</a>
</form>

</body>
</html>

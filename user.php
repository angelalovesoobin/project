<?php
session_start();

$user_name = null;

if (isset($_SESSION['id']) && isset($_SESSION['hash'])) {

    try {
        $db = new PDO('mysql:host=localhost;dbname=myweb;charset=utf8', 'root', '');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e){
        die("Не удалось подключиться к БД, ошибка: $e");
    }

    $q = $db->prepare("
        SELECT COUNT(id) AS cnt, user_id
        FROM users_sessions
        WHERE user_id = ? AND session_hash = ?
    ");
    $q->execute([$_SESSION['id'], $_SESSION['hash']]);
    $result = $q->fetch(PDO::FETCH_ASSOC);

    if (!$result['cnt']) {
        session_destroy();
        header('Location: login.php?error=incorrect');
        exit();
    }

    $user_id = $result['user_id'];

    $q = $db->prepare("SELECT login FROM users WHERE id = ?");
    $q->execute([$user_id]);
    $user = $q->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $user_name = $user['login']; // ← ВАЖНО
    }
}

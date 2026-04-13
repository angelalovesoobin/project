<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Афиша — CROWN Concert Hall</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
    <h1>Афиша мероприятий</h1>

    <div class="concert-list">

<?php
try {
    $db = new PDO(
        'mysql:host=localhost;dbname=myweb;charset=utf8',
        'root',
        ''
    );
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

/*
 Берём:
 - дату концерта
 - id расписания (нужно для orders)
 - данные концерта
*/
$qtext = "
SELECT 
    schedule.date,
    schedule.id AS schedule_id,
    tours.id AS tour_id,
    tours.title,
    tours.seats,
    tours.image
FROM schedule
JOIN tours ON schedule.tour_id = tours.id
WHERE schedule.date > CURDATE()
ORDER BY schedule.date ASC
";

$query = $db->prepare($qtext);

if ($query->execute()) {

    $result = $query->fetchAll();

    if (count($result)) {

        foreach ($result as $tour) {

            /* формат даты */
            $date = date('d.m.Y', strtotime($tour['date']));

            /* считаем занятые места */
            $qBusy = $db->prepare(
                "SELECT seats FROM orders WHERE tour_id=? AND schedule_id=?"
            );
            $qBusy->execute([
                $tour['tour_id'],
                $tour['schedule_id']
            ]);

            $busy = 0;
            $orders = $qBusy->fetchAll();
            foreach ($orders as $order) {
                $busy += intval($order['seats']);
            }

            $free = intval($tour['seats']) - $busy;
            if ($free < 0) $free = 0;
            ?>

            <div class="concert">
                <img src="<?= htmlspecialchars($tour['image']) ?>"
                     alt="<?= htmlspecialchars($tour['title']) ?>">

                <div class="concert-content">
                    <h3><?= htmlspecialchars($tour['title']) ?></h3>

                    <p>
                        <strong>Дата:</strong> <?= $date ?>
                    </p>

                    <p>
                        <strong>Мест:</strong>
                        <?= $free ?> / <?= $tour['seats'] ?>
                    </p>

                    <a href="tour_description.php?page=<?= $tour['tour_id'] ?>"
                       class="ticket-button">
                        Подробнее
                    </a>
                </div>
            </div>

            <?php
        }

    } else {
        echo "<p>Ближайших мероприятий нет.</p>";
    }

} else {
    echo "<p>Ошибка выполнения запроса.</p>";
}
?>

    </div>
</main>

<footer>
    <p>© 2025 CROWN Concert Hall | Все права защищены</p>
</footer>

</body>
</html>

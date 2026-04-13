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

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CROWN — Концертный зал</title>
    <link rel="stylesheet" href="css/style.css">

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


    <section class="hero">
        <h1>CROWN</h1>
        <p>Концертный зал, где рождается музыка</p>
        <a href="afisha.php">Афиша</a>
        <a href="ticket.php">Бронирование</a>
    

    </section>
    

    <section id="events">
        <h2>Ближайшие концерты</h2>
        <div class="events">

        <?php
        $query = $db->prepare("
            SELECT tours.id, tours.title, tours.image, schedule.date
            FROM tours
            JOIN schedule ON schedule.tour_id = tours.id
            WHERE schedule.date >= CURDATE()
            ORDER BY schedule.date ASC
            LIMIT 3
        ");

        if ($query->execute()) {
            $events = $query->fetchAll();

            foreach ($events as $event) {
                $date = date('d.m.Y', strtotime($event['date']));
                ?>
                <div class="event">
                    <img src="<?= htmlspecialchars($event['image']) ?>" alt="<?= htmlspecialchars($event['title']) ?>">
                    <div class="event-content">
                        <h3><?= htmlspecialchars($event['title']) ?></h3>
                        <p><?= $date ?></p>
                        <a href="tour_description.php?page=<?= $event['id'] ?>" class="more-btn">
                            Подробнее
                        </a>
                    </div>
                </div>
                <?php
            }
        } else {
            echo "<p>Не удалось загрузить ближайшие концерты.</p>";
        }
        ?>

        </div>
    </section>

    

    <section id="about">
        <h2>О зале CROWN</h2>
        <p>
            Концертный зал CROWN — современная площадка для живой музыки, фестивалей и частных мероприятий. 
            Мы создаём атмосферу, где музыка соединяет артистов и зрителей. 
            У нас проходят концерты мировых звёзд, камерные вечера и уникальные шоу.
        </p>
    </section>
    

    <footer>
        <p>© 2025 CROWN Concert Hall | Все права защищены</p>
        <p>
            <a href="#">VK</a> | 
            <a href="#">Instagram</a> | 
            <a href="#">YouTube</a>
        </p>
    </footer>

</body>
</html>

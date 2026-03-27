<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Получаем услуги из БД
$services = getServices($pdo);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Автосервис "DeluxeService" - Профессиональный ремонт автомобилей</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="logo">
                     <img src="assets/images/logo.png" alt="DeluxeService Logo" class="logo-icon">
                    <span class="logo-text">DeluxeService</span>
                </div>
                <ul class="nav-menu">
                    <li><a href="index.php" class="active">Главная</a></li>
                    <li><a href="services.php">Услуги</a></li>
                    <li><a href="products.php">Товары</a></li>
                    <li><a href="about.php">О нас</a></li>
                    <li><a href="contact.php">Контакты</a></li>
                </ul>
                <div class="nav-auth">
                    <?php if (isUserLoggedIn()): ?>
                        <a href="profile.php" class="user-greeting" style="color: #1d3557; text-decoration: none;">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></a>
                        <a href="logout.php" class="btn-logout">Выйти</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-login">Вход</a>
                        <a href="register.php" class="btn-register">Регистрация</a>
                    <?php endif; ?>
                </div>
                <div class="nav-phone">
                    <span class="phone-icon">📞</span>
                    <a href="tel:+79001234567">+7 (900) 123-45-67</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-video">
                <video autoplay muted loop playsinline id="bg-video" poster="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1920 1080'%3E%3Crect fill='%231d3557' width='1920' height='1080'/%3E%3C/svg%3E">
                    <source src="assets\video\background.mp4"" type="video/mp4">
                </video>
                <div class="hero-overlay"></div>
            </div>
            <div class="hero-content">
                <h1>Профессиональный ремонт автомобилей</h1>
                <p>Качественный сервис с гарантией на все работы</p>
                <a href="booking.php" class="btn btn-primary">Записаться на сервис</a>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h2>Почему выбирают нас</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">⏱️</div>
                        <h3>Быстрый сервис</h3>
                        <p>Ремонт в кратчайшие сроки без потери качества</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">✅</div>
                        <h3>Гарантия</h3>
                        <p>Гарантия на все виды работ до 2 лет</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">🔬</div>
                        <h3>Диагностика</h3>
                        <p>Бесплатная компьютерная диагностика</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">👨‍🔧</div>
                        <h3>Профессионалы</h3>
                        <p>Опытные мастера с сертификатами</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="services-preview">
            <div class="container">
                <h2>Наши услуги</h2>
                <div class="services-grid">
                    <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-icon"><?php echo $service['icon']; ?></div>
                        <h3><?php echo htmlspecialchars($service['title']); ?></h3>
                        <p><?php echo htmlspecialchars($service['description']); ?></p>
                        <span class="service-price">от <?php echo number_format($service['price'], 0, '', ' '); ?> ₽</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="services-more">
                    <a href="services.php" class="btn btn-secondary">Все услуги</a>
                </div>
            </div>
        </section>

        <section class="cta">
            <div class="container">
                <h2>Нужна консультация?</h2>
                <p>Позвоните нам или оставьте заявку на обратный звонок</p>
                <a href="contact.php" class="btn btn-primary">Связаться с нами</a>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>DeluxeService</h4>
                    <p>Профессиональный автосервис с 2010 года</p>
                </div>
                <div class="footer-section">
                    <h4>Контакты</h4>
                    <p>📍 г. Москва, ул. Примерная, 123</p>
                    <p>📞 +7 (900) 123-45-67</p>
                    <p>✉️ info@automaster.ru</p>
                </div>
                <div class="footer-section">
                    <h4>Режим работы</h4>
                    <p>Пн-Пт: 9:00 - 20:00</p>
                    <p>Сб-Вс: 10:00 - 18:00</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 DeluxeService. Все права защищены.</p>
            </div>
        </div>
    </footer>
</body>
</html>

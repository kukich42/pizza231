<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>О нас - Автосервис "DeluxeService"</title>
    <link rel="stylesheet" href="styles.css">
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
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="services.php">Услуги</a></li>
                    <li><a href="products.php">Товары</a></li>
                    <li><a href="about.php" class="active">О нас</a></li>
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
        <section class="page-header">
            <div class="container">
                <h1>О нас</h1>
                <p>14 лет опыта в сфере автосервиса</p>
            </div>
        </section>

        <section class="about-page">
            <div class="container">
                <div class="about-content">
                    <div class="about-text">
                        <h2>Автосервис "DeluxeService"</h2>
                        <p>Мы предоставляем полный спектр услуг по ремонту и техническому обслуживанию автомобилей всех марок. Наша команда состоит из сертифицированных специалистов с многолетним опытом работы.</p>
                        <p>Используем только современное оборудование и оригинальные запчасти. Каждый клиент получает индивидуальный подход и гарантию на выполненные работы.</p>
                        <p>Наша миссия — обеспечить безопасность и надежность вашего автомобиля на дороге.</p>
                        
                        <div class="about-stats">
                            <div class="stat-item">
                                <div class="stat-number">14+</div>
                                <div class="stat-label">Лет опыта</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">5000+</div>
                                <div class="stat-label">Клиентов в год</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">15</div>
                                <div class="stat-label">Мастеров</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number">98%</div>
                                <div class="stat-label">Довольных клиентов</div>
                            </div>
                        </div>
                    </div>
                    <div class="about-image">
                        🔧
                    </div>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h2>Наши преимущества</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">🏆</div>
                        <h3>Сертифицированные мастера</h3>
                        <p>Все наши специалисты имеют профильное образование и регулярно повышают квалификацию</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">🔧</div>
                        <h3>Современное оборудование</h3>
                        <p>Диагностика и ремонт на профессиональном оборудовании последнего поколения</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📦</div>
                        <h3>Оригинальные запчасти</h3>
                        <p>Используем только качественные запчасти от проверенных поставщиков</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">⏰</div>
                        <h3>Точные сроки</h3>
                        <p>Всегда соблюдаем оговоренные сроки ремонта</p>
                    </div>
                </div>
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

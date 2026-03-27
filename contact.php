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
    <title>Контакты - Автосервис "DeluxeService"</title>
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
                    <li><a href="about.php">О нас</a></li>
                    <li><a href="contact.php" class="active">Контакты</a></li>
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
                <h1>Контакты</h1>
                <p>Свяжитесь с нами удобным способом</p>
            </div>
        </section>

        <section class="contact-page">
            <div class="container">
                <div class="contact-grid">
                    <div class="contact-info">
                        <h3>Свяжитесь с нами</h3>
                        
                        <div class="contact-item">
                            <span>📍</span>
                            <div>
                                <h4>Адрес</h4>
                                <p>г. Москва, ул. Примерная, 123</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <span>📞</span>
                            <div>
                                <h4>Телефон</h4>
                                <p>+7 (900) 123-45-67</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <span>✉️</span>
                            <div>
                                <h4>Email</h4>
                                <p>info@automaster.ru</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <span>🕐</span>
                            <div>
                                <h4>Режим работы</h4>
                                <p>Пн-Пт: 9:00 - 20:00</p>
                                <p>Сб-Вс: 10:00 - 18:00</p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <span>💬</span>
                            <div>
                                <h4>Мессенджеры</h4>
                                <p>Telegram, WhatsApp: +7 (900) 123-45-67</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-container">
                        <h3 style="margin-bottom: 25px; color: var(--secondary);">Форма обратной связи</h3>
                        <form action="send_message.php" method="POST">
                            <div class="form-group">
                                <label for="name">Ваше имя</label>
                                <input type="text" id="name" name="name" required>
                            </div>
                            <div class="form-group">
                                <label for="phone">Телефон</label>
                                <input type="tel" id="phone" name="phone" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email">
                            </div>
                            <div class="form-group">
                                <label for="message">Сообщение</label>
                                <textarea id="message" name="message" required></textarea>
                            </div>
                            <div class="form-submit">
                                <button type="submit" class="btn btn-primary">Отправить сообщение</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="contact-map" style="margin-top: 50px;">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2245.0!2d37.6173!3d55.7558!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNDXCsDQ1JzE4LjEiTiAzN8KwMzcnMDkuNCJX!5e0!3m2!1sru!2sru!4v1234567890" 
                            allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                            title="Расположение на карте"></iframe>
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

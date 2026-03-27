<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$services = getServices($pdo);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Услуги - Автосервис "DeluxeService"</title>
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
                    <li><a href="services.php" class="active">Услуги</a></li>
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
        <section class="page-header">
            <div class="container">
                <h1>Наши услуги</h1>
                <p>Профессиональный ремонт и обслуживание автомобилей</p>
            </div>
        </section>

        <section class="search-section">
            <div class="container">
                <div class="search-box">
                    <input type="text" id="serviceSearch" placeholder="Поиск услуг..." class="search-input">
                    <span class="search-icon">🔍</span>
                </div>
            </div>
        </section>

        <section class="services-page">
            <div class="container">
                <!-- PHP данные для поиска (скрытые) -->
                <div id="servicesData" style="display:none;">
                    <?php foreach ($services as $service): ?>
                    <div class="service-item" 
                         data-title="<?php echo htmlspecialchars($service['title']); ?>"
                         data-description="<?php echo htmlspecialchars($service['description']); ?>"
                         data-icon="<?php echo $service['icon']; ?>"
                         data-price="<?php echo $service['price']; ?>"
                         data-id="<?php echo $service['id']; ?>">
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="services-full-grid" id="servicesGrid">
                    <?php foreach ($services as $service): ?>
                    <div class="service-detail-card">
                        <div class="service-icon"><?php echo $service['icon']; ?></div>
                        <h3><?php echo htmlspecialchars($service['title']); ?></h3>
                        <p><?php echo htmlspecialchars($service['description']); ?></p>
                        <span class="service-price">от <?php echo number_format($service['price'], 0, '', ' '); ?> ₽</span>
                        <br>
                        <a href="booking.php?service=<?php echo $service['id']; ?>" class="service-book-btn">Записаться →</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div id="noResults" class="no-results" style="display:none;">
                    <p>Услуги не найдены. Попробуйте изменить запрос.</p>
                </div>
            </div>
        </section>

        <section class="cta">
            <div class="container">
                <h2>Не нашли нужную услугу?</h2>
                <p>Свяжитесь с нами, и мы обязательно поможем</p>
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

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('serviceSearch');
            const servicesGrid = document.getElementById('servicesGrid');
            const noResults = document.getElementById('noResults');
            const serviceItems = document.querySelectorAll('.service-item');
            
            const cards = servicesGrid.querySelectorAll('.service-detail-card');
            
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                let visibleCount = 0;
                
                cards.forEach(card => {
                    const title = card.querySelector('h3').textContent.toLowerCase();
                    const description = card.querySelector('p').textContent.toLowerCase();
                    const price = card.querySelector('.service-price').textContent.toLowerCase();
                    
                    if (title.includes(query) || description.includes(query) || price.includes(query)) {
                        card.style.display = '';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Показываем/скрываем сообщение о отсутствии результатов
                if (visibleCount === 0) {
                    noResults.style.display = 'block';
                } else {
                    noResults.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>

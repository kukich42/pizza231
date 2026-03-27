<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$alert = getAlert();
$services = getServices($pdo);
$selectedService = isset($_GET['service']) ? getServiceById($pdo, $_GET['service']) : null;

// Если пользователь авторизован - получаем его данные
$userData = [];
if (isUserLoggedIn()) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch() ?: [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Запись на сервис - Автосервис "DeluxeService"</title>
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
                <h1>Запись на сервис</h1>
                <p>Оставьте заявку, и мы свяжемся с вами</p>
            </div>
        </section>

        <section>
            <div class="container">
                <div class="form-container">
                    <?php if ($alert): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?>">
                        <?php echo htmlspecialchars($alert['message']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <form action="process_booking.php" method="POST">
                        <?php if (isUserLoggedIn()): ?>
                            <div class="alert alert-success" style="margin-bottom: 20px;">
                                Вы авторизованы как <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>. Данные заполнены автоматически.
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="name">Ваше имя *</label>
                            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($userData['name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Телефон *</label>
                            <input type="tel" id="phone" name="phone" placeholder="+7 (999) 123-45-67" required value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" placeholder="example@mail.ru" value="<?php echo htmlspecialchars($userData['email'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="service_id">Выберите услугу *</label>
                            <select id="service_id" name="service_id" required>
                                <option value="">-- Выберите услугу --</option>
                                <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" 
                                        <?php echo ($selectedService && $selectedService['id'] == $service['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($service['title']); ?> (от <?php echo number_format($service['price'], 0, '', ' '); ?> ₽)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="car_model">Марка и модель автомобиля</label>
                            <input type="text" id="car_model" name="car_model" placeholder="Например: Toyota Camry">
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Комментарий</label>
                            <textarea id="message" name="message" placeholder="Опишите проблему или пожелания"></textarea>
                        </div>
                        
                        <div class="form-submit">
                            <button type="submit" class="btn btn-primary">Отправить заявку</button>
                        </div>
                    </form>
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

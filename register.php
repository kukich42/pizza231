<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Если уже авторизован — редирект на главную
if (isUserLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Заполните все обязательные поля';
    } elseif ($password !== $confirmPassword) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов';
    } elseif (!validateEmail($email)) {
        $error = 'Введите корректный email';
    } else {
        $result = registerUser($pdo, $name, $email, $password, $phone);
        if ($result['success']) {
            $success = 'Регистрация успешна! Теперь вы можете войти.';
        } else {
            $error = $result['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - DeluxeService</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .auth-page {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8ec 100%);
        }
        
        .auth-container {
            background: #fff;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
        }
        
        .auth-container h1 {
            color: #1d3557;
            text-align: center;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .auth-subtitle {
            text-align: center;
            color: #6c757d;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1d3557;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 15px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #1d3557;
        }
        
        .btn-primary {
            width: 100%;
            padding: 16px;
            background: #1d3557;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-primary:hover {
            background: #2d4a6f;
        }
        
        .auth-error {
            background: #ffebee;
            color: #c62828;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .auth-success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 25px;
            color: #6c757d;
        }
        
        .auth-footer a {
            color: #1d3557;
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-footer a:hover {
            text-decoration: underline;
        }
    </style>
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
                        <span class="user-greeting">Привет, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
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
        <div class="auth-page">
            <div class="auth-container">
                <h1>Регистрация</h1>
                <p class="auth-subtitle">Создайте аккаунт для записи на сервис</p>
                
                <?php if ($error): ?>
                <div class="auth-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="auth-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="name">Имя *</label>
                        <input type="text" id="name" name="name" required placeholder="Ваше имя">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required placeholder="your@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Телефон</label>
                        <input type="tel" id="phone" name="phone" placeholder="+7 (900) 123-45-67">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Пароль *</label>
                        <input type="password" id="password" name="password" required placeholder="Минимум 6 символов">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Подтвердите пароль *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Повторите пароль">
                    </div>
                    
                    <button type="submit" class="btn-primary">Зарегистрироваться</button>
                </form>
                
                <p class="auth-footer">
                    Уже есть аккаунт? <a href="login.php">Войти</a>
                </p>
            </div>
        </div>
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

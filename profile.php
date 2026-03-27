<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Если не авторизован — редирект на вход
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($name)) {
        $error = 'Имя не может быть пустым';
    } else {
        // Обновляем имя и телефон
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $_SESSION['user_id']]);
        $_SESSION['user_name'] = $name;
        
        // Если меняется пароль
        if (!empty($newPassword)) {
            if (empty($currentPassword)) {
                $error = 'Введите текущий пароль';
            } elseif (!password_verify($currentPassword, $user['password'])) {
                $error = 'Неверный текущий пароль';
            } elseif (strlen($newPassword) < 6) {
                $error = 'Новый пароль должен быть не менее 6 символов';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Новые пароли не совпадают';
            } else {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hash, $_SESSION['user_id']]);
                $success = 'Пароль успешно изменён!';
            }
        }
        
        if (empty($error)) {
            $success = 'Профиль обновлён!';
            // Обновляем данные пользователя
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой профиль - АвтоМастер</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .profile-page {
            padding: 60px 0;
        }
        
        .profile-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .profile-card {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .profile-card h1 {
            color: var(--secondary);
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .profile-card .subtitle {
            color: var(--gray);
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--secondary);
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
            border-color: var(--secondary);
        }
        
        .form-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #e9ecef;
        }
        
        .form-section h3 {
            color: var(--secondary);
            margin-bottom: 20px;
            font-size: 18px;
        }
        
        .btn-primary {
            width: 100%;
            padding: 16px;
            background: var(--secondary);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 20px;
        }
        
        .btn-primary:hover {
            background: #2d4a6f;
        }
        
        .alert {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--primary);
            text-decoration: none;
        }
        
        .back-link:hover {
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
        <section class="page-header">
            <div class="container">
                <h1>Мой профиль</h1>
                <p>Управление личными данными</p>
            </div>
        </section>

        <section class="profile-page">
            <div class="container">
                <div class="profile-container">
                    <a href="index.php" class="back-link">← На главную</a>
                    
                    <div class="profile-card">
                        <h1>👤 Профиль</h1>
                        <p class="subtitle">Здесь вы можете изменить свои данные</p>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label for="name">Ваше имя *</label>
                                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" disabled value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                                <small style="color: var(--gray);">Email нельзя изменить</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Телефон</label>
                                <input type="tel" id="phone" name="phone" placeholder="+7 (900) 123-45-67" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn-primary">Сохранить изменения</button>
                        </form>
                        
                        <div style="margin-top: 25px; padding-top: 25px; border-top: 2px solid #e9ecef;">
                            <a href="my-orders.php" style="display: block; padding: 16px; background: #f8f9fa; color: var(--secondary); text-decoration: none; border-radius: 10px; text-align: center; font-weight: 600; transition: background 0.3s;" onmouseover="this.style.background='#e9ecef'" onmouseout="this.style.background='#f8f9fa'">
                                📋 Мои заказы и заявки
                            </a>
                        </div>
                        
                        <div class="form-section">
                            <h3>🔐 Изменение пароля</h3>
                            <form method="POST">
                                <div class="form-group">
                                    <label for="current_password">Текущий пароль</label>
                                    <input type="password" id="current_password" name="current_password" placeholder="Введите текущий пароль">
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">Новый пароль</label>
                                    <input type="password" id="new_password" name="new_password" placeholder="Оставьте пустым, если не меняете">
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Подтвердите новый пароль</label>
                                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Повторите новый пароль">
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn-primary">Изменить пароль</button>
                            </form>
                        </div>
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

<?php
session_start();
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Простая авторизация (в реальном проекте использовать хеширование)
    if ($username === 'admin' && $password === 'automaster2024') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Неверное имя пользователя или пароль';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в админ-панель - DeluxeService</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1d3557 0%, #457b9d 100%);
        }
        .login-box {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        .login-box h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #1d3557;
        }
        .login-box .btn {
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="login-page">
        <div class="login-box">
            <h2><img src="../assets/images/logo.png" alt="DeluxeService" style="height: 40px; vertical-align: middle;"> DeluxeService</h2>
            <h3 style="text-align: center; margin-bottom: 25px; color: #6c757d;">Вход в админ-панель</h3>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Логин</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-submit">
                    <button type="submit" class="btn btn-primary">Войти</button>
                </div>
            </form>
            
            <p style="text-align: center; margin-top: 20px; color: #6c757d; font-size: 14px;">
                <a href="../index.php" style="color: #1d3557;">Вернуться на сайт</a>
            </p>
        </div>
    </div>
</body>
</html>

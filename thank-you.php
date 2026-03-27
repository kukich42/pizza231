<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Получаем данные из сессии
$booking_name = $_SESSION['booking_name'] ?? 'Гость';
$service_name = $_SESSION['service_name'] ?? '';

// Очищаем сессию после получения
unset($_SESSION['booking_name'], $_SESSION['service_name']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Спасибо за заявку!</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: #fff;
            overflow-x: hidden;
        }

        .thank-you-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
            text-align: center;
        }

        .success-message {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            border: 2px solid #4CAF50;
        }

        .success-message h1 {
            font-size: 2.5rem;
            color: #4CAF50;
            margin-bottom: 20px;
        }

        .success-message p {
            font-size: 1.2rem;
            color: #ccc;
        }

        .success-message .name {
            color: #e94560;
            font-weight: bold;
        }

        .game-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 20px;
            border: 2px solid #e94560;
        }

        .game-section h2 {
            color: #e94560;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .game-container {
            width: 100%;
            height: 70vh;
            min-height: 500px;
            border-radius: 10px;
            overflow: hidden;
            background: #000;
        }

        .back-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 15px 30px;
            background: linear-gradient(135deg, #e94560, #ff6b6b);
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            font-size: 1rem;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .back-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(233, 69, 96, 0.4);
        }

        @media (max-width: 768px) {
            .success-message h1 {
                font-size: 1.8rem;
            }
            
            .game-container {
                height: 50vh;
                min-height: 300px;
            }
        }
    </style>
</head>
<body>
    <div class="thank-you-container">
        <div class="success-message">
            <h1>✅ Спасибо, <span class="name"><?php echo htmlspecialchars($booking_name); ?>!</span></h1>
            <p>Ваша заявка на услугу "<strong><?php echo htmlspecialchars($service_name); ?></strong>" принята!</p>
            <p>Мы свяжемся с вами в ближайшее время.</p>
        </div>

        <div class="game-section">
            <h2>🎮 А пока сыграйте в Bad Piggies!</h2>
            <div class="game-container">
                <iframe 
                    src="Bad Piggies.html" 
                    width="100%" 
                    height="100%" 
                    frameborder="0" 
                    allowfullscreen>
                </iframe>
            </div>
        </div>

        <a href="index.php" class="back-btn">← Вернуться на главную</a>
    </div>
</body>
</html>

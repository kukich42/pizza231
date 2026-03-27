<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Если не авторизован — редирект на вход
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Получаем заказы пользователя
$userOrders = getUserOrders($pdo, $userId);

// Получаем заявки на услуги
$stmt = $pdo->prepare("
    SELECT b.*, s.title as service_title, s.icon as service_icon, s.price as service_price 
    FROM bookings b 
    LEFT JOIN services s ON b.service_id = s.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$userId]);
$userBookings = $stmt->fetchAll();

$activeTab = $_GET['tab'] ?? 'orders';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заказы - АвтоМастер</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .orders-page {
            padding: 60px 0;
        }
        
        .orders-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .orders-card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .orders-card h1 {
            color: var(--secondary);
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .orders-card .subtitle {
            color: var(--gray);
            margin-bottom: 30px;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 15px;
        }
        
        .tab-btn {
            padding: 12px 24px;
            background: transparent;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .tab-btn:hover, .tab-btn.active {
            background: var(--secondary);
            border-color: var(--secondary);
            color: #fff;
        }
        
        .order-item, .booking-item {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: border-color 0.3s;
        }
        
        .order-item:hover, .booking-item:hover {
            border-color: var(--secondary);
        }
        
        .order-header, .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .order-id, .booking-id {
            font-weight: 700;
            color: var(--secondary);
            font-size: 18px;
        }
        
        .order-status, .booking-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .status-pending { background: #fff8e1; color: #856404; }
        .status-processing { background: #e3f2fd; color: #0d47a1; }
        .status-completed { background: #e8f5e9; color: #2e7d32; }
        .status-cancelled { background: #ffebee; color: #c62828; }
        
        .status-new { background: #fff8e1; color: #856404; }
        .status-confirmed { background: #e8f5e9; color: #2e7d32; }
        
        .order-items-list, .booking-details {
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .order-item-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .order-item-row:last-child {
            border-bottom: none;
        }
        
        .order-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #e9ecef;
        }
        
        .order-total span {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .order-date, .booking-date {
            color: var(--gray);
            font-size: 14px;
        }
        
        .booking-service {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .booking-service-icon {
            font-size: 40px;
        }
        
        .booking-service-info h3 {
            color: var(--secondary);
            margin-bottom: 5px;
        }
        
        .booking-service-info .price {
            color: var(--primary);
            font-weight: 600;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 15px;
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
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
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
                <h1>Мои заказы</h1>
                <p>История ваших заказов и заявок на услуги</p>
            </div>
        </section>

        <section class="orders-page">
            <div class="container">
                <div class="orders-container">
                    <a href="index.php" class="back-link">← На главную</a>
                    
                    <div class="orders-card">
                        <h1>📋 Личный кабинет</h1>
                        <p class="subtitle">Просмотр истории заказов и заявок</p>
                        
                        <div class="tabs">
                            <a href="?tab=orders" class="tab-btn <?php echo $activeTab === 'orders' ? 'active' : ''; ?>">
                                🛒 Заказы товаров (<?php echo count($userOrders); ?>)
                            </a>
                            <a href="?tab=bookings" class="tab-btn <?php echo $activeTab === 'bookings' ? 'active' : ''; ?>">
                                🔧 Заявки на услуги (<?php echo count($userBookings); ?>)
                            </a>
                        </div>
                        
                        <!-- Заказы товаров -->
                        <div class="tab-content <?php echo $activeTab === 'orders' ? 'active' : ''; ?>" id="orders">
                            <?php if (empty($userOrders)): ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">🛒</div>
                                    <p>У вас пока нет заказов товаров</p>
                                    <a href="products.php" class="btn btn-primary" style="margin-top: 15px; display: inline-block;">Перейти в каталог</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($userOrders as $order): 
                                    $orderItemsList = getOrderItems($pdo, $order['id']);
                                ?>
                                    <div class="order-item">
                                        <div class="order-header">
                                            <span class="order-id">Заказ #<?php echo $order['id']; ?></span>
                                            <span class="order-status status-<?php echo $order['status']; ?>">
                                                <?php 
                                                    $statusNames = [
                                                        'pending' => 'Новый',
                                                        'processing' => 'В обработке',
                                                        'completed' => 'Выполнен',
                                                        'cancelled' => 'Отменён'
                                                    ];
                                                    echo $statusNames[$order['status']] ?? $order['status'];
                                                ?>
                                            </span>
                                        </div>
                                        
                                        <div class="order-date">📅 <?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></div>
                                        
                                        <div class="order-items-list">
                                            <?php foreach ($orderItemsList as $item): ?>
                                                <div class="order-item-row">
                                                    <span><?php echo htmlspecialchars($item['product_name']); ?> × <?php echo $item['quantity']; ?></span>
                                                    <span><?php echo number_format($item['product_price'] * $item['quantity'], 0, '', ' '); ?> ₽</span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <div class="order-total">
                                            <span>Итого:</span>
                                            <span><?php echo number_format($order['total_amount'], 0, '', ' '); ?> ₽</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Заявки на услуги -->
                        <div class="tab-content <?php echo $activeTab === 'bookings' ? 'active' : ''; ?>" id="bookings">
                            <?php if (empty($userBookings)): ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">🔧</div>
                                    <p>У вас пока нет заявок на услуги</p>
                                    <a href="services.php" class="btn btn-primary" style="margin-top: 15px; display: inline-block;">Выбрать услуги</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($userBookings as $booking): ?>
                                    <div class="booking-item">
                                        <div class="order-header">
                                            <span class="booking-id">Заявка #<?php echo $booking['id']; ?></span>
                                            <span class="booking-status status-<?php echo $booking['status']; ?>">
                                                <?php 
                                                    $statusNames = [
                                                        'new' => 'Новая',
                                                        'confirmed' => 'Подтверждена',
                                                        'completed' => 'Завершена',
                                                        'cancelled' => 'Отменена'
                                                    ];
                                                    echo $statusNames[$booking['status']] ?? $booking['status'];
                                                ?>
                                            </span>
                                        </div>
                                        
                                        <div class="booking-date">📅 <?php echo date('d.m.Y H:i', strtotime($booking['created_at'])); ?></div>
                                        
                                        <?php if ($booking['service_title']): ?>
                                        <div class="booking-service">
                                            <div class="booking-service-icon"><?php echo $booking['service_icon']; ?></div>
                                            <div class="booking-service-info">
                                                <h3><?php echo htmlspecialchars($booking['service_title']); ?></h3>
                                                <span class="price">от <?php echo number_format($booking['service_price'], 0, '', ' '); ?> ₽</span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($booking['car_model']): ?>
                                        <div style="margin: 10px 0; color: var(--gray);">
                                            🚗 Автомобиль: <?php echo htmlspecialchars($booking['car_model']); ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($booking['message']): ?>
                                        <div style="margin: 10px 0; padding: 10px; background: #f8f9fa; border-radius: 8px; font-size: 14px;">
                                            💬 Комментарий: <?php echo htmlspecialchars($booking['message']); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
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

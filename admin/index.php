<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/ErrorLogger.php';

requireLogin();

// Обработка очистки логов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    ErrorLogger::clearLogs();
    $logsCleared = true;
}

// Получаем логи и статистику
$errorLogs = ErrorLogger::getLogs(null, 100);
$errorStats = ErrorLogger::getStats();

// Обработка изменения статуса заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $bookingId = intval($_POST['booking_id']);
    $newStatus = $_POST['status'];
    
    if ($pdo) {
        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $bookingId]);
    }
    
    // Инвалидируем кэш
    DataCache::invalidate('bookings');
    
    $bookings = getBookings($pdo);
}

// Обработка удаления заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
    $bookingId = intval($_POST['booking_id']);
    
    if ($pdo) {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$bookingId]);
    }
    
    DataCache::invalidate('bookings');
    $bookings = getBookings($pdo);
}

// Обработка изменения статуса заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $orderId = intval($_POST['order_id']);
    $newStatus = $_POST['status'];
    
    updateOrderStatus($pdo, $orderId, $newStatus);
}

// Обработка удаления заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $orderId = intval($_POST['order_id']);
    deleteOrder($pdo, $orderId);
}

$bookings = getBookings($pdo) ?? [];
$services = getServices($pdo) ?? [];
$products = getProducts($pdo) ?? [];
$orders = getAllOrders($pdo) ?? [];

// Статистика
$stats = [
    'total_bookings' => count($bookings),
    'new_bookings' => count(array_filter($bookings, fn($b) => $b['status'] === 'new')),
    'total_services' => count($services),
    'total_products' => count($products),
    'total_orders' => count($orders),
    'pending_orders' => count(array_filter($orders, fn($o) => $o['status'] === 'pending'))
];

$activeTab = $_GET['tab'] ?? 'bookings';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - АвтоМастер</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Roboto', sans-serif; background: #f5f5f5; }
        
        .admin-layout { display: flex; min-height: 100vh; }
        
        .admin-sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1d3557 0%, #0d1b2a 100%);
            color: #fff;
            padding: 25px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .admin-sidebar h2 {
            padding: 0 25px;
            margin-bottom: 30px;
            font-size: 22px;
        }
        
        .admin-sidebar ul { list-style: none; }
        
        .admin-sidebar li { margin-bottom: 5px; }
        
        .admin-sidebar a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            padding: 14px 25px;
            display: block;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .admin-sidebar a:hover,
        .admin-sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: #fff;
            border-left-color: #e63946;
        }
        
        .admin-sidebar .logout-btn {
            margin: 30px 25px 0;
            background: #e63946;
            color: #fff;
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: block;
            text-align: center;
            transition: background 0.3s;
        }
        
        .admin-sidebar .logout-btn:hover { background: #c1121f; }
        
        .admin-main {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .admin-header h1 { color: #1d3557; font-size: 28px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .stat-card .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #1d3557;
        }
        
        .stat-card .stat-label {
            color: #6c757d;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .admin-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .admin-card h2 {
            color: #1d3557;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .admin-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #1d3557;
            font-size: 13px;
            text-transform: uppercase;
        }
        
        .admin-table tr:hover { background: #f8f9fa; }
        
        .admin-table td { font-size: 14px; }
        
        .status-select {
            padding: 6px 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
        }
        
        .status-select.new { border-color: #ffc107; background: #fff8e1; }
        .status-select.pending { border-color: #ffc107; background: #fff8e1; }
        .status-select.processing { border-color: #17a2b8; background: #e3f2fd; }
        .status-select.confirmed { border-color: #28a745; background: #e8f5e9; }
        .status-select.completed { border-color: #28a745; background: #e8f5e9; }
        .status-select.cancelled { border-color: #dc3545; background: #ffebee; }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            margin-right: 5px;
        }
        
        .action-btn.view { background: #17a2b8; color: #fff; }
        .action-btn.delete { background: #dc3545; color: #fff; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        /* Табы */
        .tabs { display: flex; gap: 10px; margin-bottom: 25px; }
        .tab-btn {
            padding: 12px 24px;
            background: #fff;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            color: #6c757d;
            transition: all 0.3s;
        }
        .tab-btn:hover, .tab-btn.active {
            background: #1d3557;
            border-color: #1d3557;
            color: #fff;
        }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        @media (max-width: 768px) {
            .admin-sidebar { width: 100%; position: relative; height: auto; }
            .admin-main { margin-left: 0; }
            .admin-table { font-size: 12px; }
            .admin-table th, .admin-table td { padding: 8px 4px; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2><img src="../assets/images/logo.png" alt="DeluxeService" style="height: 30px; vertical-align: middle; margin-right: 10px;"> DeluxeService</h2>
            <ul>
                <li><a href="?tab=bookings" class="<?php echo $activeTab === 'bookings' ? 'active' : ''; ?>">📋 Заявки</a></li>
                <li><a href="?tab=orders" class="<?php echo $activeTab === 'orders' ? 'active' : ''; ?>">🛒 Заказы</a></li>
                <li><a href="?tab=services" class="<?php echo $activeTab === 'services' ? 'active' : ''; ?>">🔧 Услуги</a></li>
                <li><a href="?tab=products" class="<?php echo $activeTab === 'products' ? 'active' : ''; ?>">📦 Товары</a></li>
                <li><a href="?tab=stats" class="<?php echo $activeTab === 'stats' ? 'active' : ''; ?>">📊 Статистика</a></li>
                <li><a href="?tab=errors" class="<?php echo $activeTab === 'errors' ? 'active' : ''; ?>">⚠️ Ошибки <?php if ($errorStats['errors'] > 0): ?><span style="background: #dc3545; color: #fff; padding: 2px 8px; border-radius: 10px; font-size: 12px; margin-left: 8px;"><?php echo $errorStats['errors']; ?></span><?php endif; ?></a></li>
            </ul>
            <a href="logout.php" class="logout-btn">🚪 Выйти</a>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <h1>Панель управления</h1>
                <p style="color: #6c757d;">Добро пожаловать, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
            </div>
            
            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_bookings']; ?></div>
                    <div class="stat-label">Всего заявок</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ffc107;"><?php echo $stats['new_bookings']; ?></div>
                    <div class="stat-label">Новых заявок</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #e91e63;"><?php echo $stats['total_orders']; ?></div>
                    <div class="stat-label">Заказов товаров</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ff9800;"><?php echo $stats['pending_orders']; ?></div>
                    <div class="stat-label">Новых заказов</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #28a745;"><?php echo $stats['total_services']; ?></div>
                    <div class="stat-label">Услуг</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #17a2b8;"><?php echo $stats['total_products']; ?></div>
                    <div class="stat-label">Товаров</div>
                </div>
            </div>
            
            <!-- Заявки -->
            <div class="tab-content <?php echo $activeTab === 'bookings' ? 'active' : ''; ?>" id="bookings">
                <div class="admin-card">
                    <h2>📋 Заявки на запись</h2>
                    
                    <?php if (empty($bookings)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📭</div>
                        <p>Заявок пока нет</p>
                    </div>
                    <?php else: ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Пользователь</th>
                                <th>Имя</th>
                                <th>Телефон</th>
                                <th>Email</th>
                                <th>Автомобиль</th>
                                <th>Дата</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): 
                                // Получаем имя услуги
                                $serviceTitle = '';
                                if ($booking['service_id']) {
                                    $srv = getServiceById($pdo, $booking['service_id']);
                                    $serviceTitle = $srv ? $srv['title'] : '';
                                }
                            ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><?php echo $booking['user_id'] ? '👤 Зарегистрирован' : 'Гость'; ?></td>
                                <td><?php echo htmlspecialchars($booking['name']); ?></td>
                                <td><a href="tel:<?php echo htmlspecialchars($booking['phone']); ?>" style="color: #1d3557;"><?php echo htmlspecialchars($booking['phone']); ?></a></td>
                                <td><?php echo $booking['email'] ? htmlspecialchars($booking['email']) : '-'; ?></td>
                                <td>
                                    <?php if ($serviceTitle): ?>
                                        <strong><?php echo htmlspecialchars($serviceTitle); ?></strong><br>
                                    <?php endif; ?>
                                    <?php echo $booking['car_model'] ? htmlspecialchars($booking['car_model']) : '-'; ?>
                                </td>
                                <td><?php echo date('d.m.Y H:i', strtotime($booking['created_at'])); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <select name="status" class="status-select <?php echo $booking['status']; ?>" onchange="this.form.submit()">
                                            <option value="new" <?php echo $booking['status'] === 'new' ? 'selected' : ''; ?>>Новая</option>
                                            <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Подтверждена</option>
                                            <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Завершена</option>
                                            <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Отменена</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <?php if ($booking['message']): ?>
                                    <button class="action-btn view" onclick="alert('<?php echo htmlspecialchars(addslashes($booking['message'])); ?>')">📝</button>
                                    <?php endif; ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить заявку?')">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <button type="submit" name="delete_booking" class="action-btn delete">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Заказы товаров -->
            <div class="tab-content <?php echo $activeTab === 'orders' ? 'active' : ''; ?>" id="orders">
                <div class="admin-card">
                    <h2>🛒 Заказы товаров</h2>
                    
                    <?php if (empty($orders)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🛒</div>
                        <p>Заказов пока нет</p>
                    </div>
                    <?php else: ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Покупатель</th>
                                <th>Товары</th>
                                <th>Сумма</th>
                                <th>Дата</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): 
                                $orderItems = getOrderItems($pdo, $order['id']);
                            ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['user_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($order['user_email']); ?></small><br>
                                    <small><?php echo htmlspecialchars($order['user_phone'] ?? 'Телефон не указан'); ?></small>
                                </td>
                                <td>
                                    <?php foreach ($orderItems as $item): ?>
                                        <div><?php echo htmlspecialchars($item['product_name']); ?> x<?php echo $item['quantity']; ?> - <?php echo number_format(($item['product_price'] ?? 0) * $item['quantity'], 0, '', ' '); ?> ₽</div>
                                    <?php endforeach; ?>
                                </td>
                                <td><strong><?php echo number_format($order['total_amount'] ?? 0, 0, '', ' '); ?> ₽</strong></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="status" class="status-select <?php echo $order['status']; ?>" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Новый</option>
                                            <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>В обработке</option>
                                            <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Выполнен</option>
                                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Отменён</option>
                                        </select>
                                        <input type="hidden" name="update_order_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить заказ?')">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" name="delete_order" class="action-btn delete">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Услуги -->
            <div class="tab-content <?php echo $activeTab === 'services' ? 'active' : ''; ?>" id="services">
                <div class="admin-card">
                    <h2>🔧 Услуги <a href="../services.php" target="_blank" style="font-size: 14px; color: #17a2b8; text-decoration: none;">(на сайте ↗)</a></h2>
                    
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Иконка</th>
                                <th>Название</th>
                                <th>Описание</th>
                                <th>Цена</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                            <tr>
                                <td>#<?php echo $service['id']; ?></td>
                                <td style="font-size: 24px;"><?php echo $service['icon']; ?></td>
                                <td><?php echo htmlspecialchars($service['title']); ?></td>
                                <td><?php echo htmlspecialchars(mb_substr($service['description'], 0, 60)); ?>...</td>
                                <td><?php echo number_format($service['price'] ?? 0, 0, '', ' '); ?> ₽</td>
                                <td>
                                    <span class="status-badge <?php echo $service['active'] ? 'status-confirmed' : 'status-cancelled'; ?>">
                                        <?php echo $service['active'] ? 'Активна' : 'Неактивна'; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Товары -->
            <div class="tab-content <?php echo $activeTab === 'products' ? 'active' : ''; ?>" id="products">
                <div class="admin-card">
                    <h2>📦 Товары <a href="../products.php" target="_blank" style="font-size: 14px; color: #17a2b8; text-decoration: none;">(на сайте ↗)</a></h2>
                    
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Иконка</th>
                                <th>Название</th>
                                <th>Категория</th>
                                <th>Цена</th>
                                <th>Наличие</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td>#<?php echo $product['id']; ?></td>
                                <td style="font-size: 24px;"><?php echo $product['image']; ?></td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td><?php echo number_format($product['price'] ?? 0, 0, '', ' '); ?> ₽</td>
                                <td>
                                    <span class="status-badge <?php echo $product['in_stock'] ? 'status-confirmed' : 'status-cancelled'; ?>">
                                        <?php echo $product['in_stock'] ? 'В наличии' : 'Нет'; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Ошибки -->
            <div class="tab-content <?php echo $activeTab === 'errors' ? 'active' : ''; ?>" id="errors">
                <div class="admin-card">
                    <h2>
                        ⚠️ Журнал ошибок
                        <?php if (!empty($errorLogs)): ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="clear_logs" class="action-btn delete" onclick="return confirm('Очистить все ошибки?')">🗑️ Очистить</button>
                        </form>
                        <?php endif; ?>
                    </h2>
                    
                    <!-- Статистика ошибок -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px;">
                        <div style="padding: 15px; background: #f8f9fa; border-radius: 8px; text-align: center;">
                            <div style="font-size: 28px; font-weight: 700; color: #1d3557;"><?php echo $errorStats['total']; ?></div>
                            <div style="color: #6c757d; font-size: 13px;">Всего записей</div>
                        </div>
                        <div style="padding: 15px; background: #ffebee; border-radius: 8px; text-align: center;">
                            <div style="font-size: 28px; font-weight: 700; color: #c62828;"><?php echo $errorStats['errors']; ?></div>
                            <div style="color: #6c757d; font-size: 13px;">Ошибок</div>
                        </div>
                        <div style="padding: 15px; background: #fff8e1; border-radius: 8px; text-align: center;">
                            <div style="font-size: 28px; font-weight: 700; color: #f57c00;"><?php echo $errorStats['exceptions']; ?></div>
                            <div style="color: #6c757d; font-size: 13px;">Исключений</div>
                        </div>
                        <div style="padding: 15px; background: #e3f2fd; border-radius: 8px; text-align: center;">
                            <div style="font-size: 28px; font-weight: 700; color: #1565c0;"><?php echo $errorStats['warnings']; ?></div>
                            <div style="color: #6c757d; font-size: 13px;">Предупреждений</div>
                        </div>
                    </div>
                    
                    <?php if (isset($logsCleared)): ?>
                    <div style="padding: 15px; background: #e8f5e9; color: #2e7d32; border-radius: 8px; margin-bottom: 20px;">
                        ✅ Журнал ошибок очищен
                    </div>
                    <?php endif; ?>
                    
                    <?php if (empty($errorLogs)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">✅</div>
                        <p>Ошибок не зафиксировано</p>
                    </div>
                    <?php else: ?>
                    <div style="max-height: 500px; overflow-y: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Тип</th>
                                    <th>Время</th>
                                    <th>Сообщение</th>
                                    <th>Файл</th>
                                    <th>Строка</th>
                                    <th>URL</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($errorLogs as $log): ?>
                                <tr style="<?php echo in_array($log['type'], ['error', 'fatal', 'exception']) ? 'background: #ffebee;' : ''; ?>">
                                    <td>
                                        <?php 
                                        $icons = [
                                            'error' => '❌',
                                            'fatal' => '💀',
                                            'exception' => '⚠️',
                                            'warning' => '⚠️',
                                            'info' => 'ℹ️'
                                        ];
                                        echo $icons[$log['type']] ?? '📝';
                                        ?>
                                        <span style="font-size: 11px; padding: 2px 6px; border-radius: 4px; background: <?php 
                                            echo $log['type'] === 'error' || $log['type'] === 'fatal' ? '#ffebee' : 
                                                ($log['type'] === 'exception' ? '#fff8e1' : 
                                                ($log['type'] === 'warning' ? '#e3f2fd' : '#f8f9fa')); 
                                        ?>;">
                                            <?php echo htmlspecialchars($log['error_type'] ?? $log['type']); ?>
                                        </span>
                                    </td>
                                    <td style="white-space: nowrap; font-size: 12px; color: #6c757d;">
                                        <?php echo date('d.m H:i:s', strtotime($log['timestamp'])); ?>
                                    </td>
                                    <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['message']); ?>">
                                        <?php echo htmlspecialchars($log['message']); ?>
                                    </td>
                                    <td style="font-size: 11px; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['file'] ?? ''); ?>">
                                        <?php echo htmlspecialchars(basename($log['file'] ?? '')); ?>
                                    </td>
                                    <td style="font-size: 12px;">
                                        <?php echo $log['line'] ?? '-'; ?>
                                    </td>
                                    <td style="font-size: 11px; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['url'] ?? ''); ?>">
                                        <?php echo htmlspecialchars(basename($log['url'] ?? '')); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Статистика -->
            <div class="tab-content <?php echo $activeTab === 'stats' ? 'active' : ''; ?>" id="stats">
                <div class="admin-card">
                    <h2>📊 Статистика сайта</h2>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                        <div style="padding: 20px; background: #f8f9fa; border-radius: 8px; text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 10px;">📋</div>
                            <div style="font-size: 32px; font-weight: 700; color: #1d3557;"><?php echo $stats['total_bookings']; ?></div>
                            <div style="color: #6c757d;">Всего заявок</div>
                        </div>
                        <div style="padding: 20px; background: #fff8e1; border-radius: 8px; text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 10px;">🆕</div>
                            <div style="font-size: 32px; font-weight: 700; color: #ffc107;"><?php echo $stats['new_bookings']; ?></div>
                            <div style="color: #6c757d;">Новых заявок</div>
                        </div>
                        <div style="padding: 20px; background: #e8f5e9; border-radius: 8px; text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 10px;">✅</div>
                            <div style="font-size: 32px; font-weight: 700; color: #28a745;"><?php echo count(array_filter($bookings, fn($b) => $b['status'] === 'completed')); ?></div>
                            <div style="color: #6c757d;">Завершено</div>
                        </div>
                        <div style="padding: 20px; background: #e3f2fd; border-radius: 8px; text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 10px;">🔧</div>
                            <div style="font-size: 32px; font-weight: 700; color: #17a2b8;"><?php echo $stats['total_services']; ?></div>
                            <div style="color: #6c757d;">Услуг на сайте</div>
                        </div>
                        <div style="padding: 20px; background: #fce4ec; border-radius: 8px; text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 10px;">📦</div>
                            <div style="font-size: 32px; font-weight: 700; color: #e91e63;"><?php echo $stats['total_products']; ?></div>
                            <div style="color: #6c757d;">Товаров в каталоге</div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Переключение табов через URL
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab') || 'bookings';
        
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.style.display = 'none';
        });
        document.getElementById(activeTab).style.display = 'block';
    </script>
</body>
</html>

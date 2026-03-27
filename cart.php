<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Инициализация корзины
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Получаем товары из корзины (до обработки форм, чтобы использовать в checkout)
$cartItems = [];
$totalPrice = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $product = getProductById($pdo, $productId);
        if ($product) {
            $product['quantity'] = $quantity;
            $product['subtotal'] = $product['price'] * $quantity;
            $cartItems[] = $product;
            $totalPrice += $product['subtotal'];
        }
    }
}

// Обработка обновления количества
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $productId = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    if ($quantity > 0) {
        $_SESSION['cart'][$productId] = $quantity;
    } else {
        unset($_SESSION['cart'][$productId]);
    }
    
    // Пересчитываем корзину после обновления
    $cartItems = [];
    $totalPrice = 0;
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $pid => $q) {
            $p = getProductById($pdo, $pid);
            if ($p) {
                $p['quantity'] = $q;
                $p['subtotal'] = $p['price'] * $q;
                $cartItems[] = $p;
                $totalPrice += $p['subtotal'];
            }
        }
    }
    
    showAlert('Корзина обновлена', 'success');
}

// Обработка удаления товара
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $productId = intval($_POST['product_id']);
    unset($_SESSION['cart'][$productId]);
    
    // Пересчитываем корзину после удаления
    $cartItems = [];
    $totalPrice = 0;
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $pid => $q) {
            $p = getProductById($pdo, $pid);
            if ($p) {
                $p['quantity'] = $q;
                $p['subtotal'] = $p['price'] * $q;
                $cartItems[] = $p;
                $totalPrice += $p['subtotal'];
            }
        }
    }
    
    showAlert('Товар удалён из корзины', 'success');
}

// Обработка оформления заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if (empty($_SESSION['cart'])) {
        showAlert('Корзина пуста!', 'error');
    } elseif (!isUserLoggedIn()) {
        showAlert('Для оформления заказа необходимо войти в аккаунт', 'error');
    } else {
        $userId = $_SESSION['user_id'];
        $orderId = createOrder($pdo, $userId, $cartItems, $totalPrice);
        if ($orderId) {
            showAlert('Спасибо! Ваш заказ #'.$orderId.' принят. Мы свяжемся с вами для подтверждения.', 'success');
            $_SESSION['cart'] = [];
            $cartItems = [];
            $totalPrice = 0;
        } else {
            showAlert('Ошибка при оформлении заказа. Попробуйте снова.', 'error');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина - Автосервис "DeluxeService"</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .cart-page {
            padding: 60px 0;
        }
        
        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }
        
        .cart-header h1 {
            color: var(--secondary);
            font-size: 36px;
        }
        
        .back-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .cart-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 40px;
        }
        
        .cart-items {
            background: #fff;
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 80px 1fr auto auto;
            gap: 20px;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            font-size: 40px;
            text-align: center;
        }
        
        .cart-item-info h3 {
            font-size: 16px;
            color: var(--secondary);
            margin-bottom: 5px;
        }
        
        .cart-item-info p {
            font-size: 14px;
            color: var(--gray);
        }
        
        .cart-item-price {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
        }
        
        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-input {
            width: 60px;
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            text-align: center;
            font-size: 14px;
        }
        
        .update-btn, .remove-btn {
            padding: 8px 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .update-btn {
            background: var(--secondary);
            color: #fff;
        }
        
        .update-btn:hover {
            background: #152744;
        }
        
        .remove-btn {
            background: #dc3545;
            color: #fff;
        }
        
        .remove-btn:hover {
            background: #c82333;
        }
        
        .cart-summary {
            background: #fff;
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 30px;
            height: fit-content;
        }
        
        .cart-summary h2 {
            font-size: 24px;
            color: var(--secondary);
            margin-bottom: 20px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .summary-row span {
            color: var(--gray);
        }
        
        .summary-row strong {
            color: var(--dark);
            font-size: 18px;
        }
        
        .total-row {
            border-bottom: none;
            padding-bottom: 0;
            margin-top: 20px;
        }
        
        .total-row strong {
            font-size: 24px;
            color: var(--primary);
        }
        
        .checkout-btn {
            width: 100%;
            padding: 16px;
            margin-top: 20px;
            background: var(--success);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .checkout-btn:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-cart-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .empty-cart h2 {
            color: var(--secondary);
            margin-bottom: 15px;
        }
        
        .empty-cart p {
            color: var(--gray);
            margin-bottom: 25px;
        }
        
        @media (max-width: 768px) {
            .cart-content {
                grid-template-columns: 1fr;
            }
            
            .cart-item {
                grid-template-columns: 60px 1fr;
                gap: 15px;
            }
            
            .cart-item-price,
            .cart-item-actions {
                grid-column: 2;
            }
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
                    <li><a href="products.php" class="active">Товары</a></li>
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
                <h1>Корзина</h1>
                <p>Оформите заказ на автотовары</p>
            </div>
        </section>

        <section class="cart-page">
            <div class="container">
                <?php $alert = getAlert(); ?>
                <?php if ($alert): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?>">
                        <?php echo $alert['message']; ?>
                    </div>
                <?php endif; ?>

                <?php if (isUserLoggedIn()): 
                    // Получаем данные пользователя для подтверждения
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $currentUser = $stmt->fetch();
                ?>
                    <div class="alert alert-success" style="margin-bottom: 20px;">
                        <strong>👤 Вы авторизованы как:</strong> <?php echo htmlspecialchars($currentUser['name']); ?><br>
                        <span style="color: #666;">Email: <?php echo htmlspecialchars($currentUser['email']); ?></span>
                        <?php if ($currentUser['phone']): ?><br>
                        <span style="color: #666;">Телефон: <?php echo htmlspecialchars($currentUser['phone']); ?></span>
                        <?php endif; ?>
                        <br><small><a href="profile.php" style="color: #1d3557;">Изменить данные профиля</a></small>
                    </div>
                <?php endif; ?>

                <?php if (empty($cartItems)): ?>
                    <div class="cart-items">
                        <div class="empty-cart">
                            <div class="empty-cart-icon">🛒</div>
                            <h2>Корзина пуста</h2>
                            <p>Добавьте товары из каталога</p>
                            <a href="products.php" class="btn btn-primary">Перейти в каталог</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="cart-header">
                        <h1>Ваша корзина (<?php echo count($cartItems); ?> товаров)</h1>
                        <a href="products.php" class="back-link">← Вернуться к покупкам</a>
                    </div>

                    <div class="cart-content">
                        <div class="cart-items">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="cart-item">
                                    <div class="cart-item-image"><?php echo $item['image']; ?></div>
                                    <div class="cart-item-info">
                                        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                        <p><?php echo htmlspecialchars($item['category']); ?></p>
                                    </div>
                                    <div class="cart-item-price"><?php echo number_format($item['price'], 0, '', ' '); ?> ₽</div>
                                    <div class="cart-item-actions">
                                        <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="99" class="quantity-input">
                                            <button type="submit" name="update_cart" class="update-btn">✓</button>
                                        </form>
                                        <form method="POST">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" name="remove_item" class="remove-btn">🗑️</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="cart-summary">
                            <h2>Итого</h2>
                            <div class="summary-row">
                                <span>Товаров</span>
                                <strong><?php echo array_sum($_SESSION['cart']); ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Сумма</span>
                                <strong><?php echo number_format($totalPrice, 0, '', ' '); ?> ₽</strong>
                            </div>
                            <div class="summary-row total-row">
                                <span>К оплате</span>
                                <strong><?php echo number_format($totalPrice, 0, '', ' '); ?> ₽</strong>
                            </div>
                            <form method="POST">
                                <button type="submit" name="checkout" class="checkout-btn">Оформить заказ</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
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

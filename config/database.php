<?php
// Инициализация логирования ошибок
require_once __DIR__ . '/../includes/ErrorLogger.php';

// Кэш для данных (статическое хранилище)
class DataCache {
    private static $cache = [];
    
    public static function get($key, $callback, $ttl = 300) {
        $now = time();
        if (isset(self::$cache[$key]) && self::$cache[$key]['expires'] > $now) {
            return self::$cache[$key]['data'];
        }
        
        $data = $callback();
        self::$cache[$key] = ['data' => $data, 'expires' => $now + $ttl];
        return $data;
    }
    
    public static function invalidate($key = null) {
        if ($key) {
            unset(self::$cache[$key]);
        } else {
            self::$cache = [];
        }
    }
}

// Параметры подключения к базе данных
$host = 'localhost';
$dbname = 'automaster';
$username = 'root';
$password = '';

$pdo = null;
$dbType = '';

// Пробуем MySQL с постоянным соединением
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_PERSISTENT => true
    ]);
    $dbType = 'mysql';
} catch (PDOException $e) {
    // SQLite - файл на диске
    $dbFile = __DIR__ . '/../database.sqlite';
    $pdo = new PDO("sqlite:$dbFile", null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $dbType = 'sqlite';
}

function initDatabase($pdo) {
    // Создаём таблицы без проверки COUNT (быстрее)
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        description TEXT,
        price INTEGER DEFAULT 0,
        icon TEXT DEFAULT '🔧',
        category TEXT DEFAULT 'general',
        active INTEGER DEFAULT 1
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        email TEXT,
        service_id INTEGER,
        car_model TEXT,
        message TEXT,
        user_id INTEGER,
        status TEXT DEFAULT 'new',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        description TEXT,
        price REAL DEFAULT 0,
        image TEXT DEFAULT '',
        category TEXT DEFAULT 'general',
        in_stock INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Таблица пользователей
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        phone TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Таблица заказов товаров
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        total_amount REAL DEFAULT 0,
        status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    // Таблица товаров в заказе
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL,
        product_id INTEGER NOT NULL,
        product_name TEXT NOT NULL,
        product_price REAL NOT NULL,
        quantity INTEGER DEFAULT 1,
        FOREIGN KEY (order_id) REFERENCES orders(id),
        FOREIGN KEY (product_id) REFERENCES products(id)
    )");

    // Миграция: добавляем колонку user_id в bookings если её нет
    try {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN user_id INTEGER");
    } catch (PDOException $e) {
        // Колонка уже существует - игнорируем
    }

    // Проверяем через одну таблицу (быстрее чем несколько COUNT)
    $tableExists = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='services'")->fetchColumn();
    if ($tableExists > 0) {
        $hasData = $pdo->query("SELECT EXISTS(SELECT 1 FROM services LIMIT 1)")->fetchColumn();
        if (!$hasData) {
            $services = [
                ['title' => 'Замена масла', 'description' => 'Полная замена масла в двигателе и масляного фильтра', 'price' => 1500, 'icon' => '🛢️'],
                ['title' => 'Диагностика двигателя', 'description' => 'Компьютерная диагностика всех систем двигателя', 'price' => 2000, 'icon' => '🔌'],
                ['title' => 'Замена тормозных колодок', 'description' => 'Замена передних и задних тормозных колодок', 'price' => 2500, 'icon' => '🛑'],
                ['title' => 'Развал-схождение', 'description' => 'Регулировка углов установки колёс на 3D стенде', 'price' => 3000, 'icon' => '⚙️'],
                ['title' => 'Замена ремня ГРМ', 'description' => 'Замена ремня ГРМ и роликов натяжителя', 'price' => 5000, 'icon' => '⛓️'],
                ['title' => 'Техническое обслуживание', 'description' => 'Полное ТО автомобиля по регламенту', 'price' => 4000, 'icon' => '📋'],
                ['title' => 'Ремонт подвески', 'description' => 'Диагностика и ремонт ходовой части', 'price' => 3500, 'icon' => '🔩'],
                ['title' => 'Замена аккумулятора', 'description' => 'Установка нового аккумулятора с утилизацией старого', 'price' => 800, 'icon' => '🔋']
            ];
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO services (title, description, price, icon) VALUES (?, ?, ?, ?)");
            foreach ($services as $service) {
                $stmt->execute([$service['title'], $service['description'], $service['price'], $service['icon']]);
            }
            $pdo->commit();
            
            $products = [
                ['name' => 'Моторное масло Shell 5W-30', 'description' => 'Синтетическое моторное масло 5 литров', 'price' => 2500, 'image' => '🛢️', 'category' => 'Масла'],
                ['name' => 'Фильтр масляный Mann', 'description' => 'Масляный фильтр для большинства иномарок', 'price' => 450, 'image' => '🔧', 'category' => 'Фильтры'],
                ['name' => 'Фильтр воздушный Bosch', 'description' => 'Воздушный фильтр двигателя', 'price' => 380, 'image' => '💨', 'category' => 'Фильтры'],
                ['name' => 'Фильтр салонный Camel', 'description' => 'Салонный фильтр с активированным углём', 'price' => 520, 'image' => '🌬️', 'category' => 'Фильтры'],
                ['name' => 'Тормозные колодки передние TRW', 'description' => 'Керамические тормозные колодки', 'price' => 2800, 'image' => '🛑', 'category' => 'Тормоза'],
                ['name' => 'Тормозные колодки задние TRW', 'description' => 'Керамические тормозные колодки', 'price' => 2200, 'image' => '🛑', 'category' => 'Тормоза'],
                ['name' => 'Аккумулятор Bosch 60Ач', 'description' => 'Автомобильный аккумулятор 60 А/ч', 'price' => 5500, 'image' => '🔋', 'category' => 'Электрика'],
                ['name' => 'Свечи зажигания NGK', 'description' => 'Комплект свечей зажигания (4 шт)', 'price' => 1200, 'image' => '⚡', 'category' => 'Электрика'],
                ['name' => 'Ремень ГРМ ContiTech', 'description' => 'Ремень ГРМ с роликом в комплекте', 'price' => 3500, 'image' => '⛓️', 'category' => 'ГРМ'],
                ['name' => 'Антифриз Coolstream', 'description' => 'Охлаждающая жидкость 5 литров', 'price' => 890, 'image' => '❄️', 'category' => 'Жидкости'],
                ['name' => 'Жидкость тормозная DOT4', 'description' => 'Тормозная жидкость 500мл', 'price' => 350, 'image' => '🧴', 'category' => 'Жидкости'],
                ['name' => 'Щётки стеклоочистителя 500мм', 'description' => 'Бескаркасные щётки дворников (2 шт)', 'price' => 1100, 'image' => '🌧️', 'category' => 'Дворники']
            ];
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image, category) VALUES (?, ?, ?, ?, ?)");
            foreach ($products as $product) {
                $stmt->execute([$product['name'], $product['description'], $product['price'], $product['image'], $product['category']]);
            }
            $pdo->commit();
        }
    }
}

initDatabase($pdo);

function getServices($pdo) {
    return DataCache::get('services', function() use ($pdo) {
        $stmt = $pdo->query("SELECT * FROM services WHERE active = 1 ORDER BY id");
        return $stmt->fetchAll();
    }, 300);
}

function getServiceById($pdo, $id) {
    return DataCache::get("service_$id", function() use ($pdo, $id) {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }, 300);
}

function saveBooking($pdo, $data) {
    $stmt = $pdo->prepare("
        INSERT INTO bookings (name, phone, email, service_id, car_model, message, user_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $result = $stmt->execute([
        $data['name'],
        $data['phone'],
        $data['email'] ?? null,
        $data['service_id'] ?? null,
        $data['car_model'] ?? null,
        $data['message'] ?? null,
        $data['user_id'] ?? null
    ]);
    
    // Инвалидируем кэш бронирований
    DataCache::invalidate('bookings');
    return $result;
}

function getBookings($pdo) {
    return DataCache::get('bookings', function() use ($pdo) {
        $stmt = $pdo->query("SELECT * FROM bookings ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }, 60);
}

function getProducts($pdo, $category = null) {
    $cacheKey = $category ? "products_$category" : 'products_all';
    return DataCache::get($cacheKey, function() use ($pdo, $category) {
        if ($category) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND in_stock = 1 ORDER BY name");
            $stmt->execute([$category]);
        } else {
            $stmt = $pdo->query("SELECT * FROM products WHERE in_stock = 1 ORDER BY category, name");
        }
        return $stmt->fetchAll();
    }, 300);
}

function getProductById($pdo, $id) {
    return DataCache::get("product_$id", function() use ($pdo, $id) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }, 300);
}

function getProductCategories($pdo) {
    return DataCache::get('product_categories', function() use ($pdo) {
        $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE in_stock = 1 ORDER BY category");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }, 300);
}

// Функции для работы с заказами
function createOrder($pdo, $userId, $items, $totalAmount) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$userId, $totalAmount]);
        $orderId = $pdo->lastInsertId();
        
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity) VALUES (?, ?, ?, ?, ?)");
        foreach ($items as $item) {
            $itemStmt->execute([
                $orderId,
                $item['id'],
                $item['name'],
                $item['price'],
                $item['quantity']
            ]);
        }
        
        $pdo->commit();
        DataCache::invalidate('orders');
        return $orderId;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function getUserOrders($pdo, $userId) {
    return DataCache::get("user_orders_$userId", function() use ($pdo, $userId) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }, 60);
}

function getOrderItems($pdo, $orderId) {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $result = $stmt->fetchAll();
    return $result ?: [];
}

function getAllOrders($pdo) {
    return DataCache::get('all_orders', function() use ($pdo) {
        $stmt = $pdo->query("
            SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC
        ");
        return $stmt->fetchAll();
    }, 60);
}

function getOrderById($pdo, $orderId) {
    $stmt = $pdo->prepare("
        SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetch();
}

function updateOrderStatus($pdo, $orderId, $status) {
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $result = $stmt->execute([$status, $orderId]);
    DataCache::invalidate('orders');
    DataCache::invalidate('all_orders');
    return $result;
}

function deleteOrder($pdo, $orderId) {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
        $pdo->commit();
        DataCache::invalidate('orders');
        DataCache::invalidate('all_orders');
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

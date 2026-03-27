<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $service_id = intval($_POST['service_id'] ?? 0);
    $car_model = sanitize($_POST['car_model'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    
    // Валидация
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Пожалуйста, введите ваше имя';
    }
    
    if (empty($phone)) {
        $errors[] = 'Пожалуйста, введите номер телефона';
    } elseif (!validatePhone($phone)) {
        $errors[] = 'Введите корректный номер телефона';
    }
    
    if ($service_id === 0) {
        $errors[] = 'Пожалуйста, выберите услугу';
    }
    
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = 'Введите корректный email';
    }
    
    if (empty($errors)) {
        $data = [
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'service_id' => $service_id,
            'car_model' => $car_model,
            'message' => $message,
            'user_id' => isUserLoggedIn() ? $_SESSION['user_id'] : null
        ];
        
        if (saveBooking($pdo, $data)) {
            // Сохраняем данные в сессию для страницы "спасибо"
            $_SESSION['booking_name'] = $name;
            
            // Получаем название услуги
            $stmt = $pdo->prepare("SELECT title FROM services WHERE id = ?");
            $stmt->execute([$service_id]);
            $service = $stmt->fetch();
            $_SESSION['service_name'] = $service['title'] ?? 'услугу';
            
            // Перенаправляем на страницу с игрой
            header('Location: thank-you.php');
            exit;
        } else {
            showAlert('Произошла ошибка при отправке. Попробуйте ещё раз.', 'error');
        }
    } else {
        showAlert(implode('<br>', $errors), 'error');
    }
}

header('Location: booking.php');
exit;

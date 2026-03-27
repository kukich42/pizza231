<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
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
    
    if (empty($message)) {
        $errors[] = 'Пожалуйста, введите сообщение';
    }
    
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = 'Введите корректный email';
    }
    
    if (empty($errors)) {
        $data = [
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'service_id' => null,
            'car_model' => null,
            'message' => 'Сообщение с контактной формы: ' . $message
        ];
        
        if (saveBooking($pdo, $data)) {
            showAlert('Спасибо! Ваше сообщение отправлено. Мы свяжемся с вами в ближайшее время.', 'success');
        } else {
            showAlert('Произошла ошибка при отправке. Попробуйте ещё раз.', 'error');
        }
    } else {
        showAlert(implode('<br>', $errors), 'error');
    }
}

header('Location: contact.php');
exit;

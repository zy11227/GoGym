<?php
//Author : Chin Sze Ching
session_start();
require_once '../models/RegistrationFactory.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? ''; 
    $confirm  = $_POST['password_confirm'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $gender   = trim($_POST['gender'] ?? '');
    $birthday = trim($_POST['birthday'] ?? '');
    $address  = trim($_POST['address'] ?? '');

    $_SESSION['form_data'] = [
        'name' => $name, 'email' => $email, 'phone' => $phone,
        'gender' => $gender, 'birthday' => $birthday, 'address' => $address
    ];

    $errors = [];

    if (empty($name)) $errors['name'] = "Full name is required.";
    if (empty($email)) $errors['email'] = "Email address is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Please enter a valid email format.";

    $clean_phone = preg_replace('/[^0-9]/', '', $phone);
    if (empty($clean_phone) || strlen($clean_phone) < 10) $errors['phone'] = "Valid phone number is required.";

    if (empty($password) || strlen($password) < 8) $errors['password'] = "Password must be at least 8 characters.";
    if ($password !== $confirm) $errors['password_confirm'] = "Passwords do not match.";

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: ../views/register.php");
        exit;
    }

    $userData = [
        'name' => $name, 'email' => $email, 'password' => $password, 
        'phone' => $clean_phone, 'gender' => $gender, 'birthday' => $birthday, 'address' => $address
    ];

    try {
        // using/get API
        $registrationMethod = RegistrationFactory::create('api');
        $result = $registrationMethod->register($userData);

        if ($result['status'] === 'success') {
            unset($_SESSION['form_data'], $_SESSION['errors']); 
            $_SESSION['register_success'] = "Welcome to the club, " . htmlspecialchars($name) . "! Please login to continue.";
            header("Location: ../views/login.php");
            exit;
        } else {
            $errorMsg = $result['message'] ?? 'Unknown error';
            
            if (strpos(strtolower($errorMsg), 'api error') !== false || strpos(strtolower($errorMsg), 'connection') !== false) {
                $_SESSION['errors'] = ['general' => $errorMsg];
            } elseif (strpos(strtolower($errorMsg), 'phone') !== false) {
                $_SESSION['errors'] = ['phone' => $errorMsg];
            } elseif (strpos(strtolower($errorMsg), 'gender') !== false) {
                $_SESSION['errors'] = ['gender' => $errorMsg];
            } elseif (strpos(strtolower($errorMsg), 'birthday') !== false) {
                $_SESSION['errors'] = ['birthday' => $errorMsg];
            } elseif (strpos(strtolower($errorMsg), 'address') !== false) {
                $_SESSION['errors'] = ['address' => $errorMsg];
            } else {
                $_SESSION['errors'] = ['email' => $errorMsg];
            }
            
            header("Location: ../views/register.php");
            exit;
        }

    } catch (Exception $e) {
        $_SESSION['errors'] = ['general' => "System Error: " . $e->getMessage()];
        header("Location: ../views/register.php");
        exit;
    }
} else {
    header("Location: ../views/register.php");
    exit;
}
?>
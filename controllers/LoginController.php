<?php
//Author : Chin Sze Ching

session_start();
require_once '../config/Database.php'; // Required for security state checks
require_once '../models/AuthFactory.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = Database::getInstance();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect_to = $_POST['redirect'] ?? '../index.php';

    $_SESSION['form_data'] = ['email' => $email];
    $errors = [];

    // Basic Form Validation
    if (empty($email)) $errors['email'] = "Email address is required.";
    if (empty($password)) $errors['password'] = "Password is required.";

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: ../views/login.php" . ($redirect_to !== '../index.php' ? "?redirect=" . urlencode($redirect_to) : ""));
        exit;
    }

    // 🛡️ SECURE CODING PRACTICE: Error Handling (Generic Messages)
    // To implement generic error messages  and avoid disclosing 
    // sensitive info in error responses[cite: 444].
    $genericError = "Invalid email address or password.";

    try {
        // 🛡️ SECURE CODING PRACTICE: Password Management (Pre-Authentication Check)
        // We check if the account is currently disabled/locked.
        $stmt = $db->prepare("SELECT id, failed_login_attempts, lockout_time FROM members WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Check if user is currently locked out
            if ($user['lockout_time'] && strtotime($user['lockout_time']) > time()) {
                $remaining = ceil((strtotime($user['lockout_time']) - time()) / 60);
                $_SESSION['errors']['general'] = "Account locked due to too many failed attempts. Try again in $remaining minutes.";
                header("Location: ../views/login.php?redirect=" . urlencode($redirect_to));
                exit;
            }

            try {
                // Attempt Authentication using the Factory
                $authMethod = AuthFactory::create('api');
                $member = $authMethod->authenticate(['email' => $email, 'password' => $password]);

                // SUCCESS: Reset failed attempts to 0 and clear lockout
                $db->prepare("UPDATE members SET failed_login_attempts = 0, lockout_time = NULL WHERE id = ?")
                   ->execute([$user['id']]);

                session_regenerate_id(true); 

                $_SESSION['member_id'] = $member['id'];
                $_SESSION['member_email'] = $member['email'];
                $_SESSION['full_name'] = $member['name'] ?? 'User'; 
                $_SESSION['membership_status'] = $member['membership_status'] ?? 'Active'; 
                $_SESSION['role'] = $member['role'] ?? 'member';

                unset($_SESSION['form_data'], $_SESSION['errors']);

                if ($_SESSION['role'] === 'admin') {
                    header("Location: ../views/admin_classes.php");
                } else {
                    header("Location: ../views/profile.php");
                }
                exit();

            } catch (Exception $e) {
                // ❌ AUTH FAILURE: Increment the failed attempts counter
                $attempts = $user['failed_login_attempts'] + 1;
                
                if ($attempts >= 5) {
                    // 🛡️ SECURE CODING PRACTICE: Password Management (Account Lockout)
                    // Enforce account disabling after 5 invalid attempts.
                    $lockUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    $db->prepare("UPDATE members SET failed_login_attempts = ?, lockout_time = ? WHERE id = ?")
                       ->execute([$attempts, $lockUntil, $user['id']]);
                    $_SESSION['errors']['general'] = "Too many failed attempts. Your account has been locked for 15 minutes.";
                } else {
                    $db->prepare("UPDATE members SET failed_login_attempts = ? WHERE id = ?")
                       ->execute([$attempts, $user['id']]);
                    $_SESSION['errors']['general'] = $genericError; // Generic Message 
                }
            }
        } else {
            // User not found in database
            $_SESSION['errors']['general'] = $genericError;
        }

    } catch (PDOException $e) {
        // 🛡️ SECURE CODING PRACTICE: Error Handling (Prevention of Info Disclosure)
        // We log the real error details privately on the server [cite: 135]
        // and show only a generic message to the user.
        error_log("Security Log - Login DB Error: " . $e->getMessage()); 
        $_SESSION['errors']['general'] = "A system error occurred. Please try again later.";
    }

    header("Location: ../views/login.php" . ($redirect_to !== '../index.php' ? "?redirect=" . urlencode($redirect_to) : ""));
    exit();
} else {
    header("Location: ../views/login.php");
    exit();
}
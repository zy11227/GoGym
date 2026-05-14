<?php
//Author : Lee Zheng Yan
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("UNAUTHORIZED ACCESS.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectUrl = '../views/admin_billing.php';

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Security Alert', 'message' => 'CSRF Token Validation Failed.'];
        header("Location: " . $redirectUrl);
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'refund_payment') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        
        try {
            $db = Database::getInstance();
            
            // 1. Fetch current payment status
            $stmt = $db->prepare("SELECT status, amount FROM payments WHERE id = ?");
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$payment) {
                $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Not Found', 'message' => 'Transaction not found.'];
            } elseif ($payment['status'] === 'Refunded') {
                $_SESSION['admin_alert'] = ['status' => 'warning', 'title' => 'Already Refunded', 'message' => 'This transaction has already been refunded.'];
            } elseif ($payment['status'] !== 'Completed') {
                $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Invalid State', 'message' => 'Only completed transactions can be refunded.'];
            } else {
                // 2. Process Refund State Transition
                $updateStmt = $db->prepare("UPDATE payments SET status = 'Refunded' WHERE id = ?");
                $updateStmt->execute([$paymentId]);
                
                $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Refund Issued', 'message' => 'RM ' . number_format($payment['amount'], 2) . ' has been successfully refunded.'];
            }
            
        } catch (PDOException $e) {
            $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Database Error', 'message' => 'Failed to process refund: ' . $e->getMessage()];
        }
    }

    header("Location: " . $redirectUrl);
    exit;
}
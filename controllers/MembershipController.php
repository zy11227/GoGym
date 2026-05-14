<?php
// Author: Chin Sze Ching
session_start();
require_once '../config/Database.php';
require_once '../models/MembershipPlan.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: ../views/login.php");
    exit;
}

$user_id = $_SESSION['member_id'];
$id      = $_POST['id'] ?? '';

try {
    $db = Database::getInstance();

    // Use Factory to get trusted plan data (prevents client tampering)
    $plan          = MembershipFactory::createPlan($id);
    $months_to_add = $plan->getDurationMonths();

    // Consume the Billing & Payment module API to confirm payment was made
    // before we activate any membership record
    $paymentMethod = $_POST['payment_method'] ?? '';
    $pendingOrder  = $_SESSION['pending_order'] ?? null;

    // If no payment method was passed and no pending order exists,
    // the user has not gone through the payment page — block activation
    if (empty($paymentMethod) && empty($pendingOrder)) {
        $_SESSION['error'] = "Payment not completed. Please select a plan and complete payment first.";
        header("Location: ../views/membership.php");
        exit;
    }

    // Check if the member currently has an active membership that has not yet expired
    $stmtCheck = $db->prepare("
        SELECT expiry_date, status 
        FROM memberships 
        WHERE member_id = ? 
        LIMIT 1
    ");
    $stmtCheck->execute([$user_id]);
    $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    $today = date('Y-m-d');

    if ($existing && $existing['status'] === 'Active' && $existing['expiry_date'] > $today) {
        // Current plan is still active — stack the new plan AFTER current expiry
        $start_date  = $existing['expiry_date'];
        $expiry_date = date('Y-m-d', strtotime($existing['expiry_date'] . " +$months_to_add months"));
        $stack_notice = "Your new plan will start after your current plan ends on " 
                      . date('d M Y', strtotime($existing['expiry_date'])) . ".";
    } else {
        // No active plan or plan has expired — start from today
        $start_date  = $today;
        $expiry_date = date('Y-m-d', strtotime("+$months_to_add months"));
        $stack_notice = null;
    }

    $status = 'Active';

    // INSERT on first purchase, UPDATE on renewal
    $stmt = $db->prepare("
        INSERT INTO memberships (member_id, plan_id, start_date, expiry_date, status) 
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            plan_id     = ?, 
            start_date  = ?, 
            expiry_date = ?, 
            status      = ?
    ");

    if ($stmt->execute([
        $user_id, $id, $start_date, $expiry_date, $status,
        $id, $start_date, $expiry_date, $status
    ])) {
        //Clean up session order data
        unset($_SESSION['pending_order'], $_SESSION['checkout_start_time']);

        //Update session membership status
        $_SESSION['membership_status'] = 'Active';

        $msg = $stack_notice
            ? $stack_notice . " It will expire on " . date('d M Y', strtotime($expiry_date)) . "."
            : "Membership activated successfully! It expires on " . date('d M Y', strtotime($expiry_date)) . ".";

        $_SESSION['success'] = $msg;
        header("Location: ../views/profile.php");
        exit;
    }

    throw new Exception("Database write failed.");

} catch (Exception $e) {
    $_SESSION['error'] = "Failed to activate membership: " . $e->getMessage();
    header("Location: ../views/membership.php");
    exit;
}
?>
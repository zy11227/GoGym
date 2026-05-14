<?php
// Author: Lee Zheng Yan
session_start();

// TURN ON ERROR REPORTING (Fixes the blank screen issue)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/Database.php';

if (!isset($_SESSION['member_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Error: Unauthorized access.");
}

$memberId = (int)$_SESSION['member_id'];
$planId = (int)$_POST['plan_id'];
$paymentMethod = trim($_POST['payment_method']);

// Get Sze Ching's dates (Default to today/next month if missing)
$startDate = $_POST['start_date'] ?? date('Y-m-d');
$expiryDate = $_POST['expiry_date'] ?? date('Y-m-d', strtotime('+1 month'));

$db = Database::getInstance();

try {
    // 1. Get the real price (Anti-Tampering)
    $stmt = $db->prepare("SELECT price FROM membership_plans WHERE id = ?");
    $stmt->execute([$planId]);
    $actualPrice = $stmt->fetchColumn();

    if (!$actualPrice) {
        die("Error: Invalid plan selected.");
    }

    // 2. Insert into Sze Ching's memberships table
    $insertStmt = $db->prepare("INSERT INTO memberships (member_id, plan_id, status, start_date, expiry_date, created_at) VALUES (?, ?, 'Pending', ?, ?, NOW())");
    $insertStmt->execute([$memberId, $planId, $startDate, $expiryDate]);
    $referenceId = $db->lastInsertId();

    // 3. Call Zheng Yan's Payment API
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/payment_api.php";

    $paymentPayload = [
        'action' => 'process_payment',
        'member_id' => $memberId,
        'reference_type' => 'Membership', 
        'reference_id' => $referenceId,
        'payment_method' => $paymentMethod,
        'amount' => (float)$actualPrice
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentPayload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);

    // 4. Handle Result
    if ($responseData && isset($responseData['status']) && $responseData['status'] === 'success') {
        unset($_SESSION['checkout_start_time']); 
        // Success! Go to your new invoice page
        header("Location: ../views/invoice.php?inv=" . $responseData['invoice_number']);
        exit;
    } else {
        $errorMsg = $responseData['message'] ?? 'API Failed: ' . $curlError;
        die("Payment API Error: " . $errorMsg . "<br><br>Raw Response: " . htmlspecialchars($response));
    }

} catch (PDOException $e) {
    // THIS WILL CATCH DATABASE CRASHES AND PRINT THEM INSTEAD OF A BLANK SCREEN
    die("Database Error Details: " . $e->getMessage());
} catch (Exception $e) {
    die("System Error Details: " . $e->getMessage());
}
?>
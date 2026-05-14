<?php

//Author : Lee Zheng Yan
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/PaymentService.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['action']) && $data['action'] === 'process_payment') {
    try {
        $db = Database::getInstance();
        $memberId = (int) ($data['member_id'] ?? 0);
        $refType = $data['reference_type'] ?? '';
        $refId = (int) ($data['reference_id'] ?? 0);
        $paymentMethod = $data['payment_method'] ?? 'Credit Card';

        if (!$memberId || !$refType || !$refId) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing required payment parameters.']);
            exit;
        }

        // SECURE CODING: Strict Server-Side Input Validation & Anti-Tampering
        $rawDbAmount = 0.00;

        if ($refType === 'Retail') {
            $stmt = $db->prepare("SELECT total_amount FROM orders WHERE id = ? AND member_id = ? AND status = 'Pending'");
            $stmt->execute([$refId, $memberId]);
            $rawDbAmount = $stmt->fetchColumn();
        } elseif ($refType === 'Membership') {
            // ZHENG YAN: The Fix! Use JOIN to get the correct price for this specific membership order
            $stmt = $db->prepare("
                SELECT mp.price 
                FROM memberships m
                JOIN membership_plans mp ON m.plan_id = mp.id 
                WHERE m.id = ?
            ");
            $stmt->execute([$refId]);
            $rawDbAmount = $stmt->fetchColumn();
        } elseif ($refType === 'Training') {
            $rawDbAmount = 100.00;
        }

        // ==========================================
        // THE FIX: The Ultimate Cleanup Filter
        // Strips out commas, spaces, and 'RM' just in case the database contains them
        // ==========================================
        $cleanString = str_replace(['RM', 'rm', ',', ' '], '', (string) $rawDbAmount);
        $calculatedAmount = (float) $cleanString;

        // Now PHP can properly check the math!
        if (!$calculatedAmount || $calculatedAmount <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid transaction or amount tampering detected. Payment rejected.']);
            exit;
        }

        $paymentService = new PaymentService();
        $result = $paymentService->processTransaction($memberId, $refType, $refId, $calculatedAmount, $paymentMethod);

        if ($result['status'] === 'success') {
            if ($refType === 'Retail') {
                $db->prepare("UPDATE orders SET status = 'Paid' WHERE id = ?")->execute([$refId]);
            } elseif ($refType === 'Training') {
                // FIX: Update BOTH columns for Personal Training Sessions
                $db->prepare("UPDATE personal_training_sessions 
                              SET payment_status = 'Paid', 
                                  session_status = 'Scheduled' 
                              WHERE id = ?")->execute([$refId]);
            } elseif ($refType === 'Membership') {
                // FIX: Add the missing Membership activation!
                $db->prepare("UPDATE memberships 
                              SET status = 'Active' 
                              WHERE id = ?")->execute([$refId]);
            }
        }

        echo json_encode($result);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid action or no data received.']);
}
?>
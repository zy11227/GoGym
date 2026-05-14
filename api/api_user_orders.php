<?php
// Lim Jia Li
header("Content-Type: application/json");
require_once __DIR__ . '/../config/Database.php';

// 
$member_id = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;

if ($member_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid member ID"]);
    exit;
}

try {
    $pdo = Database::getInstance();
    

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE member_id = ? ORDER BY created_at DESC");
    $stmt->execute([$member_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

   
    foreach ($orders as $key => $order) {
        $itemStmt = $pdo->prepare("
            SELECT oi.*, p.name, p.image_url, p.product_type AS category 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $itemStmt->execute([$order['id']]);
        
        $orders[$key]['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    }

 
    echo json_encode(["status" => "success", "data" => $orders]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
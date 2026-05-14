<?php
// Lim Jia Li
header("Content-Type: application/json");
require_once __DIR__ . '/../config/Database.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        $search = $_GET['search'] ?? '';
        $filter_status = $_GET['filter_status'] ?? '';
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $export = isset($_GET['export']) && $_GET['export'] === 'true';

        $whereClause = "WHERE 1=1";
        $params = [];

       
        if ($search !== '') {
            $whereClause .= " AND (o.id LIKE ? OR m.name LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($filter_status !== '') {
            $whereClause .= " AND o.shipping_status = ?";
            $params[] = $filter_status;
        }

        
        if ($export) {
            $stmt = $db->prepare("SELECT o.id, o.created_at, m.name, m.email, o.total_amount, o.status, o.shipping_status, o.estimated_delivery FROM orders o JOIN members m ON o.member_id = m.id $whereClause ORDER BY o.id DESC");
            $stmt->execute($params);
            echo json_encode(["status" => "success", "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
        }

        
        $countStmt = $db->prepare("SELECT COUNT(*) FROM orders o JOIN members m ON o.member_id = m.id $whereClause");
        $countStmt->execute($params);
        $totalOrders = $countStmt->fetchColumn();

        $sql = "SELECT o.*, m.name AS customer_name, m.email FROM orders o JOIN members m ON o.member_id = m.id $whereClause ORDER BY o.created_at DESC";
        if ($limit) $sql .= " LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "status" => "success", 
            "totalOrders" => $totalOrders, 
            "data" => $orders
        ]);
    } 
    
    
    elseif ($method === 'POST') {
        $input = json_decode(file_get_contents("php://input"), true);
        
        
        if (isset($input['action']) && $input['action'] === 'update_status') {
            $order_id = (int)$input['order_id'];
            $new_status = $input['shipping_status'];
            
            $stmt = $db->prepare("UPDATE orders SET shipping_status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            
            echo json_encode(["status" => "success", "message" => "Order #$order_id is now marked as '$new_status'."]);
        } 
        
        
        elseif (isset($input['action']) && $input['action'] === 'delete_order') {
            $order_id = (int)$input['order_id'];
            
            
            $stmtItems = $db->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmtItems->execute([$order_id]);
            
            
            $stmtOrder = $db->prepare("DELETE FROM orders WHERE id = ?");
            $stmtOrder->execute([$order_id]);
            
            echo json_encode(["status" => "success", "message" => "Order #$order_id has been permanently deleted."]);
        } 
        
        else {
            throw new Exception("Invalid Action");
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
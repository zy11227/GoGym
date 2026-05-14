<?php
// Lim Jia Li
header("Content-Type: application/json");
require_once __DIR__ . '/../config/Database.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance();

   
    if ($method === 'GET') {
        $search = $_GET['search'] ?? '';
        $filter_type = $_GET['filter_type'] ?? '';
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 8;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $export = isset($_GET['export']) && $_GET['export'] === 'true';

        $whereClause = "WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $whereClause .= " AND name LIKE ?";
            $params[] = "%$search%";
        }
        if ($filter_type !== '') {
            $whereClause .= " AND product_type = ?";
            $params[] = $filter_type;
        }

        if ($export) {
            $stmt = $db->prepare("SELECT id, name, product_type, price, stock_quantity, status FROM products $whereClause ORDER BY id DESC");
            $stmt->execute($params);
            echo json_encode(["status" => "success", "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
        }

        $countStmt = $db->prepare("SELECT COUNT(*) FROM products $whereClause");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        $stmt = $db->prepare("SELECT * FROM products $whereClause ORDER BY id DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        
        echo json_encode([
            "status" => "success",
            "totalProducts" => $total,
            "data" => $stmt->fetchAll(PDO::FETCH_ASSOC),
            "types" => $db->query("SELECT DISTINCT product_type FROM products WHERE product_type IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN)
        ]);
    } 

    elseif ($method === 'POST') {
        $input = json_decode(file_get_contents("php://input"), true);
        $action = $input['action'] ?? '';

        if ($action === 'add_product') {
            $stmt = $db->prepare("INSERT INTO products (name, price, product_type, stock_quantity, image_url, description, status) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$input['name'], $input['price'], $input['product_type'], $input['stock_quantity'], $input['image_url'], $input['description']]);
            echo json_encode(["status" => "success", "message" => "Product added."]);
        } 
        elseif ($action === 'edit_product') {
            $stmt = $db->prepare("UPDATE products SET name=?, price=?, product_type=?, stock_quantity=?, image_url=?, description=? WHERE id=?");
            $stmt->execute([$input['name'], $input['price'], $input['product_type'], $input['stock_quantity'], $input['image_url'], $input['description'], $input['id']]);
            echo json_encode(["status" => "success", "message" => "Product updated."]);
        } 
        elseif ($action === 'delete_product') {
            $stmt = $db->prepare("DELETE FROM products WHERE id=?");
            $stmt->execute([$input['id']]);
            echo json_encode(["status" => "success", "message" => "Product deleted."]);
        } 
        elseif ($action === 'toggle_status') {
            $stmt = $db->prepare("UPDATE products SET status = NOT status WHERE id=?");
            $stmt->execute([$input['id']]);
            echo json_encode(["status" => "success", "message" => "Status toggled."]);
        }
        elseif ($action === 'bulk_action') {
            $ids = $input['selected_ids'];
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            if ($input['bulk_type'] === 'delete') {
                $stmt = $db->prepare("DELETE FROM products WHERE id IN ($placeholders)");
            } else {
                $status = ($input['bulk_type'] === 'activate') ? 1 : 0;
                $stmt = $db->prepare("UPDATE products SET status = $status WHERE id IN ($placeholders)");
            }
            $stmt->execute($ids);
            echo json_encode(["status" => "success", "message" => "Bulk action completed."]);
        }
    }
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
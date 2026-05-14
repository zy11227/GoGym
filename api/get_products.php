<?php
// Lim Jia Li
header("Content-Type: application/json");
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    
    $stmt = $db->query("SELECT * FROM products ORDER BY id ASC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($products);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
<?php
// GoGym/api/get_slots.php
ini_set('display_errors', 0); // Keep hidden so JSON doesn't break
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/Database.php';
require_once '../models/TrainerService.php'; // 🟢 FIXED: Looking for the new Service!

$instructor_id = (int)($_GET['instructor_id'] ?? 0);
$date = $_GET['date'] ?? '';

if ($instructor_id > 0 && !empty($date)) {
    try {
        $slots = TrainerService::getAvailableSlots($instructor_id, $date);
        echo json_encode(['status' => 'success', 'slots' => $slots]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
}
?>
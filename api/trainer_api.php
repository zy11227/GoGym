<?php
// Author : Chin Wai Kin
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/TrainerService.php'; 

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['action'])) {
    try {
        if ($data['action'] === 'book') {
            echo json_encode(TrainerService::processBookingDB( 
                (int)$data['member_id'], 
                (int)$data['instructor_id'], 
                $data['session_date'],
                $data['start_time'],
                $data['end_time']
            ));
        } else {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'No data received by the API.']);
}
?>
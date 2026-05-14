<-<!-- Lim Jun Jie -->
<?php
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/EventFacade.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['action'])) {
    try {
        if ($data['action'] === 'getPublishedEvents') {
            echo json_encode([
                "status" => "success", 
                "timeStamp" => date('Y-m-d H:i:s'),
                "data" => EventFacade::getPublishedEventsDB()
            ]);
        } elseif ($data['action'] === 'getAllEvents') {
            echo json_encode([
                "status" => "success", 
                "timeStamp" => date('Y-m-d H:i:s'),
                "data" => EventFacade::getAllEventsDB()
            ]);
        } else {
            http_response_code(400); echo json_encode(["status" => "error", "message" => "Unknown action."]);
        }
    } catch (Exception $e) {
        http_response_code(500); echo json_encode(["status" => "error", "message" => "Server Error."]);
    }
}
?>
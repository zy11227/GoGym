<?php
//Author : Lim Jun Jie
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/ClassDataFacade.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['action'])) {
    try {
        if ($data['action'] === 'getWeeklySchedules') {
            echo json_encode([
                "status" => "success", 
                "timeStamp" => date('Y-m-d H:i:s'),
                "data" => ClassDataFacade::getWeeklySchedulesDB($data['club_id'], $data['member_id'])
            ]);
        } elseif ($data['action'] === 'getMemberBookings') {
            echo json_encode(["status" => "success", "timeStamp" => date('Y-m-d H:i:s'),"data" => ClassDataFacade::getMemberBookingsDB($data['member_id'])]);
        } elseif ($data['action'] === 'getMemberWaitlists') {
            echo json_encode(["status" => "success", "timeStamp" => date('Y-m-d H:i:s'), "data" => ClassDataFacade::getMemberWaitlistsDB($data['member_id'])]);
        } elseif ($data['action'] === 'getAllClasses') {
            echo json_encode(["status" => "success", "timeStamp" => date('Y-m-d H:i:s'),"data" => ClassDataFacade::getAllClassesDB()]);
        } elseif ($data['action'] === 'getAllSchedules') {
            echo json_encode(["status" => "success", "timeStamp" => date('Y-m-d H:i:s'),"data" => ClassDataFacade::getAllSchedulesDB()]);
        } elseif ($data['action'] === 'getAllInstructors') {
            echo json_encode(["status" => "success", "timeStamp" => date('Y-m-d H:i:s'),"data" => ClassDataFacade::getAllInstructorsDB()]);
        } else {
            http_response_code(400); echo json_encode(["status" => "error", "timeStamp" => date('Y-m-d H:i:s'),"message" => "Unknown action."]);
        }
    } catch (Exception $e) {
        http_response_code(500); echo json_encode(["status" => "error", "timeStamp" => date('Y-m-d H:i:s'),"message" => "Server Error."]);
    }
}
?>
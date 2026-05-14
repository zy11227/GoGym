<?php
//Author : Lim Jun Jie
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/AdminClassFacade.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['action'])) {
    try {
        switch ($data['action']) {
            case 'add_class': 
                echo json_encode(AdminClassFacade::processAddClassDB($data['name'], $data['category'], $data['description'], $data['capacity'])); 
                break;
            case 'edit_class': 
                echo json_encode(AdminClassFacade::processEditClassDB($data['id'], $data['name'], $data['category'], $data['description'], $data['capacity'])); 
                break;
            case 'delete_class': 
                echo json_encode(AdminClassFacade::processDeleteClassDB($data['id'])); 
                break;
            
            case 'add_instructor': 
                echo json_encode(AdminClassFacade::processAddInstructorDB($data['name'], $data['specialty'])); 
                break;
            case 'edit_instructor': 
                echo json_encode(AdminClassFacade::processEditInstructorDB($data['id'], $data['name'], $data['specialty'])); 
                break;
            case 'delete_instructor': 
                echo json_encode(AdminClassFacade::processDeleteInstructorDB($data['id'])); 
                break;

            case 'add_schedule': 
                echo json_encode(AdminClassFacade::processAddScheduleDB($data['class_id'], $data['instructor_id'], $data['day'], $data['start_time'], $data['end_time'])); 
                break;
            case 'edit_schedule': 
                echo json_encode(AdminClassFacade::processEditScheduleDB($data['id'], $data['class_id'], $data['instructor_id'], $data['day'], $data['start_time'], $data['end_time'])); 
                break;
            case 'delete_schedule': 
                echo json_encode(AdminClassFacade::processDeleteScheduleDB($data['id'])); 
                break;
            
            default: 
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing action parameter.']);
}
?>



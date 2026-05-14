<?php
//Author : Lim Jun Jie
ini_set('display_errors', 0);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/ClassBookingFacade.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['action'])) {
    try {
        if ($data['action'] === 'book') {
            echo json_encode(ClassBookingFacade::processBookingDB($data['member_id'], $data['schedule_id'], $data['class_date']));
        } elseif ($data['action'] === 'cancel') {
            echo json_encode(ClassBookingFacade::processCancelDB($data['member_id'], $data['schedule_id'], $data['class_date']));
        } elseif ($data['action'] === 'join_waitlist') {
            echo json_encode(ClassBookingFacade::processWaitlistDB($data['member_id'], $data['schedule_id'], $data['class_date']));
        } elseif ($data['action'] === 'leave_waitlist') {
            echo json_encode(ClassBookingFacade::processLeaveWaitlistDB($data['member_id'], $data['schedule_id'], $data['class_date']));
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()]);
    }
}
?>
<?php
//Author : Lim Jun Jie
session_start();
require_once '../models/ClassBookingFacade.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: ../views/login.php");
    exit;
}
$memberId = $_SESSION['member_id']; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $redirectUrl = $_POST['redirect'] ?? '../views/timetable.php';

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['booking_alert'] = ['status' => 'error', 'title' => 'Security Alert', 'message' => 'CSRF Token Validation Failed. Request blocked.'];
        header("Location: " . $redirectUrl);
        exit;
    }

    $scheduleId = (int)($_POST['schedule_id'] ?? 0);
    $classDate = $_POST['class_date'] ?? null;
    $action = $_POST['action'] ?? 'book'; 

    if ($scheduleId && $classDate) {
        if ($action === 'cancel') {
            $result = ClassBookingFacade::cancelClass($memberId, $scheduleId, $classDate);
        } elseif ($action === 'join_waitlist') {
            $result = ClassBookingFacade::joinWaitlist($memberId, $scheduleId, $classDate);
        } elseif ($action === 'leave_waitlist') {
            $result = ClassBookingFacade::leaveWaitlist($memberId, $scheduleId, $classDate);
        } else {
            $result = ClassBookingFacade::bookClass($memberId, $scheduleId, $classDate);
        }
        $_SESSION['booking_alert'] = $result;
    }
    
    header("Location: " . $redirectUrl);
    exit;
} else {
    header("Location: ../views/timetable.php");
    exit;
}
?>
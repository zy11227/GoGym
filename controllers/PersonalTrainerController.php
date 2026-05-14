<?php
// Author : Chin Wai Kin
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once '../config/Database.php'; 
require_once '../models/TrainerService.php'; 
require_once '../models/TrainerObserver.php'; 

if (!isset($_SESSION['member_id'])) {
    header("Location: ../views/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $memberId = $_SESSION['member_id'];
    $action = $_POST['action'] ?? 'book';
    $redirectUrl = $_POST['redirect'] ?? '../views/personal_trainer.php';

    if ($action === 'book') {
        $instructorId = (int)($_POST['instructor_id'] ?? 0);
        $sessionDate = trim(strip_tags($_POST['session_date'] ?? ''));
        $startTime = trim(strip_tags($_POST['start_time'] ?? ''));
        
        $endTime = '';
        if (!empty($startTime)) {
            $endTime = date('H:i', strtotime($startTime . ' +1 hour'));
        }

        if ($instructorId && $sessionDate && $startTime && $endTime) {
            $result = TrainerService::bookSession($memberId, $instructorId, $sessionDate, $startTime, $endTime);
            
            if ($result['status'] === 'success') {
                $db = Database::getInstance();

                $stmtPlan = $db->prepare("
                    SELECT mp.plan_name 
                    FROM memberships m
                    JOIN membership_plans mp ON m.plan_id = mp.id
                    WHERE m.member_id = ? AND m.status = 'Active'
                ");
                $stmtPlan->execute([$memberId]);
                $userPlan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
                $planName = $userPlan ? $userPlan['plan_name'] : 'None';

                if (strpos($planName, 'VIP') !== false) {
                    $db->prepare("
                        UPDATE personal_training_sessions 
                        SET session_status = 'Scheduled', payment_status = 'Paid' 
                        WHERE member_id = ? AND session_date = ? AND start_time = ?
                    ")->execute([$memberId, $sessionDate, $startTime]);

                    $_SESSION['booking_alert'] = [
                        'status' => 'success',
                        'title' => 'VIP Booking Confirmed!',
                        'message' => 'Your session is booked. As a 12-Month VIP, this session is completely FREE.'
                    ];
                } else {
                    $db->prepare("
                        UPDATE personal_training_sessions 
                        SET session_status = 'Pending Payment', payment_status = 'Pending' 
                        WHERE member_id = ? AND session_date = ? AND start_time = ?
                    ")->execute([$memberId, $sessionDate, $startTime]);

                    $_SESSION['booking_alert'] = [
                        'status' => 'warning',
                        'title' => 'Spot Held!',
                        'message' => 'Spot reserved! You have 15 minutes to complete payment on your profile.'
                    ];
                }

                $subject = new TrainerObserverSubject(); 
                
                if (class_exists('EmailTrainerObserver')) {
                    $subject->attach(new EmailTrainerObserver()); 
                }
                if (class_exists('PaymentTrainerObserver')) {
                    $subject->attach(new PaymentTrainerObserver()); 
                }
                
                $subject->notifyAllObservers([
                    'member_id' => $memberId,
                    'instructor_id' => $instructorId,
                    'date' => $sessionDate,
                    'start_time' => $startTime
                ]);

            } else {
                $_SESSION['booking_alert'] = $result; 
            }
        } else {
            $_SESSION['booking_alert'] = ['status' => 'error', 'title' => 'Validation Error', 'message' => 'Please fill in all required fields.'];
        }
    } 

    elseif ($action === 'pay_session' && isset($_POST['session_id'])) {
        $sessionId = (int)$_POST['session_id'];
        $db = Database::getInstance();
        
        $stmtCheck = $db->prepare("SELECT created_at FROM personal_training_sessions WHERE id = ?");
        $stmtCheck->execute([$sessionId]);
        $createdAt = $stmtCheck->fetchColumn();
        
        if ($createdAt && strtotime($createdAt) < (time() - 900)) {
            $db->prepare("UPDATE personal_training_sessions SET session_status = 'Cancelled', payment_status = 'Voided' WHERE id = ?")->execute([$sessionId]);
            
            $_SESSION['booking_alert'] = [
                'status' => 'error', 
                'title' => 'Time Expired', 
                'message' => 'Your 15-minute payment window expired. The spot was released. Please book again.'
            ];
        } else {
            $db->prepare("UPDATE personal_training_sessions SET session_status = 'Scheduled', payment_status = 'Paid' WHERE id = ? AND member_id = ?")
               ->execute([$sessionId, $memberId]);
               
            $_SESSION['booking_alert'] = [
                'status' => 'success', 
                'title' => 'Payment Successful', 
                'message' => 'Thank you! Your personal training session is now fully secured.'
            ];
        }
    }

    elseif ($action === 'cancel' && isset($_POST['session_id'])) {
        $sessionId = (int)$_POST['session_id'];
        $db = Database::getInstance();

        $updateSession = $db->prepare("
            UPDATE personal_training_sessions 
            SET session_status = 'Pending Cancellation' 
            WHERE id = ? AND member_id = ?
        ");
        $updateSession->execute([$sessionId, $memberId]);

        $_SESSION['booking_alert'] = [
            'status' => 'success', 
            'title' => 'Request Sent', 
            'message' => 'Your cancellation request has been sent to the gym admin for approval.'
        ];
    } 
    else {
        $_SESSION['booking_alert'] = ['status' => 'error', 'title' => 'Error', 'message' => 'Invalid action.'];
    }
    
    header("Location: " . $redirectUrl);
    exit;
} else {
    header("Location: ../views/personal_trainer.php");
    exit;
}
?>
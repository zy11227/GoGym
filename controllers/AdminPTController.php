<?php
// Author : Chin Wai Kin
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once '../config/Database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: /GoGym/views/login.php"); 
    exit; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirectUrl = '/GoGym/views/admin_pt.php'; 
    
    try {
        $db = Database::getInstance();

        if ($action === 'add_availability') {
            $instructorId = (int)$_POST['instructor_id'];
            $day = $_POST['day_of_week'];
            $start = $_POST['start_time'];
            $end = $_POST['end_time'];

            if (strtotime($start) >= strtotime($end)) {
                $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Invalid Time', 'message' => 'Start time must be before end time.'];
            } else {
                $stmtCheck = $db->prepare("
                    SELECT id FROM trainer_availability 
                    WHERE instructor_id = ? 
                    AND day_of_week = ? 
                    AND (start_time < ? AND end_time > ?)
                ");
                $stmtCheck->execute([$instructorId, $day, $end, $start]);

                if ($stmtCheck->fetch()) {
                    $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Shift Clash', 'message' => 'This trainer already has an overlapping shift on this day.'];
                } else {
                    $stmt = $db->prepare("INSERT INTO trainer_availability (instructor_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$instructorId, $day, $start, $end]);
                    $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Added!', 'message' => 'Trainer working hours saved successfully.'];
                }
            }
        } 
        elseif ($action === 'delete_availability') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("DELETE FROM trainer_availability WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Deleted', 'message' => 'Working hours removed.'];
        }
        elseif ($action === 'cancel_session') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE personal_training_sessions SET session_status = 'Cancelled' WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Cancelled', 'message' => 'The 1-on-1 session was cancelled.'];
        }
        elseif ($action === 'approve_cancel') {
            $id = (int)$_POST['id'];
            
            $stmtGet = $db->prepare("SELECT member_id FROM personal_training_sessions WHERE id = ?");
            $stmtGet->execute([$id]);
            $sessionData = $stmtGet->fetch(PDO::FETCH_ASSOC);
            
            if ($sessionData) {
                $memberId = $sessionData['member_id'];
                
                $stmtPlan = $db->prepare("
                    SELECT mp.plan_name 
                    FROM memberships m
                    JOIN membership_plans mp ON m.plan_id = mp.id
                    WHERE m.member_id = ? AND m.status = 'Active'
                ");
                $stmtPlan->execute([$memberId]);
                $userPlan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
                $planName = $userPlan ? $userPlan['plan_name'] : 'None';

                $updateSession = $db->prepare("UPDATE personal_training_sessions SET session_status = 'Cancelled' WHERE id = ?");
                $updateSession->execute([$id]);

                // Refund Check
                if (strpos($planName, 'VIP') === false) {
                    $stmtPayCheck = $db->prepare("SELECT payment_status FROM personal_training_sessions WHERE id = ?");
                    $stmtPayCheck->execute([$id]);
                    $payStatus = $stmtPayCheck->fetchColumn();

                    if ($payStatus === 'Paid') {
                        $updatePayment = $db->prepare("UPDATE personal_training_sessions SET payment_status = 'Refunded' WHERE id = ?");
                        $updatePayment->execute([$id]);
                    } else {
                        $updatePayment = $db->prepare("UPDATE personal_training_sessions SET payment_status = 'Voided' WHERE id = ?");
                        $updatePayment->execute([$id]);
                    }
                }

                $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Approved', 'message' => 'Cancellation approved. Refunds processed if applicable.'];
            }
        }
        elseif ($action === 'reject_cancel') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE personal_training_sessions SET session_status = 'Scheduled' WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['admin_alert'] = ['status' => 'info', 'title' => 'Rejected', 'message' => 'Cancellation request rejected. The session remains scheduled.'];
        }
        elseif ($action === 'complete_session') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE personal_training_sessions SET session_status = 'Completed' WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Completed', 'message' => 'Session marked as successfully completed.'];
        }
        
    } catch (PDOException $e) {
        $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Database Error', 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        die("FATAL ERROR: " . $e->getMessage() . " on line " . $e->getLine());
    }

    header("Location: " . $redirectUrl);
    exit;
} else {
    header("Location: /GoGym/views/admin_pt.php");
    exit;
}
?>
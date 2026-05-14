<?php
//Author : Lim Jun Jie
session_start();
require_once '../models/AdminClassFacade.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("UNAUTHORIZED ACCESS. This incident will be reported.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $redirectUrl = trim($_POST['redirect'] ?? '../views/admin_classes.php');

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Security Alert', 'message' => 'CSRF Token Validation Failed. Request blocked.'];
        header("Location: " . $redirectUrl);
        exit;
    }

    $action = trim($_POST['action'] ?? '');
    $result = [];

    switch ($action) {
        case 'add_class':
        case 'edit_class':
            $id = (int)($_POST['id'] ?? 0);
            $name = trim(htmlspecialchars(strip_tags($_POST['name'] ?? '')));
            $category = trim(htmlspecialchars(strip_tags($_POST['category'] ?? '')));
            $description = trim(htmlspecialchars(strip_tags($_POST['description'] ?? '')));
            $capacity = (int)($_POST['capacity'] ?? 0);

            if (empty($name) || empty($category) || $capacity < 1) {
                $result = ['status' => 'error', 'title' => 'Validation Error', 'message' => 'Please fill in all required fields correctly.'];
            } else {
                if ($action === 'add_class') $result = AdminClassFacade::addClass($name, $category, $description, $capacity);
                else $result = AdminClassFacade::editClass($id, $name, $category, $description, $capacity);
            }
            break;

        case 'delete_class':
            $result = AdminClassFacade::deleteClass((int)($_POST['id'] ?? 0));
            break;
        case 'add_instructor':
        case 'edit_instructor':
            $id = (int)($_POST['id'] ?? 0);
            $name = trim(htmlspecialchars(strip_tags($_POST['name'] ?? '')));
            
            $specialties_array = $_POST['specialties'] ?? [];
            $custom_specialty = trim(htmlspecialchars(strip_tags($_POST['custom_specialty'] ?? '')));

            if (!empty($custom_specialty)) {
                $custom_parts = array_map('trim', explode(',', $custom_specialty));
                $specialties_array = array_merge($specialties_array, $custom_parts);
            }

            $specialties_array = array_unique(array_filter($specialties_array));
            $final_specialty = implode(', ', $specialties_array);

            if (empty($name) || empty($final_specialty)) {
                $result = ['status' => 'error', 'title' => 'Validation Error', 'message' => 'Instructor Name and at least one specialty are required.'];
            } else {
                if ($action === 'add_instructor') $result = AdminClassFacade::addInstructor($name, $final_specialty);
                else $result = AdminClassFacade::editInstructor($id, $name, $final_specialty);
            }
            break;

        case 'delete_instructor':
            $result = AdminClassFacade::deleteInstructor((int)($_POST['id'] ?? 0));
            break;

        // SCHEDULES MANAGEMENT
        case 'add_schedule':
        case 'edit_schedule':
            $id = (int)($_POST['id'] ?? 0);
            $class_id = (int)($_POST['class_id'] ?? 0);
            $instructor_id = (int)($_POST['instructor_id'] ?? 0);
            $day = trim(strtoupper(strip_tags($_POST['day'] ?? '')));
            $start_time = trim(strip_tags($_POST['start_time'] ?? ''));
            $duration = (int)($_POST['duration'] ?? 0);

            if ($class_id <= 0 || $instructor_id <= 0 || empty($start_time) || $duration <= 0) {
                $result = ['status' => 'error', 'title' => 'Validation Error', 'message' => 'Invalid schedule data.'];
            } else {
                $end_time = date('H:i', strtotime($start_time . " +{$duration} minutes"));
                if ($action === 'add_schedule') $result = AdminClassFacade::addSchedule($class_id, $instructor_id, $day, $start_time, $end_time);
                else $result = AdminClassFacade::editSchedule($id, $class_id, $instructor_id, $day, $start_time, $end_time);
            }
            break;

        case 'delete_schedule':
            $result = AdminClassFacade::deleteSchedule((int)($_POST['id'] ?? 0));
            break;
            
        default:
            $result = ['status' => 'error', 'title' => 'Security Alert', 'message' => 'Invalid action.'];
    }

    $_SESSION['admin_alert'] = $result;
    header("Location: " . $redirectUrl);
    exit;
} else {
    header("Location: ../views/admin_classes.php");
    exit;
}
?>
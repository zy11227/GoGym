<?php
//Author : Lim Jun Jie
session_start();
require_once '../models/EventFacade.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("UNAUTHORIZED ACCESS.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirectUrl = trim($_POST['redirect'] ?? '../views/admin_events.php');
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Security Alert', 'message' => 'CSRF Token Validation Failed.'];
        header("Location: " . $redirectUrl);
        exit;
    }

    $action = trim($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $title = trim(htmlspecialchars(strip_tags($_POST['title'] ?? '')));
    $desc = trim(htmlspecialchars(strip_tags($_POST['description'] ?? '')));
    
    $eventDateStr = !empty($_POST['event_date']) ? $_POST['event_date'] : '';
    $publishDateStr = !empty($_POST['publish_date']) ? $_POST['publish_date'] : date('Y-m-d H:i:s');

    $eventTime = strtotime($eventDateStr);
    $publishTime = strtotime($publishDateStr);
    $currentTime = time() - 60; 
    if ($action === 'delete_event') {
        if ($id <= 0) {
            $result = ['status' => 'error', 'title' => 'Error', 'message' => 'Invalid Event ID.'];
        } else {
            $result = EventFacade::deleteEvent($id);
        }
    } 
    else {
        if (empty($title) || empty($eventDateStr)) {
            $result = ['status' => 'error', 'title' => 'Validation Failed', 'message' => 'Title and Event Date are required.'];
        } elseif ($eventTime < $currentTime) {
            // event cannot be past
            $result = ['status' => 'error', 'title' => 'Date Error', 'message' => 'The actual Event Date cannot be in the past.'];
        } elseif ($publishTime > $eventTime) {
            // publish cannot late than event date
            $result = ['status' => 'error', 'title' => 'Logic Error', 'message' => 'Publish Date cannot be later than the Event Date itself.'];
        } elseif ($action === 'add_event' && $publishTime < $currentTime) {
            // publish cannot be past
            $result = ['status' => 'error', 'title' => 'Time Travel Denied', 'message' => 'You cannot set a publish date in the past for a new event.'];
        } else {
            // done
            if ($action === 'add_event') {
                $result = EventFacade::addEvent($title, $desc, $eventDateStr, $publishDateStr);
            } elseif ($action === 'edit_event') {
                $result = EventFacade::editEvent($id, $title, $desc, $eventDateStr, $publishDateStr);
            } else {
                $result = ['status' => 'error', 'title' => 'Unknown Action', 'message' => 'Invalid request action.'];
            }
        }
    }

    $_SESSION['admin_alert'] = $result;
    header("Location: " . $redirectUrl);
    exit;
}
?>
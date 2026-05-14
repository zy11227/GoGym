<?php
//Author : Lim Jun Jie
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['member_id'])) {
    $_SESSION['error'] = "You must be logged in to join an event.";
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['event_id'])) {
    $eventId = $_POST['event_id'];
    $memberId = $_SESSION['member_id'];

    try {
        $db = Database::getInstance();
        
        $stmt = $db->prepare("INSERT INTO event_registrations (event_id, member_id) VALUES (?, ?)");
        $stmt->execute([$eventId, $memberId]);

        $_SESSION['msg'] = "Successfully registered for the event!";
        
    } catch (PDOException $e) {
        // Error code 23000 means they already joined (because of the UNIQUE constraint we added in Step 1)
        if ($e->getCode() == 23000) {
            $_SESSION['msg'] = "You are already registered for this event!";
        } else {
            $_SESSION['msg'] = "An error occurred. Please try again.";
        }
    }
}

header("Location: events.php");
exit();
?>
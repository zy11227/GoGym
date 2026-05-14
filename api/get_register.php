<?php
//Author : Chin Sze Ching
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/RegistrationFactory.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data)) {
    $errors = [];
    
    if (empty($data['name'])) $errors[] = "Name is required.";
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($data['password']) || strlen($data['password']) < 8) $errors[] = "Password must be at least 8 characters.";
    if (empty($data['phone'])) $errors[] = "Phone number is required.";
    
    if (empty($data['gender'])) {
        $errors[] = "Gender is required.";
    } elseif (!in_array(strtolower($data['gender']), ['male', 'female', 'other'])) {
        $errors[] = "Invalid gender selection.";
    }

    if (empty($data['birthday'])) {
        $errors[] = "Birthday is required.";
    } else {
        $bday = DateTime::createFromFormat('Y-m-d', $data['birthday']);
        if (!$bday || $bday->format('Y-m-d') !== $data['birthday']) {
            $errors[] = "Invalid birthday format.";
        } elseif ($bday > new DateTime()) {
            $errors[] = "Birthday cannot be in the future.";
        }
    }

    if (empty($data['address'])) {
        $errors[] = "Address is required.";
    } elseif (strlen(trim($data['address'])) < 10) {
        $errors[] = "Address is too short (minimum 10 characters).";
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => $errors[0]]);
        exit;
    }

    try {
        $registrationMethod = RegistrationFactory::create('standard');
        $result = $registrationMethod->register($data);

        if ($result['status'] === 'success') {
            http_response_code(200);
            echo json_encode($result);
        } else {
            http_response_code(400);
            echo json_encode($result);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Server Error: " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "No data received."]);
}
?>
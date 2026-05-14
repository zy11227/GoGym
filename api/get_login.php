<?php
//Author : Chin Sze Ching
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");

require_once '../config/Database.php';
require_once '../models/AuthFactory.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['email']) && !empty($data['password'])) {
    try {
        $authMethod = AuthFactory::create('email');
        $member = $authMethod->authenticate(['email' => $data['email'], 'password' => $data['password']]);

        if ($member) {
            unset($member['password']);
            http_response_code(200);
            echo json_encode(["status" => "success", "member" => $member]);
        } else {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Server Error: " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing credentials."]);
}
?>
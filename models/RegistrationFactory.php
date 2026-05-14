<?php
//Author : Chin Sze Ching
require_once '../config/Database.php';

interface RegistrationMethod {
    public function register(array $data): array; 
}

class StandardRegistration implements RegistrationMethod {
    public function register(array $data): array {
        $db = Database::getInstance();
        try {
            $check_stmt = $db->prepare("SELECT email, phone_number FROM members WHERE email = ? OR phone_number = ?");
            $check_stmt->execute([$data['email'], $data['phone']]);
            $existing_user = $check_stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing_user) {
                if (strtolower($existing_user['email']) === strtolower($data['email'])) {
                    return ['status' => 'error', 'message' => 'An account with this email address already exists.'];
                } elseif ($existing_user['phone_number'] === $data['phone']) {
                    return ['status' => 'error', 'message' => 'This phone number is already registered.'];
                }
            }

            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO members (name, email, password, phone_number, gender, birthday, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([
                $data['name'], $data['email'], $hashed_password, 
                $data['phone'], $data['gender'], $data['birthday'], $data['address']
            ])) {
                return ['status' => 'success', 'message' => 'Account created successfully!'];
            }
            return ['status' => 'error', 'message' => 'Could not create account.'];

        } catch (PDOException $e) {
            return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}

class ApiRegistration implements RegistrationMethod {
    public function register(array $data): array {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $domain = $_SERVER['HTTP_HOST'];
        $baseDir = dirname(dirname($_SERVER['SCRIPT_NAME'])); 
        // 指向你的 register API
        $apiUrl = $protocol . "://" . $domain . $baseDir . "/api/get_register.php";

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $responseData = json_decode($response, true);
        
        // json error
        if ($responseData === null) {
            $rawOutput = substr(strip_tags($response), 0, 150);
            return [
                'status' => 'error', 
                'message' => 'API Error (Not JSON): ' . ($rawOutput ?: $error)
            ];
        }

        return $responseData;
    }
}

class RegistrationFactory {
    public static function create(string $type): RegistrationMethod {
        switch ($type) {
            case 'standard': return new StandardRegistration(); // Provider use
            case 'api': return new ApiRegistration();           // Consumer use
            default: throw new Exception("Invalid registration type.");
        }
    }
}
?>
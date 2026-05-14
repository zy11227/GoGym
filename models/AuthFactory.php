<?php
// Author: Chin Sze Ching

// to dynamically switch between Database login and API login.

require_once '../config/Database.php';

interface AuthMethod {
    public function authenticate(array $credentials);
}


class EmailPasswordAuth implements AuthMethod {
    public function authenticate(array $credentials) {
        $db = Database::getInstance();
        
        // Sanitize email input
        $email = filter_var($credentials['email'], FILTER_SANITIZE_EMAIL);
        
        // Fetch the user record from the database
        $stmt = $db->prepare("SELECT * FROM members WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify the hashed password
        if ($member && password_verify($credentials['password'], $member['password'])) {
            return $member; 
        }
        return false; 
    }
}

// It handles the Consumer
// logic by calling an external RESTful API instead of the database.

class ApiAuth implements AuthMethod {
    public function authenticate(array $credentials) {
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $domain = $_SERVER['HTTP_HOST'];
        $baseDir = dirname(dirname($_SERVER['SCRIPT_NAME'])); 
        
        // Target API Endpoint
        $apiUrl = $protocol . "://" . $domain . $baseDir . "/api/get_login.php";

        // Call the external API using cURL
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($credentials));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $responseData = json_decode($response, true);

        if ($responseData === null) {
            $rawOutput = substr(strip_tags($response), 0, 150);
            throw new Exception("API Error (Not JSON). Raw output: " . ($rawOutput ?: $error));
        }

        if (isset($responseData['status']) && $responseData['status'] === 'success') {
            return $responseData['member']; 
        }
        
        throw new Exception($responseData['message'] ?? "Invalid email or password.");
    }
}

class AuthFactory {
    public static function create(string $type): AuthMethod {
        switch ($type) {
            case 'email': 
                return new EmailPasswordAuth(); // Manufactures Product A
            case 'api': 
                return new ApiAuth();           // Manufactures Product B
            default: 
                throw new Exception("Invalid auth method.");
        }
    }
}
?>
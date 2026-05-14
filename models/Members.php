<?php
// Author: Chin Sze Ching
require_once '../config/Database.php';

class MemberFactory {
    
    public static function createByEmail(string $email): ?Members {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM members WHERE email = ?");
        $stmt->execute([$email]);
        // Manufactures and returns a Members object
        return $stmt->fetchObject('Members') ?: null;
    }

    public static function createById(int $id): ?Members {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
        $stmt->execute([$id]);
        // Manufactures and returns a Members object
        return $stmt->fetchObject('Members') ?: null;
    }
}

class Members {
    public $id;
    public $name;         
    public $email;
    public $password;
    public $phone_number;   
    public $gender;         
    public $birthday;       
    public $address;        
    public $role;          
    public $created_at;    
    public ?object $membership = null;


    public static function findByEmail(string $email): ?self {
        return MemberFactory::createByEmail($email);
    }

    public static function findById(int $id): ?self {
        return MemberFactory::createById($id);
    }
}
?>
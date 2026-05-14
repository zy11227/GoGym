<?php
// Author: Chin Sze Ching
require_once '../config/Database.php';


class ClubFactory {
    
    public static function createAllActive(): array {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM clubs WHERE is_active = 1");
            $stmt->execute();
            
            // Manufactures and returns an array of 'Club' objects
            return $stmt->fetchAll(PDO::FETCH_CLASS, 'Club');
            
        } catch (Exception $e) {
            // Return an empty array if the database fails
            return [];
        }
    }
}

class Club {
    public $id;
    public $club_name;
    public $location_address;
    public $image_url;
    public $google_maps_url;
    public $is_active;

    public static function getAllActive() {
        return ClubFactory::createAllActive();
    }
}
?>
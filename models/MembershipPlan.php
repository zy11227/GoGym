<?php
//Author : Chin Sze Ching
require_once '../config/Database.php'; 

// 1. The Interface: Rules that every gym plan MUST follow
interface MembershipPlan {
    public function getName(): string;
    public function getDurationMonths(): int;
    public function getPrice(): float;
}

// 2. The Dynamic Plan: One single class that handles ANY plan from the database
class DynamicPlan implements MembershipPlan {
    private $name;
    private $duration;
    private $price;

    public function __construct($name, $duration, $price) {
        $this->name = $name;
        $this->duration = $duration;
        $this->price = $price;
    }

    public function getName(): string { return $this->name; }
    public function getDurationMonths(): int { return $this->duration; }
    public function getPrice(): float { return $this->price; }
}

// 3. THE FACTORY: Talks to the database to get the plans
class MembershipFactory {
    
    // Gets a list of all plans for your membership.php page
    public static function getAllPlans(): array {
        // Connect to your DB (Adjust this line to match how your DB class works)
        $db = Database::getInstance(); 
        
        try {
            // Using aliases (AS) so the array keys match your frontend code perfectly!
            $stmt = $db->query("SELECT id AS id, plan_name AS name, duration_months AS duration, price FROM membership_plans ORDER BY duration_months ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Database Error: " . $e->getMessage());
        }
    }

    // Creates a specific plan object when someone checks out
    public static function createPlan(string $planId): MembershipPlan {
        $db = Database::getInstance();
        
        try {
            $stmt = $db->prepare("SELECT plan_name, duration_months, price FROM membership_plans WHERE id = ?");
            $stmt->execute([$planId]);
            $planData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$planData) {
                throw new Exception("Invalid plan selected.");
            }

            // Return our new smart DynamicPlan
            return new DynamicPlan(
                $planData['plan_name'], 
                $planData['duration_months'], 
                $planData['price']
            );
        } catch (PDOException $e) {
            die("Database Error: " . $e->getMessage());
        }
    }
}
?>
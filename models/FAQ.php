<?php
//Author : Chin Sze Ching
require_once '../config/Database.php';

// 1. The Interface
interface FAQItem {
    public function getQuestion(): string;
    public function getAnswer(): string;
}

// 2. The Dynamic FAQ Class
class DynamicFAQ implements FAQItem {
    private $question;
    private $answer;

    public function __construct($question, $answer) {
        $this->question = $question;
        $this->answer = $answer;
    }

    public function getQuestion(): string { return $this->question; }
    public function getAnswer(): string { return $this->answer; }
}

// 3. The Factory
class FAQFactory {
    public static function getAllFAQs(): array {
        $db = Database::getInstance();
        
        try {
            // Fetch all FAQs ordered by how you want them displayed
            $stmt = $db->query("SELECT question, answer FROM faqs ORDER BY display_order ASC");
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $faqs = [];
            // Build an array of DynamicFAQ objects
            foreach ($results as $row) {
                $faqs[] = new DynamicFAQ($row['question'], $row['answer']);
            }
            
            return $faqs;
        } catch (PDOException $e) {
            die("Database Error: " . $e->getMessage());
        }
    }
}
?>
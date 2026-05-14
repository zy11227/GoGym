<?php
//Author : Lim Jun Jie
require_once '../config/Database.php';

class ClassSchedule {
    public $id;
    public $club_id;
    public $class_name;
    public $instructor_name;
    public $day_of_week;
    public $start_time;
    public $end_time;

    public static function getScheduleByClub($club_id) {
        try {
            $db = Database::getInstance();
            
            $stmt = $db->prepare("SELECT * FROM class_schedules WHERE club_id = ? ORDER BY day_of_week, start_time ASC");
            $stmt->execute([$club_id]);
            
            return $stmt->fetchAll(PDO::FETCH_CLASS, 'ClassSchedule');
            
        } catch (Exception $e) {
            return [];
        }
    }
}
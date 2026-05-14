<?php
require_once '../config/Database.php';
//Author : Lim Jun Jie
class AdminClassFacade {
    private static function callApi(string $endpoint, array $data): array {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $domain = $_SERVER['HTTP_HOST'];
        $baseDir = dirname(dirname($_SERVER['SCRIPT_NAME']));
        $apiUrl = $protocol . "://" . $domain . $baseDir . "/api/" . $endpoint;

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
        
        $res = json_decode($response, true);
        if ($res === null) {
            $rawOutput = substr(strip_tags($response), 0, 150);
            return ['status' => 'error', 'title' => 'API Error', 'message' => 'API Error: ' . ($rawOutput ?: $error)];
        }
        return $res;
    }

    public static function addClass($name, $cat, $desc, $cap) { return self::callApi('admin_api.php', ['action'=>'add_class', 'name'=>$name, 'category'=>$cat, 'description'=>$desc, 'capacity'=>$cap]); }
    public static function editClass($id, $name, $cat, $desc, $cap) { return self::callApi('admin_api.php', ['action'=>'edit_class', 'id'=>$id, 'name'=>$name, 'category'=>$cat, 'description'=>$desc, 'capacity'=>$cap]); }
    public static function deleteClass($id) { return self::callApi('admin_api.php', ['action'=>'delete_class', 'id'=>$id]); }

    public static function addInstructor($name, $spec) { return self::callApi('admin_api.php', ['action'=>'add_instructor', 'name'=>$name, 'specialty'=>$spec]); }
    public static function editInstructor($id, $name, $spec) { return self::callApi('admin_api.php', ['action'=>'edit_instructor', 'id'=>$id, 'name'=>$name, 'specialty'=>$spec]); }
    public static function deleteInstructor($id) { return self::callApi('admin_api.php', ['action'=>'delete_instructor', 'id'=>$id]); }

    public static function addSchedule($cId, $iId, $day, $start, $end) { return self::callApi('admin_api.php', ['action'=>'add_schedule', 'class_id'=>$cId, 'instructor_id'=>$iId, 'day'=>$day, 'start_time'=>$start, 'end_time'=>$end]); }
    public static function editSchedule($id, $cId, $iId, $day, $start, $end) { return self::callApi('admin_api.php', ['action'=>'edit_schedule', 'id'=>$id, 'class_id'=>$cId, 'instructor_id'=>$iId, 'day'=>$day, 'start_time'=>$start, 'end_time'=>$end]); }
    public static function deleteSchedule($id) { return self::callApi('admin_api.php', ['action'=>'delete_schedule', 'id'=>$id]); }

    public static function processAddClassDB($name, $cat, $desc, $cap) {
        if ($cap < 1 || $cap > 150) return ['status' => 'error', 'title' => 'Invalid', 'message' => 'Capacity must be 1-150.'];
        try {
            $stmt = Database::getInstance()->prepare("INSERT INTO classes (name, category, description, max_capacity) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $cat, $desc, $cap]);
            return ['status' => 'success', 'title' => 'Created!', 'message' => "$name added successfully."];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]; }
    }
    
    public static function processEditClassDB($id, $name, $cat, $desc, $cap) {
        try {
            $stmt = Database::getInstance()->prepare("UPDATE classes SET name=?, category=?, description=?, max_capacity=? WHERE id=?");
            $stmt->execute([$name, $cat, $desc, $cap, $id]);
            return ['status' => 'success', 'title' => 'Updated!', 'message' => "Class updated."];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]; }
    }
    
    public static function processDeleteClassDB($id) {
        try { Database::getInstance()->prepare("DELETE FROM classes WHERE id=?")->execute([$id]); return ['status' => 'success', 'title' => 'Deleted', 'message' => 'Class removed.']; } catch (PDOException $e) { return ['status' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]; }
    }

    public static function processAddInstructorDB($name, $spec) {
        try { Database::getInstance()->prepare("INSERT INTO instructors (name, specialty) VALUES (?, ?)")->execute([$name, $spec]); return ['status'=>'success', 'title'=>'Created!', 'message'=>"Instructor added."]; } catch (PDOException $e) { return ['status'=>'error', 'title'=>'Error', 'message'=>$e->getMessage()]; }
    }
    
    public static function processEditInstructorDB($id, $name, $spec) {
        try { Database::getInstance()->prepare("UPDATE instructors SET name=?, specialty=? WHERE id=?")->execute([$name, $spec, $id]); return ['status'=>'success', 'title'=>'Updated!', 'message'=>"Instructor updated."]; } catch (PDOException $e) { return ['status'=>'error', 'title'=>'Error', 'message'=>$e->getMessage()]; }
    }
    
    public static function processDeleteInstructorDB($id) {
        try { Database::getInstance()->prepare("DELETE FROM instructors WHERE id=?")->execute([$id]); return ['status'=>'success', 'title'=>'Deleted', 'message'=>'Instructor removed.']; } catch (PDOException $e) { return ['status'=>'error', 'title'=>'Error', 'message'=>$e->getMessage()]; }
    }

    private static function checkConflict($db, $instructorId, $day, $start, $end, $excludeId = 0) {
        $stmt = $db->prepare("
            SELECT id FROM class_schedules 
            WHERE instructor_id = ? AND day_of_week = ? AND id != ?
            AND (? < end_time AND ? > start_time)
        ");
        $stmt->execute([$instructorId, $day, $excludeId, $start, $end]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public static function processAddScheduleDB($cId, $iId, $day, $start, $end) {
        if (strtotime($start) >= strtotime($end)) return ['status' => 'error', 'title' => 'Invalid', 'message' => 'Start time must be before end time.'];
        $db = Database::getInstance();
        if (self::checkConflict($db, $iId, $day, $start, $end)) return ['status' => 'error', 'title' => 'Conflict', 'message' => 'This instructor is already scheduled during this time slot!'];
        try { $db->prepare("INSERT INTO class_schedules (class_id, club_id, instructor_id, day_of_week, start_time, end_time) VALUES (?, 1, ?, ?, ?, ?)")->execute([$cId, $iId, $day, $start, $end]); return ['status'=>'success', 'title'=>'Scheduled!', 'message'=>"Session published."]; } catch (PDOException $e) { return ['status'=>'error', 'title'=>'Error', 'message'=>$e->getMessage()]; }
    }
    
    public static function processEditScheduleDB($id, $cId, $iId, $day, $start, $end) {
        if (strtotime($start) >= strtotime($end)) return ['status' => 'error', 'title' => 'Invalid', 'message' => 'Start time must be before end time.'];
        $db = Database::getInstance();
        if (self::checkConflict($db, $iId, $day, $start, $end, $id)) return ['status' => 'error', 'title' => 'Conflict', 'message' => 'This instructor is already scheduled during this time slot!'];
        try { $db->prepare("UPDATE class_schedules SET class_id=?, instructor_id=?, day_of_week=?, start_time=?, end_time=? WHERE id=?")->execute([$cId, $iId, $day, $start, $end, $id]); return ['status'=>'success', 'title'=>'Updated!', 'message'=>"Session saved."]; } catch (PDOException $e) { return ['status'=>'error', 'title'=>'Error', 'message'=>$e->getMessage()]; }
    }
    
    public static function processDeleteScheduleDB($id) {
        try { Database::getInstance()->prepare("DELETE FROM class_schedules WHERE id=?")->execute([$id]); return ['status'=>'success', 'title'=>'Deleted', 'message'=>'Schedule removed.']; } catch (PDOException $e) { return ['status'=>'error', 'title'=>'Error', 'message'=>$e->getMessage()]; }
    }
}
?>



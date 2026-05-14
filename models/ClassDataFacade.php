<?php
require_once '../config/Database.php';
//Author : Lim Jun Jie
class ClassDataFacade {
    private static function callApi(array $postData): array {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/get_classes.php";
        $postData['timeStamp'] = date('Y-m-d H:i:s');
        $postData['requestID'] = uniqid('REQ_');
        
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
        curl_setopt($ch, CURLOPT_POST, true); 
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData)); 
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json')); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $result = json_decode($response, true);
        return $result['data'] ?? [];
    }

    public static function getWeeklySchedulesAPI(int $club_id, int $member_id): array {
        return self::callApi(['action' => 'getWeeklySchedules', 'club_id' => $club_id, 'member_id' => $member_id]);
    }
    public static function getMemberBookingsAPI(int $member_id): array {
        return self::callApi(['action' => 'getMemberBookings', 'member_id' => $member_id]);
    }
    public static function getMemberWaitlistsAPI(int $member_id): array {
        return self::callApi(['action' => 'getMemberWaitlists', 'member_id' => $member_id]);
    }
    public static function getAllClassesAPI(): array {
        return self::callApi(['action' => 'getAllClasses']);
    }
    public static function getAllSchedulesAPI(): array {
        return self::callApi(['action' => 'getAllSchedules']);
    }
    public static function getAllInstructorsAPI(): array {
        return self::callApi(['action' => 'getAllInstructors']);
    }

    public static function getWeeklySchedulesDB(int $club_id, int $member_id): array {
        $db = Database::getInstance();
        $schedulesByDate = [];
        for ($i = 0; $i < 7; $i++) {
            $timestamp = strtotime("+$i days");
            $date = date('Y-m-d', $timestamp);
            $dayOfWeek = strtoupper(date('D', $timestamp));

            try {
                $stmt = $db->prepare("
                    SELECT cs.id as schedule_id, i.name as instructor_name, cs.day_of_week, 
                           cs.start_time, cs.end_time,
                           c.name as class_name, c.category, c.max_capacity,
                           (SELECT COUNT(*) FROM class_bookings cb WHERE cb.schedule_id = cs.id AND cb.class_date = ?) as current_bookings,
                           (SELECT COUNT(*) FROM class_bookings cb2 WHERE cb2.schedule_id = cs.id AND cb2.member_id = ? AND cb2.class_date = ?) as user_booked,
                           (SELECT COUNT(*) FROM class_waitlist cw WHERE cw.schedule_id = cs.id AND cw.member_id = ? AND cw.class_date = ?) as user_waitlisted
                    FROM class_schedules cs
                    JOIN classes c ON cs.class_id = c.id JOIN instructors i ON cs.instructor_id = i.id
                    WHERE cs.club_id = ? AND cs.day_of_week = ? ORDER BY cs.start_time
                ");
                $stmt->execute([$date, $member_id, $date, $member_id, $date, $club_id, $dayOfWeek]);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $daySchedules = [];
                foreach ($results as $row) {
                    $row['class_date'] = $date;
                    $row['is_past'] = (strtotime($date . ' ' . $row['start_time']) < time());
                    $row['is_full'] = ($row['current_bookings'] >= $row['max_capacity']);
                    $row['has_booked'] = ($row['user_booked'] > 0);
                    $row['is_waitlisted'] = ($row['user_waitlisted'] > 0);
                    $row['duration'] = round(abs(strtotime($row['end_time']) - strtotime($row['start_time'])) / 60);
                    $row['display_time'] = date('h:i A', strtotime($row['start_time']));
                    $daySchedules[] = $row;
                }
                $schedulesByDate[$date] = ['day_abbr' => $dayOfWeek, 'display_date' => date('d M', $timestamp), 'is_today' => ($i === 0), 'classes' => $daySchedules];
            } catch (PDOException $e) { return []; }
        }
        return $schedulesByDate;
    }

    public static function getMemberBookingsDB(int $member_id): array {
        $stmt = Database::getInstance()->prepare("SELECT cb.class_date, cs.id as schedule_id, cs.start_time, cs.end_time, cs.day_of_week, c.name as class_name, i.name as instructor_name, c.category FROM class_bookings cb JOIN class_schedules cs ON cb.schedule_id = cs.id JOIN classes c ON cs.class_id = c.id JOIN instructors i ON cs.instructor_id = i.id WHERE cb.member_id = ? AND CONCAT(cb.class_date, ' ', cs.start_time) >= NOW() ORDER BY cb.class_date ASC, cs.start_time ASC");
        $stmt->execute([$member_id]); return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public static function getMemberWaitlistsDB(int $member_id): array {
        $stmt = Database::getInstance()->prepare("SELECT cw.class_date, cs.id as schedule_id, cs.start_time, cs.end_time, cs.day_of_week, c.name as class_name, i.name as instructor_name, c.category FROM class_waitlist cw JOIN class_schedules cs ON cw.schedule_id = cs.id JOIN classes c ON cs.class_id = c.id JOIN instructors i ON cs.instructor_id = i.id WHERE cw.member_id = ? AND CONCAT(cw.class_date, ' ', cs.start_time) >= NOW() ORDER BY cw.class_date ASC, cs.start_time ASC");
        $stmt->execute([$member_id]); return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getAllClassesDB(): array { return Database::getInstance()->query("SELECT * FROM classes ORDER BY category, name")->fetchAll(PDO::FETCH_ASSOC); }
    public static function getAllSchedulesDB(): array { return Database::getInstance()->query("SELECT cs.*, c.name as class_name, c.category, i.name as instructor_name FROM class_schedules cs JOIN classes c ON cs.class_id = c.id JOIN instructors i ON cs.instructor_id = i.id ORDER BY FIELD(cs.day_of_week, 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN'), cs.start_time")->fetchAll(PDO::FETCH_ASSOC); }
    public static function getAllInstructorsDB(): array { return Database::getInstance()->query("SELECT * FROM instructors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); }
}
?>
<?php
// Author : Chin Wai Kin
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once __DIR__ . '/../config/Database.php'; 

class TrainerService {
    public static function getAllTrainers(): array {
        $db = Database::getInstance();
        try {
            $stmt = $db->query("SELECT id, name, specialty FROM instructors ORDER BY name ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { 
            error_log("Database Error (getAllTrainers): " . $e->getMessage());
            return []; 
        }
    }

    public static function getMemberSessions(int $memberId): array {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT pts.id, pts.session_date, pts.start_time, pts.end_time, 
                       pts.session_status, pts.payment_status, pts.created_at,
                       i.name as instructor_name, i.specialty
                FROM personal_training_sessions pts
                JOIN instructors i ON pts.instructor_id = i.id
                WHERE pts.member_id = ?
                ORDER BY pts.session_date ASC, pts.start_time ASC
            ");
            $stmt->execute([$memberId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { 
            error_log("Database Error (getMemberSessions): " . $e->getMessage());
            return []; 
        }
    }

    private static function callApi(string $endpoint, array $data): array {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/" . $endpoint;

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
            $rawOutput = substr(strip_tags((string)$response), 0, 150);
            return ['status' => 'error', 'title' => 'API Error', 'message' => 'API Error: ' . ($rawOutput ?: $error)];
        }
        return $res;
    }

    public static function bookSession(int $memberId, int $instructorId, string $date, string $start, string $end): array { 
        return self::callApi('trainer_api.php', [
            'action' => 'book', 
            'member_id' => $memberId, 
            'instructor_id' => $instructorId, 
            'session_date' => $date,
            'start_time' => $start,
            'end_time' => $end
        ]); 
    }

    public static function getAvailableSlots(int $instructorId, string $date): array {
        $db = Database::getInstance();
        $safeDate = str_replace('/', '-', $date); 
        $timestamp = strtotime($safeDate);
        if (!$timestamp) return []; 
        
        $standardDate = date('Y-m-d', $timestamp);
        $fullDayName = date('l', $timestamp); 
        $shortDayName = strtoupper(substr($fullDayName, 0, 3)); 
        
        try {
            $stmt = $db->prepare("SELECT start_time, end_time FROM trainer_availability WHERE instructor_id = ? AND day_of_week = ?");
            $stmt->execute([$instructorId, $fullDayName]);
            $availability = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$availability) return []; 

            //  Get PT Session Clashes
            $stmtPT = $db->prepare("
                SELECT start_time 
                FROM personal_training_sessions 
                WHERE instructor_id = ? 
                AND session_date = ? 
                AND (
                    session_status = 'Scheduled' 
                    OR session_status = 'Pending Cancellation'
                    OR (session_status = 'Pending Payment' AND created_at >= NOW() - INTERVAL 15 MINUTE)
                )
            ");
            $stmtPT->execute([$instructorId, $standardDate]);
            $bookedPTTimes = $stmtPT->fetchAll(PDO::FETCH_COLUMN);

            // Get Group Class Clashes
            $groupClasses = [];
            $facadePath = __DIR__ . '/ClassDataFacade.php';
            
            if (file_exists($facadePath)) {
                require_once $facadePath;
                if (class_exists('ClassDataFacade') && method_exists('ClassDataFacade', 'getInstructorClassesAPI')) {
                    try {
                        $groupClasses = ClassDataFacade::getInstructorClassesAPI($instructorId, $shortDayName);
                    } catch (Throwable $e) { }
                }
            }

            if (empty($groupClasses)) {
                try {
                    $stmtGroup = $db->prepare("SELECT start_time, end_time FROM class_schedules WHERE instructor_id = ? AND day_of_week = ?");
                    $stmtGroup->execute([$instructorId, $shortDayName]);
                    $groupClasses = $stmtGroup->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) { }
            }

            $availableSlots = [];
            $currentSlotStart = strtotime($standardDate . ' ' . $availability['start_time']);
            $endWorkDay = strtotime($standardDate . ' ' . $availability['end_time']);
            $now = time();

            while ($currentSlotStart < $endWorkDay) {
                $slotEnd = strtotime('+1 hour', $currentSlotStart);
                $timeString = date('H:i:s', $currentSlotStart);
                $isConflict = false;

                if (in_array($timeString, $bookedPTTimes)) { $isConflict = true; }

                if (!$isConflict && is_array($groupClasses)) {
                    foreach ($groupClasses as $gc) {
                        if(isset($gc['start_time']) && isset($gc['end_time'])) {
                            $gcStart = strtotime($standardDate . ' ' . $gc['start_time']);
                            $gcEnd = strtotime($standardDate . ' ' . $gc['end_time']);
                            if ($currentSlotStart < $gcEnd && $slotEnd > $gcStart) {
                                $isConflict = true; break;
                            }
                        }
                    }
                }
                
                if ($currentSlotStart > $now) {
                    if ($isConflict) {
                        $availableSlots[] = ['value' => '', 'label' => date('h:i A', $currentSlotStart) . ' - (Clashed / In Class)'];
                    } else {
                        $availableSlots[] = ['value' => date('H:i', $currentSlotStart), 'label' => date('h:i A', $currentSlotStart)];
                    }
                }
                $currentSlotStart = strtotime('+1 hour', $currentSlotStart);
            }
            return $availableSlots;

        } catch (PDOException $e) { 
            error_log("Database Error in TrainerService (getAvailableSlots): " . $e->getMessage()); // Secretly log real error
            return [['value' => '', 'label' => 'System error. Please try again later.']]; // Safe generic message
        }
    }

    public static function processBookingDB(int $memberId, int $instructorId, string $date, string $start, string $end): array {
        $db = Database::getInstance();
        try {
            if (strtotime("$date $start") < time()) return ['status' => 'error', 'title' => 'Invalid Time', 'message' => 'Cannot book in the past.'];
            if (strtotime($start) >= strtotime($end)) return ['status' => 'error', 'title' => 'Invalid Duration', 'message' => 'Start must be before end.'];

            $stmt = $db->prepare("SELECT status FROM memberships WHERE member_id = ? LIMIT 1"); 
            $stmt->execute([$memberId]); 
            $membership = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$membership || $membership['status'] !== 'Active') return ['status' => 'error', 'title' => 'Access Denied', 'message'=> 'ACTIVE membership required.'];

            $stmt = $db->prepare("SELECT id FROM personal_training_sessions WHERE instructor_id = ? AND session_date = ? AND session_status != 'Cancelled' AND (? < end_time AND ? > start_time)");
            $stmt->execute([$instructorId, $date, $start, $end]);
            if ($stmt->fetch()) return ['status' => 'warning', 'title' => 'Unavailable', 'message' => 'Trainer already booked by another member.'];

            $stmt = $db->prepare("INSERT INTO personal_training_sessions (instructor_id, member_id, session_date, start_time, end_time, session_status, payment_status) VALUES (?, ?, ?, ?, ?, 'Scheduled', 'Pending')");
            if ($stmt->execute([$instructorId, $memberId, $date, $start, $end])) return ['status' => 'success', 'title' => 'Session Confirmed!', 'message'=> '1-on-1 session secured.'];
            
            return ['status' => 'error', 'title' => 'Error', 'message'=> 'Failed to secure session.'];

        } catch (PDOException $e) { 
            error_log("Database Error in TrainerService (processBookingDB): " . $e->getMessage()); // Secretly log real error
            return ['status' => 'error', 'title' => 'System Error', 'message' => 'An unexpected error occurred. Please contact support.']; // Safe generic message
        }
    }
}
?>
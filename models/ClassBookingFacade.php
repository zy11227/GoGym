<?php
require_once '../config/Database.php';
//Author : Lim Jun Jie
class ClassBookingFacade {
    private static function callApi(string $endpoint, array $data): array {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/" . $endpoint;

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data)); curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json')); curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $res = json_decode(curl_exec($ch), true); curl_close($ch);
        return $res ?: ['status' => 'error', 'message' => 'API Error.'];
    }

    public static function bookClass(int $memberId, int $scheduleId, string $classDate): array { return self::callApi('booking_api.php', ['action'=>'book', 'member_id'=>$memberId, 'schedule_id'=>$scheduleId, 'class_date'=>$classDate]); }
    public static function cancelClass(int $memberId, int $scheduleId, string $classDate): array { return self::callApi('booking_api.php', ['action'=>'cancel', 'member_id'=>$memberId, 'schedule_id'=>$scheduleId, 'class_date'=>$classDate]); }
    public static function joinWaitlist(int $memberId, int $scheduleId, string $classDate): array { return self::callApi('booking_api.php', ['action'=>'join_waitlist', 'member_id'=>$memberId, 'schedule_id'=>$scheduleId, 'class_date'=>$classDate]); }
    public static function leaveWaitlist(int $memberId, int $scheduleId, string $classDate): array { return self::callApi('booking_api.php', ['action'=>'leave_waitlist', 'member_id'=>$memberId, 'schedule_id'=>$scheduleId, 'class_date'=>$classDate]); }

    public static function processBookingDB(int $memberId, int $scheduleId, string $classDate): array {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT start_time FROM class_schedules WHERE id = ?"); $stmt->execute([$scheduleId]); $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$schedule) return ['status' => 'error', 'title' => 'Error', 'message' => 'Class not found.'];
            if (strtotime($classDate . ' ' . $schedule['start_time']) < time()) return ['status' => 'error', 'title' => 'Too Late!', 'message' => 'Class has already started.'];

            $stmt = $db->prepare("SELECT status FROM memberships WHERE member_id = ? LIMIT 1"); $stmt->execute([$memberId]); $membership = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$membership || $membership['status'] !== 'Active') return ['status' => 'error', 'title' => 'Access Denied', 'message'=> 'ACTIVE membership required.'];

            $stmt = $db->prepare("SELECT id FROM class_bookings WHERE schedule_id = ? AND member_id = ? AND class_date = ?"); $stmt->execute([$scheduleId, $memberId, $classDate]);
            if ($stmt->fetch()) return ['status' => 'warning', 'title' => 'Already Booked', 'message'=> 'Spot already secured!'];

            $stmt = $db->prepare("SELECT c.max_capacity, c.name as class_name, (SELECT COUNT(*) FROM class_bookings WHERE schedule_id = cs.id AND class_date = ?) as booked_count FROM class_schedules cs JOIN classes c ON cs.class_id = c.id WHERE cs.id = ?");
            $stmt->execute([$classDate, $scheduleId]); $capacityData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($capacityData['booked_count'] >= $capacityData['max_capacity']) {
                return ['status' => 'error', 'title' => 'Class Full', 'message' => 'Sorry, this class is full! Please join the waitlist.'];
            }

            $db->prepare("INSERT INTO class_bookings (schedule_id, member_id, class_date) VALUES (?, ?, ?)")->execute([$scheduleId, $memberId, $classDate]);
            return ['status' => 'success', 'title' => 'Spot Secured!', 'message'=> 'Successfully booked ' . $capacityData['class_name'] . '.'];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'System Error', 'message' => $e->getMessage()]; }
    }

    public static function processCancelDB(int $memberId, int $scheduleId, string $classDate): array {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT start_time FROM class_schedules WHERE id = ?"); $stmt->execute([$scheduleId]); $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
            if (strtotime($classDate . ' ' . $schedule['start_time']) < time()) return ['status' => 'error', 'title' => 'Cannot Cancel', 'message' => 'Class has already started.'];

            $stmt = $db->prepare("DELETE FROM class_bookings WHERE schedule_id = ? AND member_id = ? AND class_date = ?");
            $stmt->execute([$scheduleId, $memberId, $classDate]);
            
            if ($stmt->rowCount() > 0) {
                $message = 'Your booking has been cancelled successfully.';
                
                $waitlistStmt = $db->prepare("SELECT id, member_id FROM class_waitlist WHERE schedule_id = ? AND class_date = ? ORDER BY created_at ASC LIMIT 1");
                $waitlistStmt->execute([$scheduleId, $classDate]);
                $nextInLine = $waitlistStmt->fetch(PDO::FETCH_ASSOC);

                if ($nextInLine) {
                    $promoteStmt = $db->prepare("INSERT INTO class_bookings (schedule_id, member_id, class_date) VALUES (?, ?, ?)");
                    $promoteStmt->execute([$scheduleId, $nextInLine['member_id'], $classDate]);
                    $delWaitStmt = $db->prepare("DELETE FROM class_waitlist WHERE id = ?");
                    $delWaitStmt->execute([$nextInLine['id']]);
                    $message .= ' A member from the waitlist has been automatically promoted to fill your spot.';
                }

                return ['status' => 'success', 'title' => 'Cancelled', 'message'=> $message];
            }
            return ['status' => 'error', 'title' => 'Error', 'message'=> 'Booking record not found.'];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'System Error', 'message' => $e->getMessage()]; }
    }

    public static function processWaitlistDB(int $memberId, int $scheduleId, string $classDate): array {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT status FROM memberships WHERE member_id = ? LIMIT 1"); $stmt->execute([$memberId]); $membership = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$membership || $membership['status'] !== 'Active') return ['status' => 'error', 'title' => 'Access Denied', 'message'=> 'ACTIVE membership required.'];

            $stmt = $db->prepare("INSERT INTO class_waitlist (schedule_id, member_id, class_date) VALUES (?, ?, ?)");
            $stmt->execute([$scheduleId, $memberId, $classDate]);
            return ['status' => 'success', 'title' => 'Waitlisted!', 'message'=> 'You have been added to the waitlist. We will auto-book you if a spot opens up!'];
        } catch (PDOException $e) { return ['status' => 'warning', 'title' => 'Already Waitlisted', 'message'=> 'You are already on the waitlist!']; }
    }

    public static function processLeaveWaitlistDB(int $memberId, int $scheduleId, string $classDate): array {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("DELETE FROM class_waitlist WHERE schedule_id = ? AND member_id = ? AND class_date = ?");
            $stmt->execute([$scheduleId, $memberId, $classDate]);
            return ['status' => 'success', 'title' => 'Left Waitlist', 'message'=> 'You have been removed from the waitlist.'];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'System Error', 'message' => $e->getMessage()]; }
    }
}
?>



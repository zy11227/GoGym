<?php
//Author : Lim Jun Jie
require_once '../config/Database.php';

class EventFacade {
    
    public static function getPublishedEventsAPI(): array {
        return self::getPublishedEventsDB();
    }
    
    public static function getAllEventsAPI(): array {
        return self::getAllEventsDB();
    }

    public static function getPublishedEventsDB(): array {
        try {
            $stmt = Database::getInstance()->query("SELECT * FROM events WHERE publish_date <= NOW() AND event_date >= NOW() ORDER BY event_date ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return []; }
    }

    public static function getAllEventsDB(): array {
        try {
            $stmt = Database::getInstance()->query("SELECT * FROM events ORDER BY event_date DESC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return []; }
    }

    public static function addEvent(string $title, string $desc, string $eventDate, string $publishDate): array {
        if (strtotime($publishDate) >= strtotime($eventDate)) {
            return ['status' => 'error', 'title' => 'Logic Error', 'message' => 'Publish Date cannot be later than the actual Event Date!'];
        }
        try {
            $stmt = Database::getInstance()->prepare("INSERT INTO events (title, description, event_date, publish_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $desc, $eventDate, $publishDate]);
            return ['status' => 'success', 'title' => 'Event Added', 'message' => 'The event has been successfully scheduled.'];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]; }
    }

    public static function editEvent(int $id, string $title, string $desc, string $eventDate, string $publishDate): array {
        if (strtotime($publishDate) >= strtotime($eventDate)) {
            return ['status' => 'error', 'title' => 'Logic Error', 'message' => 'Publish Date cannot be later than the actual Event Date!'];
        }
        try {
            $stmt = Database::getInstance()->prepare("UPDATE events SET title=?, description=?, event_date=?, publish_date=? WHERE id=?");
            $stmt->execute([$title, $desc, $eventDate, $publishDate, $id]);
            return ['status' => 'success', 'title' => 'Event Updated', 'message' => 'Event details updated successfully.'];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]; }
    }

    public static function deleteEvent(int $id): array {
        try {
            $stmt = Database::getInstance()->prepare("DELETE FROM events WHERE id=?");
            $stmt->execute([$id]);
            return ['status' => 'success', 'title' => 'Deleted', 'message' => 'Event removed successfully.'];
        } catch (PDOException $e) { return ['status' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]; }
    }
}
?>
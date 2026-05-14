<?php
// Author : Chin Wai Kin

interface TrainerObserver {
    public function update(array $bookingData);
}

class TrainerObserverSubject {
    private $observers = [];

    public function attach(TrainerObserver $observer) {
        $this->observers[] = $observer;
    }

    public function notifyAllObservers(array $bookingData) {
        foreach ($this->observers as $observer) {
            $observer->update($bookingData);
        }
    }
}

class PaymentTrainerObserver implements TrainerObserver {
    public function update(array $data) {
        error_log("OBSERVER: Payment module notified for Member ID: " . $data['member_id']);
    }
}

class EmailTrainerObserver implements TrainerObserver {
    public function update(array $data) {
        error_log("OBSERVER: Email confirmation sent for session on: " . $data['date']);
    }
}
?>
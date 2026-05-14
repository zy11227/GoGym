<?php
//Author : Lee Zheng Yan
require_once __DIR__ . '/PaymentState.php';

class CompletedState implements PaymentState {
    
    public function processPayment($paymentContext, $amount) {
        // State pattern prevents double-billing logic errors.
        return [
            'status' => 'error', 
            'message' => 'Payment has already been completed. Double charging prevented.'
        ];
    }

    public function cancelPayment($paymentContext) {
        return ['status' => 'error', 'message' => 'Cannot cancel a completed payment. Please request a refund instead.'];
    }

    public function refundPayment($paymentContext) {
        return ['status' => 'success', 'message' => 'Payment refunded successfully.'];
    }
}
?>
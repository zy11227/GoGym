<?php
//Author : Lee Zheng Yan
require_once __DIR__ . '/PaymentState.php';
require_once __DIR__ . '/CompletedState.php';

class PendingState implements PaymentState {
    
    public function processPayment($paymentContext, $amount) {
        // Transition the Context to the Completed state!
        $paymentContext->setState(new CompletedState());
        
        return [
            'status' => 'success', 
            'message' => 'Payment processed successfully for RM' . number_format($amount, 2)
        ];
    }

    public function cancelPayment($paymentContext) {
        return ['status' => 'success', 'message' => 'Pending payment has been cancelled.'];
    }

    public function refundPayment($paymentContext) {
        return ['status' => 'error', 'message' => 'Cannot refund a payment that is still pending.'];
    }
}
?>
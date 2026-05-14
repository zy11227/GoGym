<?php
//Author : Lee Zheng Yan

interface PaymentState {
    public function processPayment($paymentContext, $amount);
    public function cancelPayment($paymentContext);
    public function refundPayment($paymentContext);
}
?>
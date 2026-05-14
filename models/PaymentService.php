<?php
//Author : Lee Zheng Yan
require_once __DIR__ . '/PaymentState.php';
require_once __DIR__ . '/PendingState.php';
require_once __DIR__ . '/CompletedState.php';
require_once __DIR__ . '/../config/Database.php';

// ... rest of the PaymentService class code stays exactly the same ...

class PaymentService {
    private $state;
    private $paymentId;
    
    private $encryptionKey = "GoGym_Super_Secret_Key_2026"; 
    private $cipherMethod = "AES-256-CBC";

    public function __construct() {
        // Every new payment starts as Pending
        $this->state = new PendingState();
    }

    public function setState(PaymentState $state) {
        $this->state = $state;
    }

    // SECURE CODING: Cryptographic Storage
    private function encryptToken($data) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->cipherMethod));
        $encrypted = openssl_encrypt($data, $this->cipherMethod, $this->encryptionKey, 0, $iv);
        return base64_encode($encrypted . '::' . $iv); 
    }

    public function processTransaction($memberId, $referenceType, $referenceId, $amount, $paymentMethod) {
        // 1. State Pattern Execution
        $result = $this->state->processPayment($this, $amount);
        
        if ($result['status'] === 'success') {
            $db = Database::getInstance();
            
            // 2. Generate and Encrypt token
            $rawToken = "TXN-" . uniqid() . "-" . time();
            $encryptedToken = $this->encryptToken($rawToken);
            
            // 3. Save to database using ORM
            $stmt = $db->prepare("
                INSERT INTO payments (member_id, reference_type, reference_id, amount, status, payment_method, encrypted_token) 
                VALUES (?, ?, ?, ?, 'Completed', ?, ?)
            ");
            $stmt->execute([$memberId, $referenceType, $referenceId, $amount, $paymentMethod, $encryptedToken]);
            
            $this->paymentId = $db->lastInsertId();
            
            // 4. Generate Invoice Record
            $invoiceNum = "INV-" . date("Ymd") . "-" . str_pad($this->paymentId, 4, "0", STR_PAD_LEFT);
            $invStmt = $db->prepare("INSERT INTO invoices (payment_id, invoice_number) VALUES (?, ?)");
            $invStmt->execute([$this->paymentId, $invoiceNum]);
            
            $result['invoice_number'] = $invoiceNum;
            $result['payment_id'] = $this->paymentId;
        }
        
        return $result;
    }
}
?>
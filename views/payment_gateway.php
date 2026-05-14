<?php
//Author : Lee Zheng Yan
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['member_id']) || !isset($_GET['module'])) {
    header("Location: ../index.php");
    exit;
}

$memberId = (int)$_SESSION['member_id'];
$module = $_GET['module']; // Will be 'Retail' or 'Membership'
$referenceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getInstance();

// ==========================================
// 1. SECURE CODING: Server-Side Price Calculation
// ==========================================
$totalAmount = 0.00;
$itemName = "";

try {
    if ($module === 'Retail') {
        if (empty($_SESSION['cart'])) { throw new Exception("Your cart is empty."); }
        $itemName = "Retail Shop Items";
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $stmt = $db->prepare("SELECT price FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $totalAmount += ($stmt->fetchColumn() * $quantity);
        }
    } elseif ($module === 'Membership') {
        if ($referenceId <= 0) { throw new Exception("Invalid membership plan."); }
        $stmt = $db->prepare("SELECT name, price FROM membership_plans WHERE id = ?");
        $stmt->execute([$referenceId]);
        $plan = $stmt->fetch();
        $itemName = $plan['name'] . " Membership";
        $totalAmount = $plan['price'];
    } else {
        throw new Exception("Invalid module requested.");
    }
} catch (Exception $e) {
    die("Gateway Error: " . $e->getMessage());
}

// ==========================================
// 2. PROCESS PAYMENT ON BUTTON CLICK
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $paymentMethod = $_POST['payment_method'];

    try {
        $db->beginTransaction();
        $apiRefId = $referenceId;

        // If Retail, create the Order first so the API has a reference_id
        if ($module === 'Retail') {
            $orderStmt = $db->prepare("INSERT INTO orders (member_id, total_amount, status) VALUES (?, ?, 'Pending')");
            $orderStmt->execute([$memberId, $totalAmount]);
            $apiRefId = $db->lastInsertId();
        }

        // WEB SERVICE CONSUMER: Call your API
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/payment_api.php";
        
        $payload = [
            'action' => 'process_payment',
            'member_id' => $memberId,
            'reference_type' => $module,
            'reference_id' => $apiRefId,
            'payment_method' => $paymentMethod
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $response = curl_exec($ch);
        curl_close($ch);

        $responseData = json_decode($response, true);

        if ($responseData && isset($responseData['status']) && $responseData['status'] === 'success') {
            
            // Success! Route the database updates back to your teammates
            if ($module === 'Retail') {
                unset($_SESSION['cart']);
            } elseif ($module === 'Membership') {
                $stmt = $db->prepare("SELECT id FROM memberships WHERE member_id = ?");
                $stmt->execute([$memberId]);
                if ($stmt->fetch()) {
                    $db->prepare("UPDATE memberships SET plan_id = ?, status = 'Active', start_date = CURRENT_DATE, end_date = DATE_ADD(CURRENT_DATE, INTERVAL (SELECT duration_months FROM membership_plans WHERE id = ?) MONTH) WHERE member_id = ?")->execute([$referenceId, $referenceId, $memberId]);
                } else {
                    $db->prepare("INSERT INTO memberships (member_id, plan_id, start_date, end_date, status) VALUES (?, ?, CURRENT_DATE, DATE_ADD(CURRENT_DATE, INTERVAL (SELECT duration_months FROM membership_plans WHERE id = ?) MONTH), 'Active')")->execute([$memberId, $referenceId, $referenceId]);
                }
            }
            $db->commit();
            
            // Redirect to E-Invoice
            header("Location: invoice.php?inv=" . $responseData['invoice_number']);
            exit;
        } else {
            throw new Exception($responseData['message'] ?? "API Connection Failed.");
        }
    } catch (Exception $e) {
        $db->rollBack();
        $errorMsg = urlencode($e->getMessage());
        header("Location: payment_gateway.php?module=$module&id=$referenceId&error=$errorMsg");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Payment Gateway | GoGym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { background: #0a0a0a; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; display: flex; align-items: center; }
        .gateway-card { background: rgba(18,18,18,0.88); backdrop-filter: blur(14px); border: 1px solid rgba(184,41,227,0.3); border-radius: 18px; padding: 40px; box-shadow: 0 12px 40px rgba(0,0,0,0.55); width: 100%; max-width: 500px; margin: auto; }
        .payment-box { border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.3); padding: 15px; border-radius: 10px; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px; }
        .payment-box:hover { background: rgba(255,255,255,0.05); }
        .payment-box.active { border-color: #b829e3; background: rgba(184, 41, 227, 0.1); }
        .btn-pay { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; border: none; border-radius: 50px; padding: 15px; width: 100%; font-weight: 900; font-style: italic; font-size: 1.2rem; transition: 0.3s; margin-top: 20px; }
        .btn-pay:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(184, 41, 227, 0.4); }
    </style>
</head>
<body>

<div class="container">
    <div class="gateway-card">
        <div class="text-center mb-4">
            <h3 class="fw-black" style="color: #b829e3; font-style: italic;">SECURE CHECKOUT</h3>
            <p class="text-white-50">Paying for: <strong><?= htmlspecialchars($itemName) ?></strong></p>
            <h1 class="fw-black mt-3">RM <?= number_format($totalAmount, 2) ?></h1>
        </div>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-danger bg-transparent border-danger text-danger rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <form method="POST" id="gatewayForm">
            <label class="d-block">
                <input type="radio" name="payment_method" value="Credit Card" class="d-none" required checked>
                <div class="payment-box active" onclick="selectPayment(this)">
                    <div class="d-flex align-items-center gap-3"><i class="bi bi-credit-card-2-front fs-4 text-info"></i><span class="fw-bold">Credit / Debit Card</span></div>
                    <i class="bi bi-check-circle-fill text-success check-icon"></i>
                </div>
            </label>

            <label class="d-block">
                <input type="radio" name="payment_method" value="Touch n Go eWallet" class="d-none">
                <div class="payment-box" onclick="selectPayment(this)">
                    <div class="d-flex align-items-center gap-3"><i class="bi bi-phone-vibrate fs-4" style="color: #00A5E0;"></i><span class="fw-bold">Touch 'n Go eWallet</span></div>
                    <i class="bi bi-check-circle-fill text-success check-icon d-none"></i>
                </div>
            </label>

            <label class="d-block">
                <input type="radio" name="payment_method" value="FPX Online Banking" class="d-none">
                <div class="payment-box" onclick="selectPayment(this)">
                    <div class="d-flex align-items-center gap-3"><i class="bi bi-bank fs-4 text-warning"></i><span class="fw-bold">FPX Online Banking</span></div>
                    <i class="bi bi-check-circle-fill text-success check-icon d-none"></i>
                </div>
            </label>

            <button type="submit" class="btn-pay" id="payBtn"><i class="bi bi-lock-fill me-2"></i> CONFIRM PAYMENT</button>
            <div class="text-center mt-3"><a href="#" onclick="history.back();" class="text-white-50 text-decoration-none" style="font-size: 0.8rem;"><i class="bi bi-arrow-left me-1"></i> Cancel & Return</a></div>
        </form>
    </div>
</div>

<script>
    function selectPayment(element) {
        document.querySelectorAll('.payment-box').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.check-icon').forEach(el => el.classList.add('d-none'));
        element.classList.add('active');
        element.querySelector('.check-icon').classList.remove('d-none');
    }

    document.getElementById('gatewayForm').addEventListener('submit', function() {
        const btn = document.getElementById('payBtn');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing securely...';
        btn.style.opacity = '0.7';
        btn.style.pointerEvents = 'none';
    });
</script>
</body>
</html>
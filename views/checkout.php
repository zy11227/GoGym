<?php
//Author : Lee Zheng Yan
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['member_id']) || empty($_SESSION['cart'])) {
    header("Location: shop.php");
    exit;
}

$memberId = (int)$_SESSION['member_id'];
$db = Database::getInstance();

// ==========================================
// 1. SECURE SERVER-SIDE PRICE CALCULATION
// ==========================================
$subTotal = 0.00; // Renamed to subTotal for clarity
try {
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $stmt = $db->prepare("SELECT price FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $subTotal += ($stmt->fetchColumn() * $quantity);
    }
} catch (Exception $e) {
    die("Error calculating cart: " . $e->getMessage());
}

if ($subTotal <= 0) {
    $_SESSION['message'] = "Invalid cart total.";
    $_SESSION['msg_type'] = "danger";
    header("Location: cart.php");
    exit;
}

// ZHENG YAN FIX: Calculate Shipping based on Subtotal
$shippingFee = 0.00;
if ($subTotal < 200.00) {
    $shippingFee = 15.00; // Add RM 15 if under 200
}

// Final amount sent to Payment Gateway
$totalAmount = $subTotal + $shippingFee;

// Define $price for the display logic
$price = number_format($totalAmount, 2);
if ($totalAmount <= 0) {
    $_SESSION['message'] = "Invalid cart total.";
    $_SESSION['msg_type'] = "danger";
    header("Location: cart.php");
    exit;
}

// ZHENG YAN: Define $price for the display logic
$price = number_format($totalAmount, 2);

// ==========================================
// 2. ZHENG YAN: 15-MINUTE PAYMENT SECURITY LOCK 
// ==========================================
if (!isset($_SESSION['retail_checkout_start'])) {
    $_SESSION['retail_checkout_start'] = time(); // Start the clock!
}

$timeElapsed = time() - $_SESSION['retail_checkout_start'];
$timeLeft = 900 - $timeElapsed; // 900 seconds = 15 minutes

if ($timeLeft <= 0) {
    unset($_SESSION['retail_checkout_start']); // Reset the clock
    $_SESSION['message'] = "Security Timeout: Your checkout session has expired.";
    $_SESSION['msg_type'] = "danger";
    header("Location: cart.php"); 
    exit;
}

// ==========================================
// 3. HANDLE API SUBMISSION
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $paymentMethod = $_POST['payment_method'];

    try {
        // ========================================================
        // 🌟 终极修复：直接写入所有状态，绕过数据库报错 🌟
        // ========================================================
        
        // 1. 先计算出 3 天后的日期
        $estimated_date = date('Y-m-d', strtotime('+3 days'));

        // 2. 强行把 shipping_status 和 estimated_delivery 在创建订单时直接写进去
        $orderStmt = $db->prepare("INSERT INTO orders (member_id, total_amount, status, shipping_status, estimated_delivery) VALUES (?, ?, 'Pending', 'Processing', ?)");
        $orderStmt->execute([$memberId, $totalAmount, $estimated_date]);
        $orderId = $db->lastInsertId();

        // 3. 把购物车里的商品一个个存入 order_items 表
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $prod_id => $qty) {
                // 获取商品当时的单价
                $stmtPrice = $db->prepare("SELECT price FROM products WHERE id = ?");
                $stmtPrice->execute([$prod_id]);
                $prod_price = $stmtPrice->fetchColumn();

                // 存入订单详情表
                $insertItem = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $insertItem->execute([$orderId, $prod_id, $qty, $prod_price]);
            }
        }
        
        // ========================================================

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/payment_api.php";

        $paymentPayload = [
            'action' => 'process_payment',
            'member_id' => $memberId,
            'reference_type' => 'Retail',
            'reference_id' => $orderId,
            'payment_method' => $paymentMethod,
            'amount' => $totalAmount
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentPayload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        curl_close($ch);

        $responseData = json_decode($response, true);

        if ($responseData && isset($responseData['status']) && $responseData['status'] === 'success') {
            unset($_SESSION['cart']); 
            unset($_SESSION['retail_checkout_start']); 
            header("Location: invoice.php?inv=" . $responseData['invoice_number']);
            exit;
        } else {
            $_SESSION['message'] = "Payment Failed: " . ($responseData['message'] ?? 'Unknown error');
            $_SESSION['msg_type'] = "danger";
            header("Location: cart.php");
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['message'] = "System Error: " . $e->getMessage();
        $_SESSION['msg_type'] = "danger";
        header("Location: cart.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Checkout | GoGym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { background: #0a0a0a; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .payment-card { background: rgba(18,18,18,0.88); border: 1px solid rgba(184,41,227,0.3); border-radius: 18px; padding: 40px; box-shadow: 0 12px 40px rgba(0,0,0,0.55); width: 100%; max-width: 500px; transition: 0.3s; }
        .payment-box { border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.3); padding: 20px; border-radius: 12px; cursor: pointer; transition: 0.3s; margin-bottom: 15px; display: flex; align-items: center; justify-content: space-between;}
        .payment-box:hover { background: rgba(255,255,255,0.05); }
        .btn-pay { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; border: none; border-radius: 50px; padding: 15px; width: 100%; font-weight: 900; font-style: italic; font-size: 1.1rem; transition: 0.3s; margin-top: 10px; }
        .btn-pay:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(184, 41, 227, 0.4); color: white; }
        .form-control-dark { background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.2); color: white; border-radius: 8px; padding: 12px; }
        .form-control-dark:focus { background: rgba(0,0,0,0.7); border-color: #b829e3; color: white; box-shadow: none; }
        .pin-box { width: 45px; height: 55px; font-size: 1.5rem; text-align: center; background: rgba(0,0,0,0.5); border: 1px solid #b829e3; color: white; border-radius: 8px; margin: 0 5px; }
        .pin-box:focus { outline: none; box-shadow: 0 0 10px rgba(184,41,227,0.5); border-color: #fff; }
        .hidden { display: none !important; }
    </style>
</head>
<body>

<div class="container">
    <div class="payment-card mx-auto" id="mainCard">
        
        <div class="text-center mb-4" id="headerText">
            <h3 class="fw-black" style="color: #b829e3; font-style: italic;"><i class="bi bi-shield-lock me-2"></i>SECURE CHECKOUT</h3>
            <h2 class="fw-black mt-2">RM <?= $price ?></h2>
            
            <div class="mt-2 mb-3">
                <span class="badge bg-danger rounded-pill px-3 py-2 shadow-sm" style="font-size: 0.85rem; letter-spacing: 1px;">
                    <i class="bi bi-stopwatch me-1"></i> Cart Expires in <span id="countdownTimer">--:--</span>
                </span>
            </div>
            <p class="text-white-50 small">Select your preferred payment method</p>
        </div>

        <form method="POST" id="checkoutForm" action="">
            <input type="hidden" name="payment_method" id="finalPaymentMethod" value="">

            <div id="selectionScreen">
                <div class="payment-box" onclick="showForm('card')">
                    <div class="d-flex align-items-center gap-3"><i class="bi bi-credit-card-2-front fs-4 text-info"></i><span class="fw-bold">Credit / Debit Card</span></div>
                    <i class="bi bi-chevron-right text-white-50"></i>
                </div>
                <div class="payment-box" onclick="showForm('tng')">
                    <div class="d-flex align-items-center gap-3"><i class="bi bi-phone-vibrate fs-4" style="color: #00A5E0;"></i><span class="fw-bold">Touch 'n Go eWallet</span></div>
                    <i class="bi bi-chevron-right text-white-50"></i>
                </div>
                <div class="payment-box" onclick="showForm('fpx')">
                    <div class="d-flex align-items-center gap-3"><i class="bi bi-bank fs-4 text-warning"></i><span class="fw-bold">FPX Online Banking</span></div>
                    <i class="bi bi-chevron-right text-white-50"></i>
                </div>
                <div class="text-center mt-3"><a href="javascript:history.back()" class="text-white-50 text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Return</a></div>
            </div>

            <div id="cardForm" class="hidden">
                <div id="ccError" class="alert alert-danger d-none py-2 small fw-bold mb-3"></div>
                <div class="mb-3">
                    <label class="form-label text-white-50 small fw-bold">Card Number</label>
                    <input type="text" class="form-control form-control-dark" placeholder="0000000000000000" maxlength="16" id="ccInput" inputmode="numeric">
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="form-label text-white-50 small fw-bold">Expiry (MM/YY)</label>
                        <input type="text" class="form-control form-control-dark" placeholder="MM/YY" maxlength="5" id="expInput">
                    </div>
                    <div class="col-6">
                        <label class="form-label text-white-50 small fw-bold">CVV</label>
                        <input type="password" class="form-control form-control-dark" placeholder="123" maxlength="3" id="cvvInput" inputmode="numeric">
                    </div>
                </div>
                <button type="button" class="btn-pay" onclick="validateAndPay()"><i class="bi bi-lock-fill me-2"></i> PROCEED</button>
                <div class="text-center mt-3"><a href="#" onclick="goBack()" class="text-white-50 text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Use another method</a></div>
            </div>

            <div id="tngForm" class="hidden text-center">
                <i class="bi bi-phone text-info" style="font-size: 3rem;"></i>
                <h5 class="fw-bold mt-2">Touch 'n Go eWallet</h5>
                <p class="text-white-50 small mb-4">Enter your mobile number to link account</p>
                <div class="input-group mb-4">
                    <span class="input-group-text bg-dark border-secondary text-white fw-bold">+60</span>
                    <input type="text" id="tngPhone" class="form-control form-control-dark" placeholder="123456789">
                </div>
                <button type="button" class="btn-pay" style="background: #00A5E0;" onclick="simulateProcessing()"><i class="bi bi-box-arrow-in-right me-2"></i> PROCEED</button>
                <div class="text-center mt-3"><a href="#" onclick="goBack()" class="text-white-50 text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Use another method</a></div>
            </div>

            <div id="fpxForm" class="hidden text-center">
                <i class="bi bi-bank text-warning" style="font-size: 3rem;"></i>
                <h5 class="fw-bold mt-2 mb-4">FPX Secure Transfer</h5>
                <select id="fpxBank" class="form-select form-control-dark text-white mb-4">
                    <option value="" disabled selected>Choose Your Bank...</option>
                    <option value="maybank">Maybank2U</option>
                    <option value="cimb">CIMB Clicks</option>
                    <option value="public">Public Bank</option>
                </select>
                <button type="button" class="btn-pay" style="background: #e67e22;" onclick="simulateProcessing()"><i class="bi bi-shield-check me-2"></i> PROCEED</button>
                <div class="text-center mt-3"><a href="#" onclick="goBack()" class="text-white-50 text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Use another method</a></div>
            </div>

            <div id="tngAuthScreen" class="hidden text-center py-4">
                <div style="background: #00A5E0; display: inline-block; padding: 10px 20px; border-radius: 10px; margin-bottom: 20px;"><span class="fw-bold fs-5 text-white">TnG eWallet Sandbox</span></div>
                <h5 class="fw-bold">Enter your 6-digit PIN</h5>
                <div id="tngError" class="text-danger small fw-bold mb-2 d-none">Invalid Code format!</div>
                <div class="d-flex justify-content-center mb-4 mt-3">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                </div>
                <button type="button" class="btn-pay submit-final" style="background: #00A5E0;" onclick="finalSubmit()">AUTHORIZE PAYMENT</button>
            </div>

            <div id="fpxAuthScreen" class="hidden text-center py-4">
                <div style="background: #e67e22; display: inline-block; padding: 10px 20px; border-radius: 10px; margin-bottom: 20px;"><span class="fw-bold fs-5 text-white">FPX Sandbox</span></div>
                <h5 class="fw-bold">Enter TAC Code</h5>
                <p class="text-white-50 small mb-2">A TAC code was sent to your phone ending in ****89.</p>
                <div id="fpxError" class="text-danger small fw-bold mb-2 d-none">Invalid TAC format!</div>
                <div class="d-flex justify-content-center mb-4 mt-2">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                </div>
                <button type="button" class="btn-pay submit-final" style="background: #e67e22;" onclick="finalSubmit()">CONFIRM TRANSFER</button>
            </div>

            <div id="loadingScreen" class="hidden text-center py-5">
                <div class="spinner-border text-info mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
                <h5 class="fw-bold">Processing securely...</h5>
            </div>
        </form>
    </div>
</div>

<script>
    // ==========================================
    // FORM NAVIGATION
    // ==========================================
    function showForm(type) {
        document.getElementById('selectionScreen').classList.add('hidden');
        if (type === 'card') { document.getElementById('cardForm').classList.remove('hidden'); document.getElementById('finalPaymentMethod').value = 'Credit Card'; }
        else if (type === 'tng') { document.getElementById('tngForm').classList.remove('hidden'); document.getElementById('finalPaymentMethod').value = 'Touch n Go eWallet'; }
        else if (type === 'fpx') { document.getElementById('fpxForm').classList.remove('hidden'); document.getElementById('finalPaymentMethod').value = 'FPX Online Banking'; }
    }

    function goBack() {
        document.getElementById('cardForm').classList.add('hidden');
        document.getElementById('tngForm').classList.add('hidden');
        document.getElementById('fpxForm').classList.add('hidden');
        document.getElementById('selectionScreen').classList.remove('hidden');
    }

    // ==========================================
    // 1. CREDIT CARD VALIDATION (Letters & Expiry Date)
    // ==========================================
    function validateAndPay() {
        const errorBox = document.getElementById('ccError');
        errorBox.classList.add('d-none'); 
        
        const cc = document.getElementById('ccInput').value.trim();
        const exp = document.getElementById('expInput').value.trim();
        const cvv = document.getElementById('cvvInput').value.trim();

        // 1. Validate Credit Card (Must be exactly 16 numbers, no letters)
        if (!/^\d{16}$/.test(cc)) { 
            errorBox.innerText = "Validation Error: Card Number must be exactly 16 digits (no letters or spaces)."; 
            errorBox.classList.remove('d-none'); return; 
        }

        // 2. Validate CVV (Must be exactly 3 numbers, no letters)
        if (!/^\d{3}$/.test(cvv)) { 
            errorBox.innerText = "Validation Error: CVV must be exactly 3 digits (no letters)."; 
            errorBox.classList.remove('d-none'); return; 
        }

        // 3. Validate Expiry Format (MM/YY)
        if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(exp)) { 
            errorBox.innerText = "Validation Error: Expiry must be in MM/YY format (e.g., 12/26)."; 
            errorBox.classList.remove('d-none'); return; 
        }

        // 4. Validate Expiry Date (Cannot be expired)
        const parts = exp.split('/');
        const expMonth = parseInt(parts[0], 10);
        const expYear = parseInt(parts[1], 10);
        
        const currentDate = new Date();
        const currentMonth = currentDate.getMonth() + 1; // 1-12
        const currentYear = parseInt(currentDate.getFullYear().toString().slice(-2), 10); // Gets '26' from 2026

        if (expYear < currentYear || (expYear === currentYear && expMonth < currentMonth)) {
            errorBox.innerText = "Security Error: This credit card has expired."; 
            errorBox.classList.remove('d-none'); return; 
        }

        simulateProcessing();
    }

    // ==========================================
    // 2. GATEWAY VALIDATION (TnG Phone & Bank)
    // ==========================================
    function simulateProcessing() {
        const method = document.getElementById('finalPaymentMethod').value;
        
        if (method === 'Touch n Go eWallet') {
            const phoneInput = document.getElementById('tngPhone').value.trim();
            // Allow only + and numbers, no alphabets
            if (!/^\+?\d+$/.test(phoneInput)) { 
                alert("Validation Error: Phone number can only contain numbers and a '+' sign. Letters are not allowed."); 
                return; 
            }
        }
        
        if (method === 'FPX Online Banking') {
            const bankDropdown = document.getElementById('fpxBank');
            if (bankDropdown.value === "") { alert("Payment Error: Please choose your bank."); return; }
        }

        document.getElementById('cardForm').classList.add('hidden');
        document.getElementById('tngForm').classList.add('hidden');
        document.getElementById('fpxForm').classList.add('hidden');
        document.getElementById('headerText').classList.add('hidden');

        if (method === 'Touch n Go eWallet') { document.getElementById('tngAuthScreen').classList.remove('hidden'); }
        else if (method === 'FPX Online Banking') { document.getElementById('fpxAuthScreen').classList.remove('hidden'); }
        else { finalSubmit(); }
    }

    // ==========================================
    // 3. SANDBOX VALIDATION (PIN & TAC Alphabets)
    // ==========================================
    function finalSubmit() {
        const method = document.getElementById('finalPaymentMethod').value;
        let isComplete = true;
        let hasLetters = false;
        
        if (method === 'Touch n Go eWallet') {
            document.querySelectorAll('#tngAuthScreen .pin-box').forEach(pin => { 
                if (pin.value === '') isComplete = false;
                if (!/^\d$/.test(pin.value)) hasLetters = true; // Checks if it's NOT a number
            });
            
            if (!isComplete || hasLetters) {
                document.getElementById('tngError').innerText = "Validation Error: PIN must be exactly 6 numeric digits (no letters).";
                document.getElementById('tngError').classList.remove('d-none');
                return;
            }
        } else if (method === 'FPX Online Banking') {
            document.querySelectorAll('#fpxAuthScreen .pin-box').forEach(pin => { 
                if (pin.value === '') isComplete = false;
                if (!/^\d$/.test(pin.value)) hasLetters = true; // Checks if it's NOT a number
            });

            if (!isComplete || hasLetters) {
                document.getElementById('fpxError').innerText = "Validation Error: TAC must be exactly 6 numeric digits (no letters).";
                document.getElementById('fpxError').classList.remove('d-none');
                return;
            }
        }

        document.getElementById('tngAuthScreen').classList.add('hidden');
        document.getElementById('fpxAuthScreen').classList.add('hidden');
        document.getElementById('loadingScreen').classList.remove('hidden');
        setTimeout(() => { document.getElementById('checkoutForm').submit(); }, 1500);
    }

    // Allow typing anything (so lecturer can test alphabets), but auto-advance to next box
    document.querySelectorAll('.pin-box').forEach((input, index, inputs) => {
        input.addEventListener('input', function() { 
            if(this.value.length === 1 && index < inputs.length - 1) inputs[index + 1].focus(); 
        });
        input.addEventListener('keydown', function(e) { 
            if(e.key === 'Backspace' && this.value === '' && index > 0) inputs[index - 1].focus(); 
        });
    });

    // ==========================================
    // 4. COUNTDOWN ENGINE
    // ==========================================
    let timeLeft = <?= $timeLeft ?>;
    const timerDisplay = document.getElementById('countdownTimer');

    const countdownInterval = setInterval(() => {
        timeLeft--;
        let minutes = Math.floor(timeLeft / 60);
        let seconds = timeLeft % 60;
        if (seconds < 10) { seconds = "0" + seconds; }
        timerDisplay.innerText = minutes + ":" + seconds;

        if (timeLeft <= 0) {
            clearInterval(countdownInterval);
            timerDisplay.innerText = "0:00";
            alert("Security Timeout: Your 15-minute checkout window has expired.");
            window.location.reload(); 
        }
    }, 1000);
</script>
</body>
</html>
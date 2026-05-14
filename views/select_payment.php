<?php
//Author : Lee Zheng Yan
session_start();
require_once '../config/Database.php'; 

// Security: Make sure user is logged in and a plan is selected
if (!isset($_SESSION['member_id']) || !isset($_GET['plan_id'])) {
    header("Location: ../index.php");
    exit;
}

// ... existing code above ...
$planId = (int)$_GET['plan_id'];

// CATCH SZE CHING'S DATA FROM THE URL
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$expiry_date = $_GET['expiry_date'] ?? date('Y-m-d');
$is_queued = $_GET['is_queued'] ?? '0';

// ==========================================
// 1. FETCH THE PRICE
// ==========================================
// ... rest of your PHP code ...

// ==========================================
// 1. FETCH THE PRICE
// ==========================================
$db = Database::getInstance();
$stmt = $db->prepare("SELECT price FROM membership_plans WHERE id = ?");
$stmt->execute([$planId]);

// Safely grab the price and format it
$fetchedPrice = $stmt->fetchColumn();
$price = $fetchedPrice ? number_format((float)$fetchedPrice, 2) : "0.00";


// ==========================================
// 2. ZHENG YAN'S 15-MINUTE SECURITY LOCK
// ==========================================
if (!isset($_SESSION['checkout_start_time'])) {
    $_SESSION['checkout_start_time'] = time(); // Start the clock!
}

$timeElapsed = time() - $_SESSION['checkout_start_time'];
$timeLeft = 900 - $timeElapsed; // 900 seconds = 15 minutes

if ($timeLeft <= 0) {
    unset($_SESSION['checkout_start_time']); // Reset the clock
    header("Location: ../index.php"); // Kick them out to homepage
    exit;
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
        body { background: #0a0a0a; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .payment-card { background: rgba(18,18,18,0.88); border: 1px solid rgba(184,41,227,0.3); border-radius: 18px; padding: 40px; box-shadow: 0 12px 40px rgba(0,0,0,0.55); width: 100%; max-width: 500px; transition: 0.3s; }
        .payment-box { border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.3); padding: 20px; border-radius: 12px; cursor: pointer; transition: 0.3s; margin-bottom: 15px; display: flex; align-items: center; justify-content: space-between;}
        .payment-box:hover { background: rgba(255,255,255,0.05); }
        .btn-pay { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; border: none; border-radius: 50px; padding: 15px; width: 100%; font-weight: 900; font-style: italic; font-size: 1.1rem; transition: 0.3s; margin-top: 10px; }
        .btn-pay:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(184, 41, 227, 0.4); color: white; }
        
        /* Realistic Form Styling */
        .form-control-dark { background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.2); color: white; border-radius: 8px; padding: 12px; }
        .form-control-dark:focus { background: rgba(0,0,0,0.7); border-color: #b829e3; color: white; box-shadow: none; }
        .form-label { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: rgba(255,255,255,0.6); margin-bottom: 5px; }
        
        /* Pin Input Boxes */
        .pin-box { width: 45px; height: 55px; font-size: 1.5rem; text-align: center; background: rgba(0,0,0,0.5); border: 1px solid #b829e3; color: white; border-radius: 8px; margin: 0 5px; }
        .pin-box:focus { outline: none; box-shadow: 0 0 10px rgba(184,41,227,0.5); border-color: #fff; }

        .hidden { display: none !important; }
    </style>
</head>
<body>

<div class="container">
    <div class="payment-card mx-auto" id="mainCard">
        
        <div class="text-center mb-4" id="headerText">
            <h3 class="fw-black" style="color: #b829e3; font-style: italic;"><i class="bi bi-wallet2 me-2"></i>CHECKOUT</h3>
            <h2 class="fw-black mt-2">RM <?= $price ?></h2>
            <div class="mt-2 mb-3">
                <span class="badge bg-danger rounded-pill px-3 py-2 shadow-sm" style="font-size: 0.85rem; letter-spacing: 1px;">
                    <i class="bi bi-stopwatch me-1"></i> Expires in <span id="countdownTimer">--:--</span>
                </span>
            </div>
            <p class="text-white-50 small">Select your preferred payment method</p>
        </div>

        <form action="../controllers/CheckoutController.php" method="POST" id="checkoutForm">
            <input type="hidden" name="plan_id" value="<?= htmlspecialchars($_GET['plan_id'] ?? '') ?>">
            <input type="hidden" name="start_date" value="<?= htmlspecialchars($_GET['start_date'] ?? '') ?>">
            <input type="hidden" name="expiry_date" value="<?= htmlspecialchars($_GET['expiry_date'] ?? '') ?>">
            <input type="hidden" name="is_queued" value="<?= htmlspecialchars($_GET['is_queued'] ?? '0') ?>">
            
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
                    <label class="form-label">Card Number</label>
                    <input type="text" class="form-control form-control-dark" placeholder="0000000000000000" maxlength="16" id="ccInput">
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="form-label">Expiry Date</label>
                        <input type="text" class="form-control form-control-dark" placeholder="MM/YY" maxlength="5" id="expInput">
                    </div>
                    <div class="col-6">
                        <label class="form-label">CVV</label>
                        <input type="password" class="form-control form-control-dark" placeholder="123" maxlength="3" id="cvvInput">
                    </div>
                </div>
                <button type="button" class="btn-pay" onclick="validateAndPay()"><i class="bi bi-lock-fill me-2"></i> PAY</button>
                <div class="text-center mt-3"><a href="#" onclick="goBack()" class="text-white-50 text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Use another method</a></div>
            </div>

            <div id="tngForm" class="hidden text-center">
                <i class="bi bi-phone text-info" style="font-size: 3rem;"></i>
                <h5 class="fw-bold mt-2">Touch 'n Go eWallet</h5>
                <p class="text-white-50 small mb-4">Enter your mobile number to link account</p>
                <div class="input-group mb-4">
                    <span class="input-group-text bg-dark border-secondary text-white fw-bold">+60</span>
                    <input type="text" id="tngPhone" class="form-control form-control-dark" placeholder="12 345 6789">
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
                <div style="background: #00A5E0; display: inline-block; padding: 10px 20px; border-radius: 10px; margin-bottom: 20px;">
                    <span class="fw-bold fs-5 text-white">TnG eWallet Sandbox</span>
                </div>
                <h5 class="fw-bold">Enter your 6-digit PIN</h5>
                <p class="text-white-50 small mb-4">To authorize payment of RM <?= $price ?></p>
                
                <div id="tngError" class="text-danger small fw-bold mb-2 d-none"></div>

                <div class="d-flex justify-content-center mb-4">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                </div>
                <button type="button" class="btn-pay submit-final" style="background: #00A5E0;" onclick="finalSubmit()">AUTHORIZE PAYMENT</button>
            </div>

            <div id="fpxAuthScreen" class="hidden text-center py-4">
                <div style="background: #e67e22; display: inline-block; padding: 10px 20px; border-radius: 10px; margin-bottom: 20px;">
                    <span class="fw-bold fs-5 text-white">FPX Sandbox</span>
                </div>
                <h5 class="fw-bold">Enter TAC Code</h5>
                <p class="text-white-50 small mb-4">A 6-digit TAC code was sent to your phone ending in ****89.</p>
                
                <div id="fpxError" class="text-danger small fw-bold mb-2 d-none"></div>

                <div class="d-flex justify-content-center mb-4 mt-2">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                    <input type="password" maxlength="1" class="pin-box"><input type="password" maxlength="1" class="pin-box">
                </div>
                <button type="button" class="btn-pay submit-final" style="background: #e67e22;" onclick="finalSubmit()">CONFIRM TRANSFER</button>
            </div>

            <div id="loadingScreen" class="hidden text-center py-5">
                <div class="spinner-border text-info mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
                <h5 class="fw-bold" id="loadingText">Processing securely...</h5>
                <p class="text-white-50 small">Please do not close this window.</p>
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

        if (!/^\d{16}$/.test(cc)) { 
            errorBox.innerText = "Validation Error: Card Number must be exactly 16 digits (no letters or spaces)."; 
            errorBox.classList.remove('d-none'); return; 
        }

        if (!/^\d{3}$/.test(cvv)) { 
            errorBox.innerText = "Validation Error: CVV must be exactly 3 digits (no letters)."; 
            errorBox.classList.remove('d-none'); return; 
        }

        if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(exp)) { 
            errorBox.innerText = "Validation Error: Expiry must be in MM/YY format (e.g., 12/26)."; 
            errorBox.classList.remove('d-none'); return; 
        }

        const parts = exp.split('/');
        const expMonth = parseInt(parts[0], 10);
        const expYear = parseInt(parts[1], 10);
        
        const currentDate = new Date();
        const currentMonth = currentDate.getMonth() + 1;
        const currentYear = parseInt(currentDate.getFullYear().toString().slice(-2), 10);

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
                if (!/^\d$/.test(pin.value)) hasLetters = true; 
            });
            
            if (!isComplete || hasLetters) {
                const errorSpan = document.getElementById('tngError');
                if(errorSpan) {
                     errorSpan.innerText = "Validation Error: PIN must be exactly 6 numeric digits (no letters).";
                     errorSpan.classList.remove('d-none');
                } else {
                     alert("Validation Error: PIN must be exactly 6 numeric digits (no letters).");
                }
                return;
            }
        } else if (method === 'FPX Online Banking') {
            document.querySelectorAll('#fpxAuthScreen .pin-box').forEach(pin => { 
                if (pin.value === '') isComplete = false;
                if (!/^\d$/.test(pin.value)) hasLetters = true; 
            });

            if (!isComplete || hasLetters) {
                 const errorSpan = document.getElementById('fpxError');
                 if(errorSpan) {
                     errorSpan.innerText = "Validation Error: TAC must be exactly 6 numeric digits (no letters).";
                     errorSpan.classList.remove('d-none');
                 } else {
                     alert("Validation Error: TAC must be exactly 6 numeric digits (no letters).");
                 }
                 return;
            }
        }

        document.getElementById('tngAuthScreen').classList.add('hidden');
        document.getElementById('fpxAuthScreen').classList.add('hidden');
        document.getElementById('loadingScreen').classList.remove('hidden');
        
        setTimeout(() => { document.getElementById('checkoutForm').submit(); }, 1500);
    }

    // Allow typing, but auto-advance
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
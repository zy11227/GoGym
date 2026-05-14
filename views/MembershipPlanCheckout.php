<?php
// Author: Chin Sze Ching
session_start();
require_once '../config/Database.php';
require_once '../models/MembershipPlan.php';

// Must be logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: login.php?redirect=membership.php");
    exit;
}

// Must have a plan_id in the URL
$plan_id = $_GET['plan_id'] ?? null;
if (!$plan_id) {
    header("Location: membership.php");
    exit;
}

// Use MembershipFactory to securely fetch plan details
try {
    $plan = MembershipFactory::createPlan($plan_id);
} catch (Exception $e) {
    header("Location: membership.php");
    exit;
}

// Fetch member details from DB
$db = Database::getInstance();
$stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$_SESSION['member_id']]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    header("Location: login.php");
    exit;
}

// Start the DAY AFTER current plan expires

$today = new DateTime();
$today->setTime(0, 0, 0); // Reset time to midnight for accurate day comparison
$start_date_obj = new DateTime(); // Default: start today

// Look up the LATEST active/queued membership for this member
$stmtMs = $db->prepare("
    SELECT expiry_date, status
    FROM memberships
    WHERE member_id = ?
    ORDER BY expiry_date DESC
    LIMIT 1
");
$stmtMs->execute([$_SESSION['member_id']]);
$existingMs = $stmtMs->fetch(PDO::FETCH_ASSOC);

$is_queued = false; // flag: new plan stacked after current?

if ($existingMs && !empty($existingMs['expiry_date'])) {
    $current_expiry = new DateTime($existingMs['expiry_date']);
    $current_expiry->setTime(0, 0, 0);
    
    // If the latest plan expires today or in the future AND is Active or Upcoming
    if ($current_expiry >= $today && in_array($existingMs['status'], ['Active', 'Upcoming'])) {
        // Queue: new plan starts the DAY AFTER current plan expires!
        $start_date_obj = clone $current_expiry;
        $start_date_obj->modify('+1 day'); 
        $is_queued = true;
    }
}

// Calculate the new expiry date based on the plan duration
$duration_months = $plan->getDurationMonths();
$expiry_date_obj = clone $start_date_obj;
$expiry_date_obj->modify("+$duration_months months");
$expiry_date_obj->modify("-1 day"); // Adjust to expire the day before the new cycle starts

// Formatted for the UI display
$display_start_date  = $start_date_obj->format('d M Y');
$display_expiry_date = $expiry_date_obj->format('d M Y');

// Formatted for the Database/Form submission 
$db_start_date  = $start_date_obj->format('Y-m-d');
$db_expiry_date = $expiry_date_obj->format('Y-m-d');
// ==========================================

$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error']   ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Checkout</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { box-sizing: border-box; }

        body {
            background-color: #0a0a0a;
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
        }

        .checkout-wrapper {
            background:
                linear-gradient(rgba(10,10,10,0.82), rgba(10,10,10,0.97)),
                url('https://images.unsplash.com/photo-1540497077202-7c8a3999166f?q=80&w=1470&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 80px 20px;
        }

        /* ── Page title ── */
        .page-title { text-align: center; margin-bottom: 40px; }
        .page-title h1 { font-weight: 900; font-style: italic; font-size: 2.8rem; text-transform: uppercase; letter-spacing: -1px; margin: 0; }
        .page-title p { color: rgba(255,255,255,0.55); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 2px; margin-top: 8px; }

        /* ── Cards ── */
        .card-dark { background: rgba(18,18,18,0.88); backdrop-filter: blur(14px); border: 1px solid rgba(255,255,255,0.06); border-radius: 18px; padding: 36px 32px; box-shadow: 0 12px 40px rgba(0,0,0,0.55); }

        /* ── Section label ── */
        .section-label { font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 2px; color: #b829e3; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
        .section-label::after { content: ''; flex: 1; height: 1px; background: rgba(184,41,227,0.25); }

        /* ── Plan highlight box ── */
        .plan-box { background: linear-gradient(135deg, rgba(142,68,173,0.18), rgba(184,41,227,0.08)); border: 1px solid rgba(184,41,227,0.35); border-radius: 14px; padding: 24px; margin-bottom: 28px; position: relative; overflow: hidden; }
        .plan-box::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #8e44ad, #b829e3); border-radius: 14px 14px 0 0; }
        .plan-name { font-size: 1.3rem; font-weight: 900; font-style: italic; text-transform: uppercase; color: #b829e3; letter-spacing: 1px; }
        .plan-price-row { display: flex; align-items: baseline; gap: 4px; margin: 10px 0 6px; }
        .plan-price-row .currency { font-size: 1rem; color: #b829e3; font-weight: 700; }
        .plan-price-row .amount   { font-size: 2.8rem; font-weight: 900; line-height: 1; letter-spacing: -2px; }
        .plan-badge { display: inline-flex; align-items: center; gap: 5px; background: rgba(184,41,227,0.15); border: 1px solid rgba(184,41,227,0.3); border-radius: 50px; padding: 3px 12px; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #b829e3; }

        /* ── Date row ── */
        .date-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 18px; }
        .date-item { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; padding: 12px 16px; }
        .date-item .label { font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.45); margin-bottom: 4px; }
        .date-item .value { font-size: 0.95rem; font-weight: 700; color: #ffffff; }

        /* ── Queue notice ── */
        .queue-notice { background: rgba(241,196,15,0.1); border: 1px solid rgba(241,196,15,0.35); border-radius: 10px; padding: 12px 16px; margin-top: 14px; font-size: 0.82rem; color: #f1c40f; display: flex; gap: 10px; align-items: flex-start; }

        /* ── Member info rows ── */
        .info-row { display: flex; align-items: center; gap: 14px; padding: 13px 0; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .info-row:last-child { border-bottom: none; }
        .info-row .info-icon { width: 36px; height: 36px; background: rgba(142,68,173,0.18); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #b829e3; font-size: 0.95rem; flex-shrink: 0; }
        .info-row .info-label { font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.4); margin-bottom: 2px; }
        .info-row .info-value { font-size: 0.92rem; font-weight: 600; color: #ffffff; }

        /* ── Order summary ── */
        .summary-line { display: flex; justify-content: space-between; align-items: center; padding: 9px 0; font-size: 0.9rem; }
        .summary-line .s-label { color: rgba(255,255,255,0.55); }
        .summary-line .s-value { font-weight: 700; color: #ffffff; }
        .summary-total { display: flex; justify-content: space-between; align-items: center; padding: 16px 0 0; margin-top: 10px; border-top: 1px solid rgba(255,255,255,0.1); }
        .summary-total .t-label { font-size: 0.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.6); }
        .summary-total .t-value { font-size: 1.6rem; font-weight: 900; color: #ffffff; letter-spacing: -1px; }
        .summary-total .t-currency { font-size: 0.95rem; color: #b829e3; font-weight: 700; margin-right: 2px; }

        /* ── Proceed button ── */
        .btn-proceed { width: 100%; background: linear-gradient(45deg, #8e44ad, #b829e3); color: #ffffff; border: none; border-radius: 50px; padding: 18px; font-family: 'Montserrat', sans-serif; font-weight: 900; font-style: italic; font-size: 1.1rem; text-transform: uppercase; letter-spacing: 2px; cursor: pointer; transition: all 0.35s ease; display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 20px; }
        .btn-proceed:hover { transform: translateY(-4px); box-shadow: 0 14px 30px rgba(142,68,173,0.55); background: linear-gradient(45deg, #9b20c2, #8e44ad); }
        .btn-back { width: 100%; background: transparent; color: rgba(255,255,255,0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 50px; padding: 14px; font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.3s ease; margin-top: 10px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-back:hover { color: #ffffff; border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.05); }

        /* ── Secure note ── */
        .secure-note { text-align: center; font-size: 0.72rem; color: rgba(255,255,255,0.3); margin-top: 14px; display: flex; align-items: center; justify-content: center; gap: 6px; }

        @media (max-width: 768px) {
            .page-title h1 { font-size: 2rem; }
            .card-dark { padding: 24px 18px; }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="checkout-wrapper">
    <div style="width: 100%; max-width: 960px;">

        <div class="page-title">
            <h1>ORDER <span style="color:#b829e3;">SUMMARY</span></h1>
            <p>Review your plan before proceeding to payment</p>
        </div>

        <?php if ($success): ?>
            <div class="alert mb-4" style="background:rgba(39,174,96,0.15);border:1px solid #27ae60;color:#2ecc71;border-radius:12px;padding:14px 20px;">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert mb-4" style="background:rgba(220,53,69,0.15);border:1px solid #dc3545;color:#ff6b6b;border-radius:12px;padding:14px 20px;">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <div class="col-lg-7">
                <div class="card-dark h-100">

                    <div class="section-label"><i class="bi bi-tag-fill"></i> Selected Plan</div>
                    <div class="plan-box">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div class="plan-name"><?= htmlspecialchars($plan->getName()) ?></div>
                            <?php if ($plan->getDurationMonths() == 12): ?>
                                <div class="plan-badge"><i class="bi bi-star-fill" style="font-size:0.65rem;color:#f1c40f;"></i> Best Value</div>
                            <?php endif; ?>
                        </div>
                        <div class="plan-price-row">
                            <span class="currency">RM</span>
                            <span class="amount"><?= number_format($plan->getPrice(), 0) ?></span>
                        </div>
                        <div style="font-size:0.78rem;color:rgba(255,255,255,0.4);text-transform:uppercase;letter-spacing:1px;">
                            <?= $plan->getDurationMonths() ?>-Month Membership
                        </div>
                        <div class="date-row">
                            <div class="date-item">
                                <div class="label"><i class="bi bi-calendar-check me-1"></i>Start Date</div>
                                <div class="value"><?= $display_start_date ?></div>
                            </div>
                            <div class="date-item">
                                <div class="label"><i class="bi bi-calendar-x me-1"></i>Expiry Date</div>
                                <div class="value"><?= $display_expiry_date ?></div>
                            </div>
                        </div>

                        <?php if ($is_queued): ?>
                        <div class="queue-notice">
                            <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
                            <span>
                                You already have an active plan. This new plan will be <strong>queued</strong> and 
                                starts automatically after your current plan expires on 
                                <strong><?= date('d M Y', strtotime($existingMs['expiry_date'])) ?></strong>.
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="section-label"><i class="bi bi-person-fill"></i> Member Details</div>
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-person"></i></div>
                        <div>
                            <div class="info-label">Full Name</div>
                            <div class="info-value"><?= htmlspecialchars($member['name']) ?></div>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-envelope"></i></div>
                        <div>
                            <div class="info-label">Email Address</div>
                            <div class="info-value"><?= htmlspecialchars($member['email']) ?></div>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-phone"></i></div>
                        <div>
                            <div class="info-label">Phone Number</div>
                            <div class="info-value"><?= htmlspecialchars($member['phone_number'] ?? '—') ?></div>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-geo-alt"></i></div>
                        <div>
                            <div class="info-label">Address</div>
                            <div class="info-value"><?= htmlspecialchars($member['address'] ?? '—') ?></div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-dark">

                    <div class="section-label"><i class="bi bi-receipt"></i> Order Details</div>

                    <div class="summary-line">
                        <span class="s-label">Plan</span>
                        <span class="s-value"><?= htmlspecialchars($plan->getName()) ?></span>
                    </div>
                    <div class="summary-line">
                        <span class="s-label">Duration</span>
                        <span class="s-value"><?= $plan->getDurationMonths() ?> Month<?= $plan->getDurationMonths() > 1 ? 's' : '' ?></span>
                    </div>
                    <div class="summary-line">
                        <span class="s-label">Start Date</span>
                        <span class="s-value"><?= $display_start_date ?></span>
                    </div>
                    <div class="summary-line">
                        <span class="s-label">Expires On</span>
                        <span class="s-value"><?= $display_expiry_date ?></span>
                    </div>
                    <div class="summary-line">
                        <span class="s-label">Member</span>
                        <span class="s-value"><?= htmlspecialchars($member['name']) ?></span>
                    </div>

                    <div class="summary-total">
                        <span class="t-label">Total</span>
                        <span class="t-value"><span class="t-currency">RM</span><?= number_format($plan->getPrice(), 2) ?></span>
                    </div>

                    <form action="select_payment.php" method="GET">
                        <input type="hidden" name="plan_id"    value="<?= htmlspecialchars($plan_id) ?>">
                        <input type="hidden" name="plan_name"  value="<?= htmlspecialchars($plan->getName()) ?>">
                        <input type="hidden" name="amount"     value="<?= htmlspecialchars($plan->getPrice()) ?>">
                        <input type="hidden" name="duration"   value="<?= htmlspecialchars($plan->getDurationMonths()) ?>">
                        <input type="hidden" name="member_id"  value="<?= htmlspecialchars($_SESSION['member_id']) ?>">
                        <input type="hidden" name="start_date"  value="<?= htmlspecialchars($db_start_date) ?>">
                        <input type="hidden" name="expiry_date" value="<?= htmlspecialchars($db_expiry_date) ?>">
                        <input type="hidden" name="is_queued"   value="<?= $is_queued ? '1' : '0' ?>">
                        
                        <button type="submit" class="btn-proceed">
                            <i class="bi bi-credit-card-fill"></i>
                            Proceed to Payment
                        </button>
                    </form>

                    <a href="membership.php" class="btn-back">
                        <i class="bi bi-arrow-left"></i> Change Plan
                    </a>

                    <div class="secure-note">
                        <i class="bi bi-shield-lock-fill"></i>
                        Secured · Payment handled by Billing Module
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
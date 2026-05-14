<?php
//Author : Lee Zheng Yan
session_start();
require_once '../config/Database.php';

// Security Check: Make sure the user is actually logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php"); 
    exit;
}

$memberId = (int)$_SESSION['member_id'];

// Fetch only this specific User's Payment History
$db = Database::getInstance();
$stmtHistory = $db->prepare("
    SELECT p.reference_type, p.amount, p.payment_method, p.status, p.created_at, i.invoice_number 
    FROM payments p
    LEFT JOIN invoices i ON p.id = i.payment_id
    WHERE p.member_id = ? 
    ORDER BY p.created_at DESC
");
$stmtHistory->execute([$memberId]);
$paymentHistory = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Payment History | GoGym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800;900&display=swap" rel="stylesheet">
    <style>
        /* FULL SCREEN GYM BACKGROUND */
        body { 
            background-image: url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop'); 
            background-size: cover; 
            background-position: center; 
            background-attachment: fixed; 
            margin: 0; 
            padding: 0; 
            font-family: 'Montserrat', sans-serif; 
            min-height: 100vh;
        }
        
        /* THE DARK PURPLE OVERLAY (Matches Profile Page) */
        .bg-overlay { 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background-color: rgba(17, 0, 28, 0.85); 
            z-index: -1; 
        }

        .history-container { max-width: 950px; margin: 0 auto; padding-top: 50px; position: relative; z-index: 1; }
        
        /* The Main White Card (Lightbox Effect) */
        .card-light { 
            background: #ffffff; 
            border: 1px solid #e0e0e0; 
            border-radius: 16px; 
            box-shadow: 0 15px 40px rgba(0,0,0,0.8); 
            overflow: hidden; 
        }
        
        .table { margin-bottom: 0; }
        
        /* Gradient Header Text */
        .text-gradient {
            background: linear-gradient(45deg, #8e44ad, #b829e3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        /* Hover Effects for Rows */
        .history-row {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f0f0f0;
        }
        .history-row:hover {
            background: #faf5fc; 
            transform: scale(1.005);
            box-shadow: inset 4px 0 0 #b829e3;
        }

        /* Modern Soft-Glow Badges */
        .badge-soft { padding: 6px 12px; border-radius: 50px; font-weight: 800; letter-spacing: 0.5px; font-size: 0.75rem; }
        .badge-retail { background: rgba(52, 152, 219, 0.15); color: #2980b9; border: 1px solid rgba(52, 152, 219, 0.3); }
        .badge-membership { background: rgba(155, 89, 182, 0.15); color: #8e44ad; border: 1px solid rgba(184, 41, 227, 0.3); }
        .badge-training { background: rgba(230, 126, 34, 0.15); color: #d35400; border: 1px solid rgba(230, 126, 34, 0.3); }
        
        /* Solid Amount Text */
        .amount-text { 
            font-size: 1.05rem; 
            color: #27ae60; 
        }

        /* Interactive Button Setup */
        .btn-receipt {
            border: 1px solid #17a2b8;
            color: #17a2b8;
            background: transparent;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }
        .btn-receipt:hover {
            background: #17a2b8;
            color: #fff;
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.3);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="bg-overlay"></div>

<div class="container history-container pb-5">
    
    <div class="d-flex justify-content-between align-items-end mb-4 px-2 mt-4">
        <div>
            <h2 class="fw-black m-0 text-gradient" style="font-style: italic;">
                <i class="bi bi-receipt-cutoff me-2" style="color: #b829e3;"></i>BILLING HISTORY
            </h2>
            <p class="text-white-50 m-0 mt-2 small fw-bold">View all your past GoGym transactions and receipts.</p>
        </div>
        <a href="profile.php" class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold shadow-sm" style="font-size: 0.85rem;">
            <i class="bi bi-arrow-left me-2"></i>Back to Profile
        </a>
    </div>

    <div class="card-light mt-3">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead style="background: #f8f9fa; border-bottom: 2px solid #e0e0e0;">
                    <tr>
                        <th class="ps-4 text-muted py-3 fw-bold" style="font-size: 0.75rem; letter-spacing: 1.5px;">DATE & TIME</th>
                        <th class="text-muted py-3 fw-bold" style="font-size: 0.75rem; letter-spacing: 1.5px;">CATEGORY</th>
                        <th class="text-muted py-3 fw-bold" style="font-size: 0.75rem; letter-spacing: 1.5px;">METHOD</th>
                        <th class="text-muted py-3 fw-bold" style="font-size: 0.75rem; letter-spacing: 1.5px;">AMOUNT</th>
                        <th class="text-end pe-4 text-muted py-3 fw-bold" style="font-size: 0.75rem; letter-spacing: 1.5px;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($paymentHistory)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted d-block mb-3"></i>
                                <span class="text-muted fw-bold">No payment history found yet.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($paymentHistory as $history): 
                            $badgeClass = 'bg-secondary text-white';
                            if ($history['reference_type'] == 'Retail') $badgeClass = 'badge-retail';
                            if ($history['reference_type'] == 'Membership') $badgeClass = 'badge-membership';
                            if ($history['reference_type'] == 'Training') $badgeClass = 'badge-training';
                        ?>
                        <tr class="history-row">
                            <td class="ps-4 py-3">
                                <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?= date('d M Y', strtotime($history['created_at'])) ?></div>
                                <div style="font-size: 0.75rem; color: #888; margin-top: 2px;"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($history['created_at'])) ?></div>
                            </td>
                            <td class="py-3">
                                <span class="badge badge-soft <?= $badgeClass ?> text-uppercase">
                                    <?= htmlspecialchars($history['reference_type']) ?>
                                </span>
                            </td>
                            <td class="py-3 text-muted" style="font-size: 0.85rem; font-weight: 600;">
                                <?php 
                                    $icon = "bi-credit-card text-secondary";
                                    if(strpos(strtolower($history['payment_method']), 'tng') !== false || strpos(strtolower($history['payment_method']), 'touch') !== false) $icon = "bi-phone-vibrate text-info";
                                    if(strpos(strtolower($history['payment_method']), 'fpx') !== false) $icon = "bi-bank text-warning";
                                ?>
                                <i class="bi <?= $icon ?> me-2 fs-6"></i><?= htmlspecialchars($history['payment_method']) ?>
                            </td>
                            <td class="py-3 fw-bold amount-text">
                                RM <?= number_format($history['amount'], 2) ?>
                            </td>
                            <td class="py-3 text-end pe-4">
                                <?php if($history['invoice_number']): ?>
                                    <a href="invoice.php?inv=<?= $history['invoice_number'] ?>" class="btn btn-receipt rounded-pill px-3 fw-bold" target="_blank">
                                        <i class="bi bi-download me-1"></i> Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="text-warning small fw-bold"><i class="bi bi-hourglass-split me-1"></i> Pending</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
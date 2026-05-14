<?php
//Author : Lee Zheng Yan
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['member_id']) || !isset($_GET['inv'])) {
    header("Location: ../index.php");
    exit;
}

$invoiceNumber = $_GET['inv'];
$memberId = $_SESSION['member_id'];
$db = Database::getInstance();

try {
    $stmt = $db->prepare("
        SELECT i.invoice_number, i.generated_at, p.amount, p.payment_method, p.reference_type, p.status, m.name, m.email
        FROM invoices i JOIN payments p ON i.payment_id = p.id JOIN members m ON p.member_id = m.id
        WHERE i.invoice_number = ? AND p.member_id = ?
    ");
    $stmt->execute([$invoiceNumber, $memberId]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) throw new Exception("Invoice not found.");
} catch (Exception $e) { die("Error: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= htmlspecialchars($invoice['invoice_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Montserrat', sans-serif; background-color: #f4f6f9; color: #333; }
        .invoice-card { background: #fff; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 40px; margin-top: 30px; }
        .brand-text { font-weight: 900; font-style: italic; font-size: 2rem; color: #11001c; }
        .brand-text span { color: #8e44ad; }
        @media print { body { background: white; } .no-print { display: none !important; } .invoice-card { box-shadow: none; padding: 0; margin: 0; } }
    </style>
</head>
<body>
<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="alert alert-success text-center mt-5 no-print fw-bold shadow-sm rounded-4 py-3">
                <i class="bi bi-check-circle-fill fs-4 me-2 align-middle"></i> Payment Successful!
            </div>
            <div class="invoice-card">
                <div class="d-flex justify-content-between align-items-center border-bottom border-dark pb-3 mb-4">
                    <div class="brand-text">GO<span>GYM</span></div>
                    <div class="text-end"><h4 class="fw-bold mb-0">RECEIPT</h4><span class="text-muted fw-bold"><?= htmlspecialchars($invoice['invoice_number']) ?></span></div>
                </div>
                <div class="row mb-5">
                    <div class="col-sm-6">
                        <h6 class="text-muted fw-bold text-uppercase mb-2">Billed To:</h6>
                        <div class="fw-bold fs-5"><?= htmlspecialchars($invoice['name']) ?></div>
                        <div class="text-muted"><?= htmlspecialchars($invoice['email']) ?></div>
                    </div>
                    <div class="col-sm-6 text-sm-end mt-4 mt-sm-0">
                        <h6 class="text-muted fw-bold text-uppercase mb-2">Payment Details:</h6>
                        <div><strong>Date:</strong> <?= date('d M Y, h:i A', strtotime($invoice['generated_at'])) ?></div>
                        <div><strong>Method:</strong> <?= htmlspecialchars($invoice['payment_method']) ?></div>
                        <div><strong>Status:</strong> <span class="badge bg-success"><?= htmlspecialchars($invoice['status']) ?></span></div>
                    </div>
                </div>
                <table class="table table-bordered mb-5">
                    <thead class="table-light"><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        <tr><td class="py-3"><div class="fw-bold">GoGym <?= htmlspecialchars($invoice['reference_type']) ?> Purchase</div></td>
                        <td class="text-end fw-bold py-3">RM <?= number_format($invoice['amount'], 2) ?></td></tr>
                    </tbody>
                    <tfoot><tr><td class="text-end fw-bold pt-3 fs-5">TOTAL PAID</td><td class="text-end fw-black pt-3 fs-4" style="color: #8e44ad;">RM <?= number_format($invoice['amount'], 2) ?></td></tr></tfoot>
                </table>
            </div>
            <div class="d-flex justify-content-center gap-3 mt-4 no-print">
                <button onclick="window.print()" class="btn btn-outline-dark fw-bold px-4 py-2 rounded-pill"><i class="bi bi-printer me-2"></i> Print Receipt</button>
                <a href="../index.php" class="btn text-white fw-bold px-4 py-2 rounded-pill" style="background-color: #8e44ad;">Return Home <i class="bi bi-arrow-right ms-2"></i></a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
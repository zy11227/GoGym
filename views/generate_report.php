<?php
//Author : Lee Zheng Yan
session_start();

// 1. Security Check (Admin Only)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized access.");
}

require_once '../config/Database.php';
$db = Database::getInstance();

// 2. Fetch Aggregated Data
$totalRevenue = $db->query("SELECT SUM(amount) FROM payments WHERE status = 'Completed'")->fetchColumn() ?: 0.00;
$totalTransactions = $db->query("SELECT COUNT(id) FROM payments WHERE status = 'Completed'")->fetchColumn() ?: 0;

// 3. Fetch Category Breakdown
$breakdownStmt = $db->query("SELECT reference_type, SUM(amount) as total, COUNT(id) as count FROM payments WHERE status = 'Completed' GROUP BY reference_type");
$categories = $breakdownStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Full Transaction History
$ledgerStmt = $db->query("
    SELECT p.created_at, i.invoice_number, m.name as member_name, p.reference_type, p.payment_method, p.amount
    FROM payments p
    JOIN members m ON p.member_id = m.id
    LEFT JOIN invoices i ON p.id = i.payment_id
    WHERE p.status = 'Completed'
    ORDER BY p.created_at DESC
");
$transactions = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);

$reportDate = date('d F Y, h:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial_Report_<?= date('Ymd') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: white; color: black; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; }
        .report-header { border-bottom: 3px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .gym-logo { font-size: 24px; font-weight: 800; font-style: italic; text-transform: uppercase; }
        .summary-box { background: #f8f9fa; border: 1px solid #ddd; padding: 20px; border-radius: 8px; }
        .table thead { background: #333; color: white; }
        .text-amount { font-family: 'Courier New', Courier, monospace; font-weight: bold; }
        
        /* Print logic: Automatically trigger print dialog on load */
        @media print {
            .btn-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="container">
        <div class="report-header d-flex justify-content-between align-items-center">
            <div>
                <div class="gym-logo">GO<span style="color:#8e44ad;">GYM</span> MANAGEMENT</div>
                <p class="text-muted m-0 small">Official Financial Transaction Report</p>
            </div>
            <div class="text-end">
                <h4 class="m-0 fw-bold text-uppercase">Financial Audit</h4>
                <p class="text-muted m-0 small">Generated: <?= $reportDate ?></p>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-md-7">
                <h5 class="fw-bold mb-3">Revenue Summary</h5>
                <div class="summary-box">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Gross Revenue:</span>
                        <span class="fw-bold fs-5 text-success">RM <?= number_format($totalRevenue, 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Volume:</span>
                        <span class="fw-bold"><?= $totalTransactions ?> Successful Transactions</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Average Ticket Size:</span>
                        <span class="fw-bold">RM <?= $totalTransactions > 0 ? number_format($totalRevenue / $totalTransactions, 2) : '0.00' ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <h5 class="fw-bold mb-3">Category Breakdown</h5>
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-end">Total (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($categories as $cat): ?>
                        <tr>
                            <td class="small fw-bold"><?= $cat['reference_type'] ?></td>
                            <td class="text-end text-amount"><?= number_format($cat['total'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h5 class="fw-bold mb-3">Detailed Transaction Ledger</h5>
        <table class="table table-striped table-bordered align-middle" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Invoice #</th>
                    <th>Member Name</th>
                    <th>Category</th>
                    <th>Method</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($transactions as $tx): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></td>
                    <td class="fw-bold"><?= $tx['invoice_number'] ?></td>
                    <td><?= htmlspecialchars($tx['member_name']) ?></td>
                    <td><?= $tx['reference_type'] ?></td>
                    <td><?= $tx['payment_method'] ?></td>
                    <td class="text-end text-amount">RM <?= number_format($tx['amount'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-end">REPORT TOTAL:</th>
                    <th class="text-end text-success fs-6">RM <?= number_format($totalRevenue, 2) ?></th>
                </tr>
            </tfoot>
        </table>

        <div class="mt-5 pt-5 row">
            <div class="col-4 border-top pt-2">
                <p class="small text-muted mb-0">Prepared By:</p>
                <p class="fw-bold"><?= htmlspecialchars($_SESSION['full_name'] ?? 'System Administrator') ?></p>
            </div>
            <div class="col-4"></div>
            <div class="col-4 border-top pt-2 text-end">
                <p class="small text-muted mb-0">Authorised Signature:</p>
                <p class="text-white">______________________</p>
            </div>
        </div>

        <div class="text-center mt-5 btn-print">
            <button onclick="window.print()" class="btn btn-primary px-5 rounded-pill fw-bold">Download / Print PDF</button>
            <p class="mt-3"><a href="admin_billing.php" class="text-muted small text-decoration-none">← Return to Dashboard</a></p>
        </div>
    </div>

</body>
</html>
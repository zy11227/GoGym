<?php
//Author : Lee Zheng Yan
session_start();

// Follow Jun Jie's exact security check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }

require_once '../config/Database.php';
$db = Database::getInstance();

// 1. Calculate Total Revenue
$totalRevenue = $db->query("SELECT SUM(amount) FROM payments WHERE status = 'Completed'")->fetchColumn() ?: 0.00;

// 2. Count Total Transactions
$totalTransactions = $db->query("SELECT COUNT(id) FROM payments WHERE status = 'Completed'")->fetchColumn() ?: 0;

// 3. NEW: Calculate Average Transaction Value (ATV)
$avgTransaction = $totalTransactions > 0 ? ($totalRevenue / $totalTransactions) : 0.00;

// 4. Revenue Breakdown by Module
$breakdownStmt = $db->query("SELECT reference_type, SUM(amount) as total FROM payments WHERE status = 'Completed' GROUP BY reference_type");
$revenueBreakdown = $breakdownStmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch the Master Ledger (Recent Transactions)
$ledgerStmt = $db->query("
    SELECT p.id, p.reference_type, p.amount, p.payment_method, p.status, p.created_at, 
           m.name as member_name, i.invoice_number
    FROM payments p
    JOIN members m ON p.member_id = m.id
    LEFT JOIN invoices i ON p.id = i.payment_id
    ORDER BY p.created_at DESC
    LIMIT 100
");
$transactions = $ledgerStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Reports - GoGym Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Montserrat', sans-serif; background-color: #f4f6f9; color: #333; }
        .sidebar { width: 260px; height: 100vh; background-color: #212529; color: #fff; position: fixed; top: 0; left: 0; padding-top: 20px; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; }
        .sidebar-brand { font-size: 1.5rem; font-weight: 800; font-style: italic; text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); font-weight: 600; padding: 12px 25px; transition: 0.3s; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: #fff; background-color: #8e44ad; border-left: 4px solid #b829e3; }
        .main-content { margin-left: 260px; padding: 30px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .stat-card { border-left: 5px solid #8e44ad; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .badge-retail { background-color: #3498db; }
        .badge-membership { background-color: #9b59b6; }
        .badge-training { background-color: #e67e22; }
        
        /* Progress Bar Styling */
        .progress { height: 10px; border-radius: 10px; background-color: #e9ecef; }
        .progress-bar-mem { background-color: #9b59b6; }
        .progress-bar-ret { background-color: #3498db; }
        .progress-bar-tra { background-color: #e67e22; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand">GO<span style="color:#8e44ad;">GYM</span> ADMIN</div>
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link" href="admin_products.php"><i class="bi bi-box-seam-fill me-2"></i> Manage Products</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_orders.php"><i class="bi bi-cart-check-fill me-2"></i> Manage Orders</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_classes.php"><i class="bi bi-tags-fill me-2"></i> Manage Classes</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_instructors.php"><i class="bi bi-person-badge-fill me-2"></i> Instructors</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_schedules.php"><i class="bi bi-calendar-week-fill me-2"></i> Schedules</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_pt.php"><i class="bi bi-person-vcard-fill me-2"></i> PT Management</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_events.php"><i class="bi bi-calendar-heart-fill"></i> Manage Events</a></li>
            <li class="nav-item"><a class="nav-link active" href="admin_billing.php"><i class="bi bi-cash-coin me-2"></i> Financial Reports</a></li>
            <li class="nav-item" style="margin-top: auto; position: absolute; bottom: 30px; width: 100%;"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center bg-white p-4 rounded shadow-sm mb-4">
            <h4 class="m-0 fw-bold">Financial Reports Dashboard</h4>
            <div class="text-muted fw-bold"><i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card p-4 stat-card h-100">
                    <p class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.75rem;">Total Gross Revenue</p>
                    <h2 class="fw-bold m-0" style="color: #11001c;">RM <?= number_format($totalRevenue, 2) ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 stat-card h-100" style="border-left-color: #2ecc71;">
                    <p class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.75rem;">Successful Transactions</p>
                    <h2 class="fw-bold m-0" style="color: #11001c;"><?= $totalTransactions ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-4 stat-card h-100" style="border-left-color: #3498db;">
                    <p class="text-muted fw-bold text-uppercase mb-1" style="font-size: 0.75rem;">Avg. Transaction Value</p>
                    <h2 class="fw-bold m-0" style="color: #11001c;">RM <?= number_format($avgTransaction, 2) ?></h2>
                </div>
            </div>
        </div>

        <div class="card p-3 mb-4 border-0 shadow-sm">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="ledgerSearch" class="form-control border-start-0 ps-0" placeholder="Search Member or Invoice...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select id="categoryFilter" class="form-select fw-bold">
                        <option value="">All Categories</option>
                        <option value="Retail">Retail</option>
                        <option value="Membership">Membership</option>
                        <option value="Training">Training</option>
                    </select>
                </div>
                <div class="col-md-5 text-end">
                    <button onclick="window.print()" class="btn btn-dark fw-bold px-4 rounded-pill me-2">
                        <i class="bi bi-printer me-2"></i>Print View
                    </button>
                    <a href="generate_report.php" class="btn btn-success fw-bold px-4 rounded-pill">
                        <i class="bi bi-file-earmark-pdf me-2"></i>Generate Report
                    </a>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between">
                        <h5 class="m-0 fw-bold"><i class="bi bi-pie-chart-fill me-2 text-info"></i> Revenue Breakdown</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php 
                        foreach($revenueBreakdown as $row): 
                            $percent = ($totalRevenue > 0) ? ($row['total'] / $totalRevenue) * 100 : 0;
                            $pClass = 'progress-bar-mem';
                            if($row['reference_type'] == 'Retail') $pClass = 'progress-bar-ret';
                            if($row['reference_type'] == 'Training') $pClass = 'progress-bar-tra';
                        ?>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="fw-bold small text-uppercase"><?= $row['reference_type'] ?></span>
                                    <span class="fw-bold small">RM <?= number_format($row['total'], 2) ?></span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar <?= $pClass ?>" style="width: <?= $percent ?>%"></div>
                                </div>
                                <small class="text-muted" style="font-size: 0.7rem;"><?= round($percent, 1) ?>% of total revenue</small>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($revenueBreakdown)): ?>
                             <div class="text-center py-5">
                                <i class="bi bi-bar-chart text-muted opacity-25" style="font-size: 3rem;"></i>
                                <p class="text-muted mt-2">No category data yet.</p>
                             </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header bg-white p-3 border-bottom">
                        <h5 class="m-0 fw-bold"><i class="bi bi-list-columns-reverse me-2 text-primary"></i> Master Transaction Ledger</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle" id="transactionTable">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">Date</th>
                                        <th>Invoice #</th>
                                        <th>Member</th>
                                        <th>Category</th>
                                        <th>Method</th>
                                        <th class="text-end pe-4">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($transactions)): ?>
                                        <tr><td colspan="6" class="text-center py-5 text-muted">No transactions recorded yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($transactions as $tx): 
                                            $badgeClass = 'bg-secondary';
                                            if ($tx['reference_type'] == 'Retail') $badgeClass = 'badge-retail';
                                            if ($tx['reference_type'] == 'Membership') $badgeClass = 'badge-membership';
                                            if ($tx['reference_type'] == 'Training') $badgeClass = 'badge-training';
                                        ?>
                                        <tr class="tx-row" data-category="<?= $tx['reference_type'] ?>">
                                            <td class="ps-4 text-muted" style="font-size: 0.8rem;"><?= date('d/m/y H:i', strtotime($tx['created_at'])) ?></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($tx['invoice_number'] ?? 'N/A') ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($tx['member_name']) ?></td>
                                            <td><span class="badge <?= $badgeClass ?> px-3 py-2 rounded-pill"><?= htmlspecialchars($tx['reference_type']) ?></span></td>
                                            <td style="font-size: 0.85rem;"><i class="bi bi-wallet2 me-1"></i><?= htmlspecialchars($tx['payment_method']) ?></td>
                                            <td class="text-end pe-4 fw-bold text-success">RM <?= number_format($tx['amount'], 2) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // CLIENT-SIDE FILTERING & SEARCH
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('ledgerSearch');
            const categoryFilter = document.getElementById('categoryFilter');
            const tableRows = document.querySelectorAll('.tx-row');

            function filterTable() {
                const searchTerm = searchInput.value.toLowerCase();
                const selectedCat = categoryFilter.value;

                tableRows.forEach(row => {
                    const text = row.innerText.toLowerCase();
                    const category = row.getAttribute('data-category');
                    
                    const matchesSearch = text.includes(searchTerm);
                    const matchesCategory = selectedCat === "" || category === selectedCat;

                    if (matchesSearch && matchesCategory) {
                        row.style.display = "";
                    } else {
                        row.style.display = "none";
                    }
                });
            }

            searchInput.addEventListener('keyup', filterTable);
            categoryFilter.addEventListener('change', filterTable);
        });
    </script>
</body>
</html>
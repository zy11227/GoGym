<?php
//Lim Jia Li
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: login.php"); 
    exit; 
}


function callOrdersAPI($method, $data = []) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/api_orders.php";
    
    $curl = curl_init();
    if ($method === "POST") {
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    } else {
        if (!empty($data)) $url = sprintf("%s?%s", $url, http_build_query($data));
    }
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($result, true);
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportData = callOrdersAPI("GET", ['export' => 'true']);
    if ($exportData && $exportData['status'] === 'success') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="orders_export_' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Order ID', 'Date', 'Customer Name', 'Email', 'Total Amount (RM)', 'Payment Status', 'Shipping Status', 'Estimated Delivery']);
        
        foreach ($exportData['data'] as $row) {
            $row['id'] = '#' . str_pad($row['id'], 5, '0', STR_PAD_LEFT);
            fputcsv($output, $row);
        }
        fclose($output);
        exit();
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'update_status') {
        $response = callOrdersAPI("POST", [
            'action' => 'update_status',
            'order_id' => $_POST['order_id'],
            'shipping_status' => $_POST['shipping_status']
        ]);
    } elseif ($_POST['action'] === 'delete_order') {
        $response = callOrdersAPI("POST", [
            'action' => 'delete_order',
            'order_id' => $_POST['order_id']
        ]);
    }
    
    if (isset($response) && $response['status'] === 'success') {
        $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Success!', 'message' => $response['message']];
    } else {
        $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Error!', 'message' => $response['message'] ?? 'API Error'];
    }
    header("Location: admin_orders.php");
    exit();
}


$search = $_GET['search'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$apiData = callOrdersAPI("GET", [
    'search' => $search,
    'filter_status' => $filter_status,
    'limit' => $limit,
    'offset' => $offset
]);

$orders = [];
$totalOrders = 0;
if ($apiData && $apiData['status'] === 'success') {
    $orders = $apiData['data'];
    $totalOrders = $apiData['totalOrders'];
}

$totalPages = ceil($totalOrders / $limit);
if ($page > $totalPages && $totalPages > 0) $page = $totalPages;

$alert = $_SESSION['admin_alert'] ?? null; 
unset($_SESSION['admin_alert']);

$queryParams = $_GET;
unset($queryParams['page']);
$baseUrl = '?' . http_build_query($queryParams) . (!empty($queryParams) ? '&' : '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders - GoGym Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body { font-family: 'Montserrat', sans-serif; background-color: #f4f6f9; color: #333; }
        .sidebar { width: 260px; height: 100vh; background-color: #212529; color: #fff; position: fixed; top: 0; left: 0; padding-top: 20px; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; }
        .sidebar-brand { font-size: 1.5rem; font-weight: 800; font-style: italic; text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); font-weight: 600; padding: 12px 25px; transition: 0.3s; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { color: #fff; background-color: #8e44ad; border-left: 4px solid #b829e3; }
        .main-content { margin-left: 260px; padding: 30px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        
        .status-select { border: 2px solid transparent; font-weight: bold; border-radius: 8px; transition: 0.3s; cursor: pointer; }
        .status-select:focus { box-shadow: none; border-color: #8e44ad; }
        .bg-processing { background-color: rgba(255, 193, 7, 0.2); color: #d39e00; }
        .bg-shipped { background-color: rgba(23, 162, 184, 0.2); color: #117a8b; }
        .bg-delivered { background-color: rgba(40, 167, 69, 0.2); color: #28a745; }
    </style>
</head>
<body>

    <?php if ($alert): ?>
        <script> 
            document.addEventListener('DOMContentLoaded', () => {
                Swal.fire({icon: '<?= $alert['status'] ?>', title: '<?= addslashes($alert['title']) ?>', text: '<?= addslashes($alert['message']) ?>', confirmButtonColor: '#8e44ad'})
            }); 
        </script>
    <?php endif; ?>

    <div class="sidebar">
        <div class="sidebar-brand">GO<span style="color:#8e44ad;">GYM</span> ADMIN</div>
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link" href="admin_products.php"><i class="bi bi-box-seam-fill me-2"></i> Manage Products</a></li>
            <li class="nav-item"><a class="nav-link active" href="admin_orders.php"><i class="bi bi-cart-check-fill me-2"></i> Manage Orders</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_classes.php"><i class="bi bi-tags-fill me-2"></i> Manage Classes</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_instructors.php"><i class="bi bi-person-badge-fill me-2"></i> Instructors</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_schedules.php"><i class="bi bi-calendar-week-fill me-2"></i> Schedules</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_pt.php"><i class="bi bi-person-vcard-fill me-2"></i> PT Management</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_events.php"><i class="bi bi-calendar-heart-fill"></i> Manage Events</a></li>
            <li class="nav-item" style="margin-top: auto; position: absolute; bottom: 30px; width: 100%;">
                <a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
            </li>
            <li class="nav-item"><a class="nav-link" href="admin_billing.php"><i class="bi bi-cash-coin me-2"></i> Financial Reports</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center bg-white p-4 rounded shadow-sm mb-4">
            <h4 class="m-0 fw-bold text-uppercase">Order Management</h4>
            <div>
                <a href="?export=csv" class="btn btn-outline-success fw-bold"><i class="bi bi-file-earmark-excel me-1"></i> Export Orders</a>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body p-3">
                <form action="admin_orders.php" method="GET" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by Order ID or Customer..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="filter_status" class="form-select">
                            <option value="">All Shipping Statuses</option>
                            <option value="Processing" <?= $filter_status === 'Processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="Shipped" <?= $filter_status === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                            <option value="Delivered" <?= $filter_status === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-bold">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center border-bottom">
                <span class="fw-bold">Recent Orders</span>
                <span class="badge bg-light text-dark border">Total: <?= $totalOrders ?> Orders</span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Order ID</th>
                                <th>Date</th>
                                <th>Customer Details</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th style="width: 220px;">Shipping Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($orders)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-box-seam fs-1 d-block mb-2"></i>No orders found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary">#<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                        <td>
                                            <?= date('d M Y', strtotime($order['created_at'])) ?><br>
                                            <small class="text-muted"><?= date('h:i A', strtotime($order['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <span class="fw-bold"><?= htmlspecialchars($order['customer_name'] ?? 'Unknown') ?></span><br>
                                            <small class="text-muted"><i class="bi bi-envelope-at me-1"></i><?= htmlspecialchars($order['email'] ?? '') ?></small>
                                        </td>
                                        <td class="fw-bold text-success">RM <?= number_format($order['total_amount'], 2) ?></td>
                                        <td>
                                            <?php if ($order['status'] === 'Paid'): ?>
                                                <span class="badge bg-success rounded-pill px-3 py-2"><i class="bi bi-check-circle me-1"></i>Paid</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark rounded-pill px-3 py-2"><i class="bi bi-clock me-1"></i>Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4">
                                            <?php 
                                                $shipStatus = $order['shipping_status'] ?? 'Processing'; 
                                                $bgClass = $shipStatus == 'Delivered' ? 'bg-delivered' : ($shipStatus == 'Shipped' ? 'bg-shipped' : 'bg-processing');
                                            ?>
                                            
                                            <div class="d-flex align-items-center gap-2">
                                                <form action="admin_orders.php" method="POST" class="m-0 flex-grow-1">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                    <select name="shipping_status" class="form-select form-select-sm status-select <?= $bgClass ?>" onchange="this.form.submit()">
                                                        <option value="Processing" <?= $shipStatus == 'Processing' ? 'selected' : '' ?>>Processing</option>
                                                        <option value="Shipped" <?= $shipStatus == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                                                        <option value="Delivered" <?= $shipStatus == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                                    </select>
                                                </form>

                                                <?php if ($shipStatus === 'Delivered'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" onclick="submitDeleteOrder(<?= $order['id'] ?>)" title="Delete Order">
                                                        <i class="bi bi-trash3-fill"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>

                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white border-0 py-3">
                <ul class="pagination justify-content-center mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $baseUrl ?>page=<?= $i ?>" <?= $i == $page ? 'style="background-color: #8e44ad; border-color: #8e44ad;"' : '' ?>><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <form id="deleteOrderForm" action="admin_orders.php" method="POST" style="display:none;">
        <input type="hidden" name="action" value="delete_order">
        <input type="hidden" name="order_id" id="deleteOrderId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        function submitDeleteOrder(orderId) {
            Swal.fire({
                title: 'Delete Order?',
                text: 'Are you sure you want to permanently delete this delivered order? This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => { 
                if (result.isConfirmed) {
                    document.getElementById('deleteOrderId').value = orderId;
                    document.getElementById('deleteOrderForm').submit();
                }
            });
        }
    </script>
</body>
</html>
<?php
//Lim Jia Li
session_start();

$user_id = $_SESSION['member_id'] ?? ($_SESSION['id'] ?? null);

if (!$user_id) {
    header("Location: login.php");
    exit;
}


$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$basePath = dirname(dirname($_SERVER['SCRIPT_NAME'])); // 自动找到 /GoGym 目录
$apiUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . $basePath . "/api/api_user_orders.php?member_id=" . $user_id;

$orders = [];
$json = @file_get_contents($apiUrl);

if ($json !== false) {
    $response = json_decode($json, true);
    if (isset($response['status']) && $response['status'] === 'success') {
        $orders = $response['data'];
    } else {
        $error_msg = $response['message'] ?? 'Failed to load orders.';
    }
}

include __DIR__ . '/../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GoGym | Order History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        /* 这里的 CSS 和你原本的设计一模一样，没有任何改动 */
        body { background: linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470') center/cover fixed; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; }
        .page-header { text-align: center; margin: 60px 0 40px; }
        .page-header h2 { font-weight: 900; font-style: italic; font-size: 3rem; }
        
        .order-card { background: rgba(20, 20, 20, 0.85); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 15px; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); overflow: hidden; }
        .order-header { background: rgba(184, 41, 227, 0.15); border-bottom: 1px solid rgba(184, 41, 227, 0.3); padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; }
        
        .item-img { width: 70px; height: 70px; object-fit: contain; background: white; border-radius: 8px; padding: 5px; }
        .item-row { border-bottom: 1px dashed rgba(255,255,255,0.1); padding: 15px 25px; display: flex; align-items: center; }
        .item-row:last-child { border-bottom: none; }
        
        .tracking-box { background: rgba(0,0,0,0.4); padding: 20px 25px; border-top: 1px solid rgba(255,255,255,0.05); }
        .progress { height: 8px; background-color: rgba(255,255,255,0.1); margin-top: 15px; }
        .progress-bar { background: linear-gradient(45deg, #8e44ad, #b829e3); }
        .track-step { font-size: 0.8rem; font-weight: 700; color: rgba(255,255,255,0.5); margin-top: 5px; display: flex; justify-content: space-between; }
        .step-active { color: #b829e3; }
        
        .status-badge { padding: 5px 15px; border-radius: 50px; font-weight: bold; font-size: 0.85rem; }
        .bg-paid { background: rgba(40, 167, 69, 0.2); color: #2de05b; border: 1px solid #2de05b; }
        .bg-pending { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid #ffc107; }
    </style>
</head>
<body>

<div class="container pb-5">
    <div class="page-header"><h2>MY <span style="color: #b829e3;">ORDERS</span></h2></div>

    <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5">
            <i class="bi bi-box-seam text-white-50" style="font-size: 5rem;"></i>
            <h3 class="mt-4 text-white-50">You haven't placed any orders yet.</h3>
            <a href="shop.php" class="btn btn-outline-light rounded-pill px-5 py-3 fw-bold mt-3">START SHOPPING</a>
        </div>
    <?php else: ?>
        <div class="row justify-content-center">
            <div class="col-lg-10">
                
                <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="text-white-50 me-3"><i class="bi bi-calendar3"></i> <?= date('d M Y', strtotime($order['created_at'])) ?></span>
                            <span class="fw-bold">Order #<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div>
                            <span class="status-badge <?= $order['status'] == 'Paid' ? 'bg-paid' : 'bg-pending' ?>">
                                <?= strtoupper($order['status']) ?>
                            </span>
                            <span class="fw-black fs-5 ms-3" style="color: #b829e3;">RM <?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>

                    <?php if (empty($order['items'])): ?>
                        <div class="item-row text-white-50 fst-italic">
                            Item details unavailable for old orders.
                        </div>
                    <?php else: ?>
                        <?php foreach ($order['items'] as $item): ?>
                        <div class="item-row">
                            <img src="<?= htmlspecialchars($item['image_url']) ?>" class="item-img me-3">
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($item['name']) ?></h6>
                                <div class="text-white-50 small"><?= htmlspecialchars(ucfirst($item['category'])) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="text-white-50">Qty: <?= $item['quantity'] ?></div>
                                <div class="fw-bold">RM <?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ($order['status'] == 'Paid'): ?>
                        <?php 
                            $shipping_status = $order['shipping_status'] ?? 'Processing';
                            $progress = 33; 
                            if ($shipping_status == 'Shipped') $progress = 66;
                            if ($shipping_status == 'Delivered') $progress = 100;
                            
                            $est_delivery = $order['estimated_delivery'] ? date('d M Y', strtotime($order['estimated_delivery'])) : 'Calculating...';
                        ?>
                        <div class="tracking-box">
                            <div class="d-flex justify-content-between align-items-end">
                                <span class="fw-bold"><i class="bi bi-truck me-2" style="color:#b829e3;"></i>Delivery Status: <?= htmlspecialchars($shipping_status) ?></span>
                                <span class="text-white-50 small">Estimated Arrival: <strong class="text-white"><?= htmlspecialchars($est_delivery) ?></strong></span>
                            </div>
                            
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: <?= $progress ?>%;"></div>
                            </div>
                            <div class="track-step">
                                <span class="<?= $progress >= 33 ? 'step-active' : '' ?>">Processing</span>
                                <span class="<?= $progress >= 66 ? 'step-active' : '' ?>">Shipped</span>
                                <span class="<?= $progress == 100 ? 'step-active' : '' ?>">Delivered</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
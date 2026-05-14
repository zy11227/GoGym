<?php
// Lim Jia Li
session_start();


if (!isset($_SESSION['member_id'])) { 
    $_SESSION['alert'] = "Please log in to add items to your cart and checkout.";
    header("Location: login.php"); 
    exit();
}


require_once __DIR__ . '/../models/Product.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id']) && isset($_POST['quantity']) && !isset($_POST['action'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);

    if ($product_id > 0 && $quantity > 0) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = $quantity;
        }
        $_SESSION['message'] = "Item successfully added to your cart!";
        $_SESSION['msg_type'] = "success";
    }
    header("Location: cart.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $update_id = intval($_POST['product_id']);
    $new_qty = intval($_POST['new_quantity']);
    
    if ($new_qty > 0) {
        $_SESSION['cart'][$update_id] = $new_qty;
        $_SESSION['message'] = "Cart updated successfully!";
        $_SESSION['msg_type'] = "info";
    } else {
        unset($_SESSION['cart'][$update_id]); 
        $_SESSION['message'] = "Item removed from cart!";
        $_SESSION['msg_type'] = "warning";
    }
    header("Location: cart.php");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['id'])) {
    $remove_id = intval($_GET['id']);
    unset($_SESSION['cart'][$remove_id]); 
    $_SESSION['message'] = "Item removed from cart!";
    $_SESSION['msg_type'] = "warning";
    header("Location: cart.php");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] == 'clear') {
    $_SESSION['cart'] = [];
    $_SESSION['message'] = "Cart cleared!";
    $_SESSION['msg_type'] = "warning";
    header("Location: cart.php");
    exit();
}


$all_products = Product::getAllProducts();
$cart_items = [];
$cart_total = 0;
$total_items_count = 0;

foreach ($_SESSION['cart'] as $id => $qty) {
    foreach ($all_products as $product) {
        if ($product->id == $id) {
            $subtotal = $product->price * $qty;
            $cart_total += $subtotal;
            $total_items_count += $qty;
            
            $cart_items[] = [
                'product' => $product,
                'quantity' => $qty,
                'subtotal' => $subtotal
            ];
            break;
        }
    }
}

// 运费与免邮门槛逻辑
$free_shipping_threshold = 200.00;
$shipping_fee = 0.00;
$amount_needed = 0;
$progress_percent = 0;

if ($cart_total > 0) {
    if ($cart_total < $free_shipping_threshold) {
        $shipping_fee = 15.00;
        $amount_needed = $free_shipping_threshold - $cart_total;
        $progress_percent = ($cart_total / $free_shipping_threshold) * 100;
    } else {
        $progress_percent = 100;
    }
}

$final_total = $cart_total + $shipping_fee;


$recommendations = [];
$cart_product_ids = array_keys($_SESSION['cart']); 

$available_for_recommendation = array_filter($all_products, function($p) use ($cart_product_ids) {
    return !in_array($p->id, $cart_product_ids);
});

if (!empty($available_for_recommendation)) {
    shuffle($available_for_recommendation);
    $recommendations = array_slice($available_for_recommendation, 0, 4);
}

include __DIR__ . '/../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GoGym | Your Cart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { background: linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470') center/cover fixed; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; }
        .cart-header { text-align: center; margin: 60px 0 40px; }
        .cart-header h2 { font-weight: 900; font-style: italic; font-size: 3rem; }
        .cart-container { background: rgba(20, 20, 20, 0.85); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; padding: 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
        .table { color: white; vertical-align: middle; }
        .table thead th { border-bottom: 2px solid #b829e3; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 1px; padding-bottom: 15px; }
        .table td { border-bottom: 1px solid rgba(255,255,255,0.1); padding: 20px 10px; }
        .cart-img { width: 80px; height: 80px; object-fit: contain; background: white; border-radius: 10px; padding: 5px; }
        .product-name { font-weight: 700; font-size: 1.1rem; text-decoration: none; color: white; transition: 0.3s; }
        .product-name:hover { color: #b829e3; }
        .btn-remove { color: #ff416c; background: rgba(255, 65, 108, 0.1); border: none; padding: 8px 15px; border-radius: 8px; transition: 0.3s; text-decoration: none; }
        .btn-remove:hover { background: #ff416c; color: white; }
        .summary-box { background: rgba(0,0,0,0.5); border-radius: 15px; padding: 30px; border: 1px solid rgba(184,41,227,0.3); position: sticky; top: 100px; }
        .summary-title { font-weight: 900; font-size: 1.5rem; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; }
        .total-price { color: #b829e3; font-weight: 900; font-size: 2rem; line-height: 1; }
        .btn-checkout { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; font-weight: 900; font-style: italic; border: none; border-radius: 50px; padding: 15px; width: 100%; font-size: 1.2rem; transition: 0.3s; margin-top: 20px; display: block; text-align: center; text-decoration: none; }
        .btn-checkout:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(184, 41, 227, 0.4); color: white; }
        .form-control-dark { background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.2); color: white; }
        .form-control-dark:focus { background: rgba(0,0,0,0.7); color: white; border-color: #b829e3; box-shadow: 0 0 10px rgba(184,41,227,0.3); }
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        input[type=number] { -moz-appearance: textfield; }
        .progress-bar-custom { background: linear-gradient(45deg, #8e44ad, #b829e3); transition: width 1s ease-in-out; }
        .rec-card { background: rgba(20,20,20,0.8); border: 1px solid rgba(255,255,255,0.05); transition: 0.4s; }
        .rec-card:hover { transform: translateY(-8px); border-color: #b829e3; box-shadow: 0 15px 30px rgba(184, 41, 227, 0.2); }
    </style>
</head>
<body>

<div class="container pb-5">
    <div class="cart-header"><h2>YOUR <span style="color: #b829e3;">CART</span></h2></div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['msg_type']) ?> alert-dismissible fade show shadow" role="alert" style="border-radius: 15px; background: rgba(30,30,30,0.9); color: white; border: 1px solid <?= $_SESSION['msg_type'] == 'success' ? '#28a745' : '#17a2b8' ?>;">
            <i class="bi bi-info-circle-fill me-2"></i><strong>Notice:</strong> <?= htmlspecialchars($_SESSION['message']) ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['message']); unset($_SESSION['msg_type']); ?>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="text-center cart-container py-5">
            <i class="bi bi-cart-x text-white-50" style="font-size: 5rem;"></i>
            <h3 class="mt-4 mb-4">Your cart is currently empty.</h3>
            <a href="shop.php" class="btn btn-outline-light rounded-pill px-5 py-3 fw-bold">RETURN TO SHOP</a>
        </div>
    <?php else: ?>
        <div class="row g-5">
            <div class="col-lg-8">
                <div class="cart-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="fw-bold mb-0">Items <span class="badge bg-secondary ms-2 rounded-pill"><?= $total_items_count ?></span></h4>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#clearCartModal">
                            Clear Cart
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-borderless align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 45%;">Product</th>
                                    <th class="text-center" style="width: 15%;">Price</th>
                                    <th class="text-center" style="width: 20%;">Quantity</th>
                                    <th class="text-end" style="width: 15%;">Subtotal</th>
                                    <th class="text-end" style="width: 5%;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= htmlspecialchars($item['product']->image_url, ENT_QUOTES, 'UTF-8') ?>" class="cart-img me-3">
                                            <div>
                                                <a href="product_detail.php?id=<?= (int)$item['product']->id ?>" class="product-name">
                                                    <?= htmlspecialchars($item['product']->name, ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                                <div class="text-white-50 small mt-1"><?= htmlspecialchars($item['product']->category, ENT_QUOTES, 'UTF-8') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-bold text-white-50">
                                        RM <?= number_format($item['product']->price, 2) ?>
                                    </td>
                                    <td class="text-center">
                                        <form action="cart.php" method="POST" class="m-0 d-flex justify-content-center">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= (int)$item['product']->id ?>">
                                            <div class="input-group input-group-sm" style="width: 110px;">
                                                <input type="number" name="new_quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= isset($item['product']->stock_quantity) ? (int)$item['product']->stock_quantity : 99 ?>" class="form-control form-control-dark text-center fw-bold">
                                                <button type="submit" class="btn btn-outline-info" title="Update"><i class="bi bi-check-lg"></i></button>
                                            </div>
                                        </form>
                                    </td>
                                    <td class="text-end fw-bold text-info fs-5">
                                        RM <?= number_format($item['subtotal'], 2) ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="cart.php?action=remove&id=<?= (int)$item['product']->id ?>" class="btn-remove" title="Remove Item"><i class="bi bi-trash3-fill"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if (!empty($recommendations)): ?>
                <div class="mt-5 pt-4" style="border-top: 1px dashed rgba(255,255,255,0.1);">
                    <h4 class="fw-black text-white mb-4"><i class="bi bi-stars me-2" style="color: #b829e3;"></i>YOU MAY ALSO LIKE</h4>
                    <div class="row g-3">
                        <?php foreach ($recommendations as $rec): ?>
                            <div class="col-md-3 col-6">
                                <div class="rec-card p-3 rounded-4 text-center h-100 d-flex flex-column">
                                    <a href="product_detail.php?id=<?= (int)$rec->id ?>">
                                        <img src="<?= htmlspecialchars($rec->image_url, ENT_QUOTES, 'UTF-8') ?>" class="img-fluid rounded-3 mb-3" style="height: 100px; width: 100%; object-fit: contain; background: white; padding: 10px;">
                                    </a>
                                    <h6 class="text-white text-truncate mb-1" style="font-size: 0.9rem;" title="<?= htmlspecialchars($rec->name, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($rec->name, ENT_QUOTES, 'UTF-8') ?>
                                    </h6>
                                    <div class="text-info fw-bold mb-3" style="font-size: 1rem;">RM <?= number_format($rec->price, 2) ?></div>
                                    
                                    <form action="cart.php" method="POST" class="mt-auto">
                                        <input type="hidden" name="product_id" value="<?= (int)$rec->id ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-sm w-100 rounded-pill text-white fw-bold" style="background: rgba(184, 41, 227, 0.3); border: 1px solid rgba(184, 41, 227, 0.5); font-size: 0.75rem; transition: 0.3s;" onmouseover="this.style.background='#b829e3'" onmouseout="this.style.background='rgba(184, 41, 227, 0.3)'">
                                            + ADD
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                </div>

            <div class="col-lg-4">
                <div class="cart-container summary-box">
                    <div class="summary-title">ORDER SUMMARY</div>
                    
                    <?php if ($cart_total < $free_shipping_threshold): ?>
                        <div class="mb-4 p-3 rounded-3" style="background: rgba(0,0,0,0.3); border: 1px dashed rgba(255,255,255,0.2);">
                            <div class="text-center mb-2 small fw-bold text-white-50">
                                Add <span class="text-info">RM <?= number_format($amount_needed, 2) ?></span> more for <span class="text-white">FREE SHIPPING!</span>
                            </div>
                            <div class="progress" style="height: 10px; background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="progress-bar progress-bar-custom progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $progress_percent ?>%;"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="mb-4 p-3 rounded-3 text-center" style="background: rgba(40, 167, 69, 0.15); border: 1px solid #28a745; color: #2de05b;">
                            <i class="bi bi-box2-heart-fill me-2 fs-5"></i> <strong>Free Shipping Unlocked!</strong>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-3 fw-bold text-white-50">
                        <span>Subtotal</span>
                        <span>RM <?= number_format($cart_total, 2) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-4 fw-bold text-white-50">
                        <span>Shipping</span>
                        <?php if ($shipping_fee == 0): ?>
                            <span class="text-success">Free</span>
                        <?php else: ?>
                            <span class="text-danger">RM <?= number_format($shipping_fee, 2) ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <hr style="border-color: rgba(255,255,255,0.2);">
                    
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <span class="fs-5 fw-bold text-white">TOTAL</span>
                        <span class="total-price">RM <?= number_format($final_total, 2) ?></span>
                    </div>

                    <a href="checkout.php" class="btn-checkout text-center text-decoration-none d-block">
                        PROCEED TO CHECKOUT <i class="bi bi-shield-lock ms-2"></i>
                    </a>
                    
                    <div class="text-center mt-3 text-white-50 small">
                        <i class="bi bi-arrow-left me-1"></i> <a href="shop.php" class="text-white-50 text-decoration-none hover-white">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="clearCartModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background: rgba(20, 20, 20, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-black text-white fs-4"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Clear Cart?</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-white-50 py-4">
        Are you sure you want to remove all items from your cart? This action cannot be undone.
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-outline-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
        <a href="cart.php?action=clear" class="btn btn-danger rounded-pill px-4 fw-bold">Yes, Clear It</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
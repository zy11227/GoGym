<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}
?>
<nav class="navbar navbar-expand-lg sticky-top" style="background-color: #11001c; padding: 15px 0;">
    <div class="container-fluid px-4">
        
        <a class="navbar-brand" href="/GoGym/index.php" style="font-weight: 900; font-style: italic; font-size: 1.8rem; color: #ffffff !important; letter-spacing: -1px; text-decoration: none;">
            GO<span style="color: #8e44ad;">GYM</span>
        </a>
        
        <button class="navbar-toggler border-white text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <i class="bi bi-list fs-1"></i>
        </button>

        <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link text-white text-uppercase fw-bold mx-2" style="font-size: 0.75rem;" href="/GoGym/views/membership.php">MEMBERSHIP</a></li>
                <li class="nav-item"><a class="nav-link text-white text-uppercase fw-bold mx-2" style="font-size: 0.75rem;" href="/GoGym/views/personal_trainer.php">PERSONAL TRAINER</a></li>
                <li class="nav-item"><a class="nav-link text-white text-uppercase fw-bold mx-2" style="font-size: 0.75rem;" href="/GoGym/views/shop.php">RETAIL SHOP</a></li>
                <li class="nav-item"><a class="nav-link text-white text-uppercase fw-bold mx-2" style="font-size: 0.75rem;" href="/GoGym/views/events.php">EVENTS</a></li>
                <li class="nav-item"><a class="nav-link text-white text-uppercase fw-bold mx-2" style="font-size: 0.75rem;" href="/GoGym/views/about.php">ABOUT US</a></li>
                <li class="nav-item"><a class="nav-link text-white text-uppercase fw-bold mx-2" style="font-size: 0.75rem;" href="/GoGym/views/order_history.php">MY ORDERS</a></li>
            </ul>
        </div>

        <div class="d-flex align-items-center">
            <a href="/GoGym/views/cart.php" class="text-white position-relative me-4" style="text-decoration: none;">
                <i class="bi bi-cart3 fs-4"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                        <?= $cart_count ?>
                    </span>
                <?php endif; ?>
            </a>

            <?php if (isset($_SESSION['member_id'])): ?>
                <?php 
                    $display_name = $_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'MEMBER';
                    if (mb_strlen($display_name) > 10) { $display_name = mb_substr($display_name, 0, 10) . '...'; }
                ?>
                <a href="/GoGym/views/profile.php" class="btn btn-outline-light rounded-pill fw-bold text-uppercase me-2" style="font-size: 0.75rem; padding: 8px 20px;">
                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($display_name) ?>
                </a>
                <a href="/GoGym/views/logout.php" class="text-white text-uppercase fw-bold ms-3" style="font-size: 0.75rem; text-decoration: none;">LOGOUT</a>
            <?php else: ?>
                <a href="/GoGym/views/register.php" class="btn btn-outline-light rounded-pill fw-bold text-uppercase me-2" style="font-size: 0.75rem; padding: 8px 20px;">JOIN ONLINE</a>
                <a href="/GoGym/views/login.php" class="text-white text-uppercase fw-bold ms-3" style="font-size: 0.75rem; text-decoration: none;">LOGIN</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
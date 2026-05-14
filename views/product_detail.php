<?php 
// Lim Jia Li
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/Product.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$all_products = Product::getAllProducts();
$current_product = null;

foreach ($all_products as $p) {
    if ($p->id == $product_id) {
        $current_product = $p;
        break;
    }
}

if (!$current_product) {
    die("<div style='background:#111; min-height:100vh; color:white; text-align:center; padding-top:100px; font-family:sans-serif;'>
            <h2>Oops! Product Not Found 💔</h2>
            <a href='shop.php' style='color:#b829e3; text-decoration:none; font-weight:bold; font-size:1.2rem;'>← Return to Retail Shop</a>
         </div>");
}

$related_products = [];
foreach ($all_products as $p) {
    if (!empty($p->category) && $p->category === $current_product->category && $p->id !== $current_product->id) {
        $related_products[] = $p;
    }
    if (count($related_products) >= 3) break; 
}

include __DIR__ . '/../includes/navbar.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GoGym | <?= htmlspecialchars($current_product->name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body { background: linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470') center/cover fixed; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; }
        .detail-container { margin-top: 50px; background: rgba(20, 20, 20, 0.85); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; padding: 40px; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
        .carousel-inner { border-radius: 15px; background: #ffffff; height: 400px; display: flex; align-items: center; }
        .carousel-item img { max-height: 380px; object-fit: contain; width: 100%; padding: 20px; }
        .carousel-control-prev-icon, .carousel-control-next-icon { background-color: rgba(184, 41, 227, 0.8); border-radius: 50%; padding: 20px; }
        .category-tag { background: rgba(184, 41, 227, 0.2); color: #b829e3; padding: 5px 15px; border-radius: 50px; font-weight: 700; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; border: 1px solid #b829e3; }
        .product-title { font-weight: 900; font-size: 2.5rem; text-transform: uppercase; margin: 15px 0; }
        .product-price { color: #b829e3; font-weight: 900; font-size: 2.5rem; margin-bottom: 20px; }
        .custom-pills .nav-link { color: rgba(255,255,255,0.6); font-weight: 700; border-radius: 50px; margin-right: 10px; padding: 8px 20px; transition: 0.3s; }
        .custom-pills .nav-link:hover { color: #fff; background: rgba(255,255,255,0.1); }
        .custom-pills .nav-link.active { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; box-shadow: 0 5px 15px rgba(184,41,227,0.4); }
        .tab-content { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 15px; padding: 25px; color: rgba(255,255,255,0.8); line-height: 1.8; }
        .qty-input { background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.2); color: white; text-align: center; font-weight: bold; border-radius: 10px; height: 50px; }
        .qty-input:focus { background: rgba(0,0,0,0.8); color: white; border-color: #b829e3; box-shadow: none; }
        .btn-add-cart { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; font-weight: 900; font-style: italic; border: none; border-radius: 10px; height: 50px; font-size: 1.2rem; transition: 0.3s; width: 100%; }
        .btn-add-cart:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(184, 41, 227, 0.4); color: white; }
        .btn-back { color: rgba(255,255,255,0.5); text-decoration: none; font-weight: 700; transition: 0.3s; display: inline-block; margin-bottom: 20px; }
        .btn-back:hover { color: #b829e3; }
        .related-card { background: rgba(20, 20, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 20px; padding: 20px; transition: 0.4s; height: 100%; text-align: center; display: block; text-decoration: none; color: white; }
        .related-card:hover { transform: translateY(-10px); border-color: #8e44ad; color: white; }
        .related-img-box { width: 100%; height: 180px; border-radius: 12px; margin-bottom: 15px; background: #ffffff; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .related-img { width: 100%; height: 100%; object-fit: contain; padding: 10px; transition: 0.5s; }
        .related-card:hover .related-img { transform: scale(1.1); }
    </style>
</head>
<body>

<div class="container pb-5">
    <a href="shop.php" class="btn-back mt-4"><i class="bi bi-arrow-left me-2"></i>BACK TO SHOP</a>

    <div class="detail-container">
        <div class="row align-items-center">
            
            <div class="col-md-6 mb-4 mb-md-0">
                <?php if (!empty($current_product->gallery_images)): ?>
                    <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <img src="<?= htmlspecialchars($current_product->image_url, ENT_QUOTES, 'UTF-8') ?>" alt="Main Image">
                            </div>
                            <?php foreach ($current_product->gallery_images as $img): ?>
                                <?php if(trim($img) !== ''): ?>
                                <div class="carousel-item">
                                    <img src="<?= htmlspecialchars(trim($img), ENT_QUOTES, 'UTF-8') ?>" alt="Gallery Image">
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="carousel-inner">
                        <div class="carousel-item active">
                            <img src="<?= htmlspecialchars($current_product->image_url, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-6 ps-md-5">
                <span class="category-tag"><?= htmlspecialchars($current_product->category, ENT_QUOTES, 'UTF-8') ?></span>
                <h1 class="product-title"><?= htmlspecialchars($current_product->name, ENT_QUOTES, 'UTF-8') ?></h1>
                <div class="product-price">RM <?= number_format($current_product->price, 2) ?></div>
                
                <div class="mb-4">
                    <span class="badge bg-dark border border-secondary p-2 fs-6">
                        <?= htmlspecialchars($current_product->getDetails(), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <ul class="nav nav-pills mb-3 custom-pills" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation"><button class="nav-link active" id="pills-desc-tab" data-bs-toggle="pill" data-bs-target="#pills-desc" type="button" role="tab">Description</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" id="pills-spec-tab" data-bs-toggle="pill" data-bs-target="#pills-spec" type="button" role="tab">Specifications</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" id="pills-shipping-tab" data-bs-toggle="pill" data-bs-target="#pills-shipping" type="button" role="tab">Shipping</button></li>
                </ul>
                <div class="tab-content mb-4" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-desc" role="tabpanel">
                        <?= nl2br(htmlspecialchars($current_product->description, ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                    <div class="tab-pane fade" id="pills-spec" role="tabpanel">
                        <ul class="mb-0" style="padding-left: 20px;">
                            <li><strong>Product Type:</strong> <?= htmlspecialchars(ucfirst($current_product->product_type), ENT_QUOTES, 'UTF-8') ?></li>
                            <li><strong>Category:</strong> <?= htmlspecialchars($current_product->category, ENT_QUOTES, 'UTF-8') ?></li>
                            <li><strong>Quality Assurance:</strong> 100% Authentic</li>
                        </ul>
                    </div>
                    <div class="tab-pane fade" id="pills-shipping" role="tabpanel">
                        <p class="mb-2"><i class="bi bi-truck me-2 text-info"></i><strong>Standard Delivery:</strong> 3-5 working days.</p>
                        <p class="mb-0"><i class="bi bi-arrow-return-left me-2 text-danger"></i><strong>Returns:</strong> 14-day hassle-free return policy.</p>
                    </div>
                </div>

                <form action="cart.php" method="POST" class="row g-3">
                    <input type="hidden" name="product_id" value="<?= (int)$current_product->id ?>">
                    <div class="col-4 col-md-3">
                        <input type="number" name="quantity" class="form-control qty-input" value="1" min="1" max="<?= isset($current_product->stock_quantity) ? (int)$current_product->stock_quantity : 99 ?>">
                    </div>
                    <div class="col-8 col-md-9">
                        <?php if (isset($_SESSION['member_id'])): ?>
                            <button type="submit" class="btn-add-cart">ADD TO CART <i class="bi bi-cart-plus-fill ms-2"></i></button>
                        <?php else: ?>
                            <button type="button" class="btn-add-cart" onclick="requireLogin()">
                                LOGIN TO BUY <i class="bi bi-box-arrow-in-right ms-2"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (!empty($related_products)): ?>
    <div class="mt-5 pt-4">
        <h3 class="mb-4 text-center" style="font-weight: 900; font-style: italic;">YOU MAY ALSO <span style="color: #b829e3;">LIKE</span></h3>
        <div class="row g-4 justify-content-center">
            <?php foreach ($related_products as $rp): ?>
                <div class="col-md-4 col-sm-6">
                    <a href="product_detail.php?id=<?= (int)$rp->id ?>" class="related-card">
                        <div class="related-img-box">
                            <img src="<?= htmlspecialchars($rp->image_url, ENT_QUOTES, 'UTF-8') ?>" class="related-img">
                        </div>
                        <h5 style="font-weight: 800; font-size: 1rem;"><?= htmlspecialchars($rp->name, ENT_QUOTES, 'UTF-8') ?></h5>
                        <div style="color: #b829e3; font-weight: 700;">RM <?= number_format($rp->price, 2) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
    function requireLogin() {
        Swal.fire({
            title: 'Login Required',
            text: 'Please log in to add items to your shopping cart.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#b829e3',
            cancelButtonColor: '#333',
            confirmButtonText: 'Go to Login',
            cancelButtonText: 'Cancel',
            background: 'rgba(20,20,20,0.95)',
            color: '#fff',
            backdrop: `rgba(0,0,0,0.8)`
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'login.php';
            }
        });
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
<?php 
// Lim Jia Li
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/SortStrategy.php';

$all_products = Product::getAllProducts();

$available_categories = [];
foreach ($all_products as $p) {
    if (!empty($p->category) && strtolower(trim($p->category)) !== 'physical' && !in_array($p->category, $available_categories)) {
        $available_categories[] = $p->category;
    }
}

$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$sortQuery = isset($_GET['sort']) ? $_GET['sort'] : '';
$catQuery = isset($_GET['category']) ? $_GET['category'] : '';
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

$minPriceQuery = (isset($_GET['min_price']) && $_GET['min_price'] !== '') ? floatval($_GET['min_price']) : null;
$maxPriceQuery = (isset($_GET['max_price']) && $_GET['max_price'] !== '') ? floatval($_GET['max_price']) : null;

$products = $all_products;

if ($catQuery !== '') {
    $products = array_filter($products, function($p) use ($catQuery) { return $p->category === $catQuery; });
}
if ($searchQuery !== '') {
    $products = array_filter($products, function($p) use ($searchQuery) { return stripos($p->name, $searchQuery) !== false; });
}
if ($minPriceQuery !== null) {
    $products = array_filter($products, function($p) use ($minPriceQuery) { return $p->price >= $minPriceQuery; });
}
if ($maxPriceQuery !== null) {
    $products = array_filter($products, function($p) use ($maxPriceQuery) { return $p->price <= $maxPriceQuery; });
}

$sorter = new ProductSorter();
if ($sortQuery === 'price_asc') {
    $sorter->setStrategy(new PriceAscStrategy());
    $sorter->executeSort($products);
} elseif ($sortQuery === 'price_desc') {
    $sorter->setStrategy(new PriceDescStrategy());
    $sorter->executeSort($products);
}

$itemsPerPage = 6; 
$totalItems = count($products);
$totalPages = ceil($totalItems / $itemsPerPage);
if ($currentPage > $totalPages && $totalPages > 0) $currentPage = $totalPages;

$offset = ($currentPage - 1) * $itemsPerPage;
$paginatedProducts = array_slice($products, $offset, $itemsPerPage);

$queryParams = $_GET;
unset($queryParams['page']);
$baseUrl = '?' . http_build_query($queryParams) . (!empty($queryParams) ? '&' : '');

include __DIR__ . '/../includes/navbar.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>GoGym | Retail Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        body { background: linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470') center/cover fixed; color: #fff; font-family: 'Montserrat', sans-serif; min-height: 100vh; }
        .shop-header { text-align: center; margin: 60px 0 20px; }
        .shop-header h2 { font-weight: 900; font-style: italic; font-size: 3.5rem; }
        
        .category-pills { display: flex; gap: 15px; justify-content: center; margin-bottom: 30px; flex-wrap: wrap; }
        .pill-btn { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.2); color: white; padding: 10px 25px; border-radius: 50px; text-decoration: none; font-weight: 700; transition: 0.3s; text-transform: uppercase; font-size: 0.9rem; }
        .pill-btn:hover, .pill-btn.active { background: #b829e3; border-color: #b829e3; color: white; box-shadow: 0 5px 15px rgba(184,41,227,0.4); }

        .filter-bar { background: rgba(20, 20, 20, 0.7); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 15px; padding: 20px; margin-bottom: 40px; }
        .form-control, .form-select { background: rgba(0,0,0,0.5) !important; border: 1px solid rgba(255,255,255,0.2) !important; color: white !important; font-weight: 700; }
        
        .price-divider { background: rgba(0,0,0,0.5); border-top: 1px solid rgba(255,255,255,0.2); border-bottom: 1px solid rgba(255,255,255,0.2); color: rgba(255,255,255,0.5); display: flex; align-items: center; padding: 0 10px; }

        .product-card { background: rgba(20, 20, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 20px; padding: 25px; transition: 0.4s; height: 100%; display: flex; flex-direction: column; position: relative; }
        .product-card:hover { transform: translateY(-10px); border-color: #8e44ad; box-shadow: 0 15px 35px rgba(142,68,173,0.3); }
        .img-box { width: 100%; height: 230px; border-radius: 12px; margin-bottom: 20px; background: #ffffff; position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .product-img { width: 100%; height: 100%; object-fit: contain; transition: 0.5s; padding: 10px; }
        .product-card:hover .product-img { transform: scale(1.05); filter: brightness(0.8); }

        .status-badge { position: absolute; top: 12px; left: 12px; z-index: 10; padding: 6px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 900; letter-spacing: 1px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .badge-danger { background: linear-gradient(45deg, #ff416c, #ff4b2b); color: white; }
        .badge-hot { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; }

        .quick-view-btn { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(0); background: rgba(184,41,227,0.9); color: white; border: none; width: 50px; height: 50px; border-radius: 50%; font-size: 1.5rem; transition: 0.3s; z-index: 20; display: flex; align-items: center; justify-content: center; }
        .img-box:hover .quick-view-btn { transform: translate(-50%, -50%) scale(1); }
        .quick-view-btn:hover { background: #8e44ad; box-shadow: 0 0 15px #b829e3; }

        .product-name { font-weight: 900; font-size: 1.15rem; }
        .product-price { color: #b829e3; font-weight: 900; font-size: 1.8rem; margin: 5px 0; }
        .btn-gym { background: linear-gradient(45deg, #8e44ad, #b829e3); color: white; font-weight: 900; font-style: italic; border: none; border-radius: 50px; padding: 12px; width: 100%; transition: 0.3s; text-decoration: none; display: inline-block; text-align: center; cursor: pointer; }
        .btn-gym:hover { transform: scale(1.02); color: white; }

        .pagination .page-link { background: rgba(20,20,20,0.8); border: 1px solid rgba(255,255,255,0.1); color: white; font-weight: 700; margin: 0 5px; border-radius: 8px; transition: 0.3s; }
        .pagination .page-item.active .page-link { background: #b829e3; border-color: #b829e3; }
        .pagination .page-link:hover { background: rgba(184,41,227,0.5); color: white; }
    </style>
</head>
<body>
<div class="container pb-5">
    <div class="shop-header"><h2>RETAIL <span style="color: #b829e3;">SHOP</span></h2></div>

    <div class="category-pills">
        <?php foreach ($available_categories as $cat): ?>
            <a href="?category=<?= urlencode($cat) ?>" class="pill-btn <?= $catQuery == $cat ? 'active' : '' ?>">
                <?= htmlspecialchars($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="filter-bar">
        <form action="" method="GET" class="row g-3 align-items-center">
            <?php if ($catQuery !== ''): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($catQuery) ?>">
            <?php endif; ?>
            
            <div class="col-lg-3 col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="input-group">
                    <span class="input-group-text fw-bold" style="color: #b829e3;">RM</span>
                    <input type="number" name="min_price" class="form-control text-center" placeholder="Min" min="0" step="0.01" value="<?= $minPriceQuery !== null ? htmlspecialchars($minPriceQuery) : '' ?>">
                    <span class="price-divider">~</span>
                    <input type="number" name="max_price" class="form-control text-center" placeholder="Max" min="0" step="0.01" value="<?= $maxPriceQuery !== null ? htmlspecialchars($maxPriceQuery) : '' ?>">
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <select name="sort" class="form-select">
                    <option value="">Sort by: Featured</option>
                    <option value="price_asc" <?= $sortQuery == 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sortQuery == 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-6">
                <button type="submit" class="btn-gym w-100 py-2" style="padding: 10.5px !important;">APPLY</button>
            </div>
        </form>
    </div>

    <div class="row g-4">
        <?php if (empty($paginatedProducts)): ?>
            <div class="col-12 text-center py-5">
                <h3 class="text-white-50">No products found matching your criteria.</h3>
                <a href="shop.php" class="btn btn-outline-light mt-3 rounded-pill px-4">CLEAR ALL FILTERS</a>
            </div>
        <?php else: ?>
            <?php foreach ($paginatedProducts as $product): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="product-card">
                        <div class="img-box">
                            <?php 
                                $stock = isset($product->stock_quantity) ? $product->stock_quantity : 0;
                                if ($stock <= 20 && $stock > 0): echo '<span class="status-badge badge-danger">🔥 LOW STOCK</span>';
                                elseif ($stock >= 50): echo '<span class="status-badge badge-hot">🌟 HOT SALE</span>';
                                endif; 
                            ?>

                            <img src="<?= htmlspecialchars($product->image_url) ?>" class="product-img">
                            
                            <button type="button" class="quick-view-btn" title="Quick View"
                                onclick='openQuickView(
                                    <?= (int)$product->id ?>,
                                    <?= htmlspecialchars(json_encode($product->name), ENT_QUOTES) ?>, 
                                    <?= $product->price ?>, 
                                    <?= htmlspecialchars(json_encode($product->image_url), ENT_QUOTES) ?>, 
                                    <?= htmlspecialchars(json_encode($product->description), ENT_QUOTES) ?>
                                )'>
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="product-name"><?= htmlspecialchars($product->name) ?></div>
                        <div class="product-price">RM <?= number_format($product->price, 2) ?></div>
                        <div class="mt-auto pt-3">
                            <a href="product_detail.php?id=<?= $product->id ?>" class="btn-gym">VIEW DETAILS <i class="bi bi-arrow-right-short ms-1"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="mt-5">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= $baseUrl ?>page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="background: rgba(20,20,20,0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px;">
      <div class="modal-header border-0">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4 pt-0">
        <div class="row align-items-center">
          <div class="col-md-5 text-center mb-4 mb-md-0">
            <img id="modalImg" src="" class="img-fluid rounded-3" style="max-height: 350px; background: white; padding: 20px; width: 100%; object-fit: contain;">
          </div>
          <div class="col-md-7 text-white">
            <h2 id="modalName" class="fw-black text-uppercase mb-2"></h2>
            <h3 class="fw-bold mb-4" style="color: #b829e3;">RM <span id="modalPrice"></span></h3>
            <p id="modalDesc" class="text-white-50" style="line-height: 1.8;"></p>
            
            <?php if (isset($_SESSION['member_id'])): ?>
                <form action="cart.php" method="POST" class="m-0">
                    <input type="hidden" name="product_id" id="modalProductId" value="">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn-gym w-100 mt-3 fs-5 py-3">ADD TO CART <i class="bi bi-cart-plus-fill ms-2"></i></button>
                </form>
            <?php else: ?>
                <button type="button" class="btn-gym w-100 mt-3 fs-5 py-3" onclick="requireLogin()">
                    LOGIN TO BUY <i class="bi bi-box-arrow-in-right ms-2"></i>
                </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
    function openQuickView(id, name, price, imgUrl, desc) {
        let pidInput = document.getElementById('modalProductId');
        if (pidInput) pidInput.value = id; 
        
        document.getElementById('modalName').innerText = name;
        document.getElementById('modalPrice').innerText = parseFloat(price).toFixed(2);
        document.getElementById('modalImg').src = imgUrl;
        document.getElementById('modalDesc').innerText = desc;
        var myModal = new bootstrap.Modal(document.getElementById('quickViewModal'));
        myModal.show();
    }

    // 🌟 加入弹出框的脚本
    function requireLogin() {
        // 关闭现在的 Bootstrap Modal 防止层叠冲突
        var myModalEl = document.getElementById('quickViewModal');
        var modal = bootstrap.Modal.getInstance(myModalEl);
        if(modal) { modal.hide(); }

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
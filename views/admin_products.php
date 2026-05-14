<?php
// Lim Jia Li
session_start();


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: login.php"); 
    exit; 
}


function callProductsAPI($method, $data = []) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    
    $url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "/api/api_products.php";
    
    $ch = curl_init();
    if ($method === "POST") {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    } else {
        if (!empty($data)) $url .= '?' . http_build_query($data);
    }
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}


 
function handleImageUpload($fileInput) {
    if (isset($_FILES[$fileInput]) && $_FILES[$fileInput]['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES[$fileInput]['tmp_name'];
        $originalName = $_FILES[$fileInput]['name'];
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($ext, $allowedExts)) {
            $newName = uniqid('img_') . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadPath = '../uploads/' . $newName; 
            if (move_uploaded_file($tmpPath, $uploadPath)) {
                return 'uploads/' . $newName; 
            }
        }
    }
    return null; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $apiData = $_POST; // 包含所有表单字段

    try {
        if ($action === 'add_product') {
            $apiData['image_url'] = handleImageUpload('image_file') ?? 'https://via.placeholder.com/150';
        } elseif ($action === 'edit_product') {
            $apiData['image_url'] = handleImageUpload('image_file') ?? $_POST['existing_image'];
        }

   
        $response = callProductsAPI("POST", $apiData);
        
        if ($response && $response['status'] === 'success') {
            $_SESSION['admin_alert'] = ['status' => 'success', 'title' => 'Success!', 'message' => $response['message']];
        } else {
            throw new Exception($response['message'] ?? 'API connection failed.');
        }
    } catch (Exception $e) {
        $_SESSION['admin_alert'] = ['status' => 'error', 'title' => 'Error!', 'message' => $e->getMessage()];
    }
    
    header("Location: admin_products.php");
    exit();
}


if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $res = callProductsAPI("GET", ['export' => 'true']);
    if ($res && $res['status'] === 'success') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="products_export_' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Product Name', 'Type', 'Price (RM)', 'Stock Quantity', 'Status']);
        foreach ($res['data'] as $row) {
            $row['status'] = $row['status'] == 1 ? 'Active' : 'Inactive';
            fputcsv($output, $row);
        }
        fclose($output);
        exit();
    }
}


$search = $_GET['search'] ?? '';
$filter_type = $_GET['filter_type'] ?? '';
$limit = 8;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$apiRes = callProductsAPI("GET", [
    'search' => $search, 
    'filter_type' => $filter_type, 
    'limit' => $limit, 
    'offset' => $offset
]);

$products = $apiRes['data'] ?? [];
$allTypes = $apiRes['types'] ?? [];
$totalProducts = $apiRes['totalProducts'] ?? 0;
$totalPages = ceil($totalProducts / $limit);

$alert = $_SESSION['admin_alert'] ?? null; 
unset($_SESSION['admin_alert']);

// 处理分页 URL
$queryParams = $_GET;
unset($queryParams['page']);
$baseUrl = '?' . http_build_query($queryParams) . (!empty($queryParams) ? '&' : '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Products - GoGym Admin</title>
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
        .product-img { width: 50px; height: 50px; object-fit: contain; background: #fff; border-radius: 8px; padding: 3px; border: 1px solid #eee; }
        .badge-status-active { background-color: rgba(40, 167, 69, 0.15); color: #28a745; border: 1px solid #28a745; cursor: pointer; }
        .badge-status-inactive { background-color: rgba(220, 53, 69, 0.15); color: #dc3545; border: 1px solid #dc3545; cursor: pointer; }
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
            <li class="nav-item"><a class="nav-link active" href="admin_products.php"><i class="bi bi-box-seam-fill me-2"></i> Manage Products</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_orders.php"><i class="bi bi-cart-check-fill me-2"></i> Manage Orders</a></li>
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
            <h4 class="m-0 fw-bold text-uppercase">Inventory Management</h4>
            <div>
                <a href="?export=csv" class="btn btn-outline-success fw-bold me-2"><i class="bi bi-file-earmark-excel me-1"></i> Export CSV</a>
                <button class="btn text-white fw-bold px-4" style="background-color: #8e44ad;" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="bi bi-plus-lg me-1"></i> Add New
                </button>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body p-3">
                <form action="admin_products.php" method="GET" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search product name..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select name="filter_type" class="form-select">
                            <option value="">All Product Types</option>
                            <?php foreach ($allTypes as $type): ?>
                                <option value="<?= htmlspecialchars($type) ?>" <?= $filter_type === $type ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($type)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-bold">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <form action="admin_products.php" method="POST" id="bulkForm">
            <input type="hidden" name="action" value="bulk_action">
            <div class="card">
                <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-arrow-return-right me-2 text-muted" style="transform: scaleY(-1);"></i>
                        <select name="bulk_type" class="form-select form-select-sm w-auto me-2" required>
                            <option value="">Bulk Actions...</option>
                            <option value="activate">Set Active</option>
                            <option value="deactivate">Set Inactive</option>
                            <option value="delete">Delete Permanently</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-secondary fw-bold px-3">Apply</button>
                    </div>
                    <span class="badge bg-light text-dark border">Total: <?= $totalProducts ?> Items</span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4" style="width: 40px;"><input class="form-check-input" type="checkbox" id="selectAll"></th>
                                    <th>Preview</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($products)): ?>
                                    <tr><td colspan="8" class="text-center py-4 text-muted">No products found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($products as $p): ?>
                                        <tr>
                                            <td class="ps-4"><input class="form-check-input row-checkbox" type="checkbox" name="selected_ids[]" value="<?= $p['id'] ?>"></td>
                                            <td>
                                                <?php $imgSrc = strpos($p['image_url'], 'http') === 0 ? $p['image_url'] : '../' . $p['image_url']; ?>
                                                <img src="<?= htmlspecialchars($imgSrc) ?>" class="product-img" onerror="this.src='https://via.placeholder.com/50'">
                                            </td>
                                            <td class="fw-bold"><?= htmlspecialchars($p['name']) ?></td>
                                            <td><span class="badge bg-secondary rounded-pill"><?= htmlspecialchars($p['product_type']) ?></span></td>
                                            <td class="text-success fw-bold">RM <?= number_format($p['price'], 2) ?></td>
                                            <td class="fw-bold <?= $p['stock_quantity'] <= 10 ? 'text-danger' : '' ?>"><?= $p['stock_quantity'] ?> Units</td>
                                            <td>
                                                <button type="button" onclick="submitToggleStatus(<?= $p['id'] ?>)" class="badge border-0 <?= $p['status'] == 1 ? 'badge-status-active' : 'badge-status-inactive' ?>">
                                                    <?= $p['status'] == 1 ? 'Active' : 'Inactive' ?>
                                                </button>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-circle me-1" onclick='openEditModal(<?= json_encode($p) ?>)'><i class="bi bi-pencil-square"></i></button>
                                                <button type="button" onclick="submitDeleteSingle(<?= $p['id'] ?>)" class="btn btn-sm btn-outline-danger rounded-circle"><i class="bi bi-trash3-fill"></i></button>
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
        </form>
    </div>

    <form id="singleActionForm" action="admin_products.php" method="POST" style="display:none;">
        <input type="hidden" name="action" id="singleActionType">
        <input type="hidden" name="id" id="singleActionId">
    </form>

    <div class="modal fade" id="addProductModal">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header text-white" style="background-color: #8e44ad;">
                    <h5 class="modal-title fw-bold">Add New Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="admin_products.php" method="POST" enctype="multipart/form-data" class="confirm-form" data-confirm="add this product to the shop">
                    <div class="modal-body p-4">
                        <input type="hidden" name="action" value="add_product">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label fw-bold">Product Name</label><input type="text" name="name" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label fw-bold">Price (RM)</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label fw-bold">Type</label><input type="text" name="product_type" class="form-control" value="physical" required></div>
                            <div class="col-md-6"><label class="form-label fw-bold">Stock Quantity</label><input type="number" name="stock_quantity" class="form-control" required></div>
                            <div class="col-12"><label class="form-label fw-bold text-primary">Upload Image</label><input type="file" name="image_file" class="form-control" accept="image/*" required></div>
                            <div class="col-12"><label class="form-label fw-bold">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn text-white fw-bold px-4" style="background-color: #8e44ad;">Save Product</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editProductModal">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">Edit Product Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="admin_products.php" method="POST" enctype="multipart/form-data" class="confirm-form" data-confirm="save modifications">
                    <div class="modal-body p-4">
                        <input type="hidden" name="action" value="edit_product">
                        <input type="hidden" name="id" id="edit_id">
                        <input type="hidden" name="existing_image" id="edit_existing_image">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label fw-bold">Name</label><input type="text" name="name" id="edit_name" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label fw-bold">Price</label><input type="number" step="0.01" name="price" id="edit_price" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label fw-bold">Type</label><input type="text" name="product_type" id="edit_type" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label fw-bold">Stock</label><input type="number" name="stock_quantity" id="edit_stock" class="form-control" required></div>
                            <div class="col-12"><label class="form-label fw-bold text-primary">Replace Image (Optional)</label><input type="file" name="image_file" class="form-control" accept="image/*"></div>
                            <div class="col-12"><label class="form-label fw-bold">Description</label><textarea name="description" id="edit_desc" class="form-control" rows="3"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary fw-bold px-4">Update Product</button></div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('selectAll').addEventListener('change', function() {
            document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
        });

        function submitToggleStatus(id) {
            document.getElementById('singleActionType').value = 'toggle_status';
            document.getElementById('singleActionId').value = id;
            document.getElementById('singleActionForm').submit();
        }

        function submitDeleteSingle(id) {
            Swal.fire({
                title: 'Confirm Operation', text: 'Are you sure you want to permanently delete this item?', icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#8e44ad', cancelButtonColor: '#333',
                confirmButtonText: 'Yes, proceed'
            }).then((result) => { 
                if (result.isConfirmed) {
                    document.getElementById('singleActionType').value = 'delete_product';
                    document.getElementById('singleActionId').value = id;
                    document.getElementById('singleActionForm').submit();
                }
            });
        }

        function openEditModal(p) {
            document.getElementById('edit_id').value = p.id;
            document.getElementById('edit_name').value = p.name;
            document.getElementById('edit_price').value = p.price;
            document.getElementById('edit_type').value = p.product_type;
            document.getElementById('edit_stock').value = p.stock_quantity;
            document.getElementById('edit_desc').value = p.description;
            document.getElementById('edit_existing_image').value = p.image_url;
            new bootstrap.Modal(document.getElementById('editProductModal')).show();
        }
        
        document.querySelectorAll('.confirm-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const confirmMsg = this.getAttribute('data-confirm');
                Swal.fire({
                    title: 'Confirm Operation', text: `Are you sure you want to ${confirmMsg}?`, icon: 'warning',
                    showCancelButton: true, confirmButtonColor: '#8e44ad', cancelButtonColor: '#333',
                    confirmButtonText: 'Yes, proceed'
                }).then((result) => { if (result.isConfirmed) this.submit(); });
            });
        });
    </script>
</body>
</html>
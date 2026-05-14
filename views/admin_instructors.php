<?php
//Author : Lim Jun Jie
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
require_once '../models/ClassDataFacade.php';
$instructors = ClassDataFacade::getAllInstructorsAPI();

$alert = $_SESSION['admin_alert'] ?? null; unset($_SESSION['admin_alert']);
$core_specialties = ['Yoga', 'HIIT', 'Zumba', 'Strength', 'Cardio', 'Pilates', 'Dance'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Instructors - GoGym Admin</title>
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
        .spec-badge { background-color: #e0d4f5; color: #8e44ad; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; margin-right: 4px; display: inline-block; margin-bottom: 4px; }
    </style>
</head>
<body>
    <?php if ($alert): ?>
        <script> document.addEventListener('DOMContentLoaded', () => Swal.fire({icon: '<?= $alert['status'] ?>', title: '<?= addslashes($alert['title']) ?>', text: '<?= addslashes($alert['message']) ?>', confirmButtonColor: '#8e44ad'})); </script>
    <?php endif; ?>

    <div class="sidebar">
        <div class="sidebar-brand">GO<span style="color:#8e44ad;">GYM</span> ADMIN</div>
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link" href="admin_products.php"><i class="bi bi-box-seam-fill me-2"></i> Manage Products</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_orders.php"><i class="bi bi-cart-check-fill me-2"></i> Manage Orders</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_classes.php"><i class="bi bi-tags-fill me-2"></i> Manage Classes</a></li>
            <li class="nav-item"><a class="nav-link active" href="admin_instructors.php"><i class="bi bi-person-badge-fill me-2"></i> Instructors</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_schedules.php"><i class="bi bi-calendar-week-fill me-2"></i> Schedules</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_pt.php"><i class="bi bi-person-vcard-fill me-2"></i> PT Management</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_events.php"><i class="bi bi-calendar-heart-fill"></i> Manage Events</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_billing.php"><i class="bi bi-cash-coin me-2"></i> Financial Reports</a></li>
            <li class="nav-item" style="margin-top: auto; position: absolute; bottom: 30px; width: 100%;"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center bg-white p-4 rounded shadow-sm mb-4">
            <h4 class="m-0 fw-bold">Instructors Directory</h4>
            <div class="text-muted fw-bold"><i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
        </div>

        <div class="card">
            <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 fw-bold">All Instructors</h5>
                <button class="btn btn-sm text-white fw-bold px-3" style="background-color: #8e44ad;" data-bs-toggle="modal" data-bs-target="#addInsModal"><i class="bi bi-plus-lg me-1"></i> Add Instructor</button>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="bg-light"><tr><th class="ps-4">Name</th><th>Specialties</th><th class="text-end pe-4">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($instructors as $i): 
                            $specs = explode(', ', $i['specialty']);
                        ?>
                            <tr>
                                <td class="ps-4 fw-bold"><i class="bi bi-person-badge text-muted me-2"></i> Coach <?= htmlspecialchars($i['name']) ?></td>
                                <td>
                                    <?php foreach($specs as $s) echo "<span class='spec-badge'>".htmlspecialchars($s)."</span>"; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-primary rounded-circle me-1" onclick="openEditModal(<?= $i['id'] ?>, '<?= htmlspecialchars(addslashes($i['name'])) ?>', '<?= htmlspecialchars(addslashes($i['specialty'])) ?>')"><i class="bi bi-pencil-square"></i></button>
                                    <form action="../controllers/AdminClassController.php" method="POST" class="d-inline confirm-form" data-confirm="permanently delete this instructor">
                                        <!-- 🛡️ CSRF -->
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="action" value="delete_instructor"><input type="hidden" name="id" value="<?= $i['id'] ?>"><input type="hidden" name="redirect" value="../views/admin_instructors.php">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"><i class="bi bi-trash3-fill"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addInsModal"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header text-white" style="background-color: #8e44ad;"><h5 class="modal-title fw-bold">Add Instructor</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form action="../controllers/AdminClassController.php" method="POST" class="confirm-form" data-confirm="add this new instructor"><div class="modal-body">
            <!-- 🛡️ CSRF -->
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="add_instructor"><input type="hidden" name="redirect" value="../views/admin_instructors.php">
            <div class="mb-3"><label class="form-label fw-bold">Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control bg-light" required></div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Specialties <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <?php foreach($core_specialties as $spec): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="specialties[]" value="<?= $spec ?>" id="add_spec_<?= $spec ?>">
                            <label class="form-check-label" for="add_spec_<?= $spec ?>"><?= $spec ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <input type="text" name="custom_specialty" class="form-control bg-light text-sm" placeholder="+ Add other specialties (comma separated, e.g. Boxing, Core)">
            </div>
        </div><div class="modal-footer"><button type="submit" class="btn text-white fw-bold w-100" style="background-color: #8e44ad;">Save Instructor</button></div></form>
    </div></div></div>

    <div class="modal fade" id="editInsModal"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header bg-primary text-white"><h5 class="modal-title fw-bold">Edit Instructor</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form action="../controllers/AdminClassController.php" method="POST" class="confirm-form" data-confirm="update this instructor's details"><div class="modal-body">
            <!-- 🛡️ CSRF -->
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="edit_instructor"><input type="hidden" name="id" id="edit_id"><input type="hidden" name="redirect" value="../views/admin_instructors.php">
            <div class="mb-3"><label class="form-label fw-bold">Name <span class="text-danger">*</span></label><input type="text" name="name" id="edit_name" class="form-control bg-light" required></div>
            
            <div class="mb-3">
                <label class="form-label fw-bold">Specialties <span class="text-danger">*</span></label>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <?php foreach($core_specialties as $spec): ?>
                        <div class="form-check">
                            <input class="form-check-input edit-spec-check" type="checkbox" name="specialties[]" value="<?= $spec ?>">
                            <label class="form-check-label"><?= $spec ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <input type="text" name="custom_specialty" id="edit_custom_spec" class="form-control bg-light text-sm" placeholder="+ Add other specialties">
            </div>
        </div><div class="modal-footer"><button type="submit" class="btn btn-primary fw-bold w-100">Update Instructor</button></div></form>
    </div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openEditModal(id, name, specString) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.querySelectorAll('.edit-spec-check').forEach(cb => cb.checked = false);
            const specs = specString.split(', ');
            let customSpecs = [];
            specs.forEach(s => {
                let checkbox = document.querySelector(`.edit-spec-check[value="${s}"]`);
                if (checkbox) checkbox.checked = true;
                else customSpecs.push(s);
            });
            document.getElementById('edit_custom_spec').value = customSpecs.join(', ');
            new bootstrap.Modal(document.getElementById('editInsModal')).show();
        }
        document.querySelectorAll('.confirm-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const confirmMsg = this.getAttribute('data-confirm');
                Swal.fire({
                    title: 'Confirm Action', text: `Are you sure you want to ${confirmMsg}?`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#8e44ad', cancelButtonColor: '#333', confirmButtonText: 'Yes, proceed', background: '#1a1a1a', color: '#fff'
                }).then((result) => { if (result.isConfirmed) this.submit(); });
            });
        });
    </script>
</body>
</html>
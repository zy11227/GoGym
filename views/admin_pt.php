<?php
// GoGym/views/admin_pt.php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }

// 🛡️ [Secure Coding] 生成 CSRF Token 保持后台安全一致性
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

require_once '../config/Database.php';
// [修复点] 引入你全新的 Facade
require_once '../models/ClassDataFacade.php';

$db = Database::getInstance();
// [修复点] 使用 Facade 完美获取教练名单
$instructors = ClassDataFacade::getAllInstructorsAPI();

// Fetch Trainer Availabilities
$availabilities = $db->query("
    SELECT ta.*, i.name as instructor_name 
    FROM trainer_availability ta 
    JOIN instructors i ON ta.instructor_id = i.id 
    ORDER BY FIELD(ta.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), ta.start_time
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Booked Sessions
$sessions = $db->query("
    SELECT pts.*, i.name as instructor_name, m.name as member_name, m.email 
    FROM personal_training_sessions pts 
    JOIN instructors i ON pts.instructor_id = i.id 
    JOIN members m ON pts.member_id = m.id 
    ORDER BY pts.session_date DESC, pts.start_time DESC
")->fetchAll(PDO::FETCH_ASSOC);

$alert = $_SESSION['admin_alert'] ?? null; unset($_SESSION['admin_alert']);

// Generate Time Options
$timeOptions = '';
for ($h = 7; $h <= 22; $h++) {
    $timeVal = sprintf("%02d:00:00", $h);
    $timeDisplay = date('h:i A', strtotime($timeVal));
    $timeOptions .= "<option value='{$timeVal}'>{$timeDisplay}</option>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PT Management - GoGym Admin</title>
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
            <li class="nav-item"><a class="nav-link" href="admin_instructors.php"><i class="bi bi-person-badge-fill me-2"></i> Instructors</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_schedules.php"><i class="bi bi-calendar-week-fill me-2"></i> Schedules</a></li>
            <li class="nav-item"><a class="nav-link active" href="admin_pt.php"><i class="bi bi-person-vcard-fill me-2"></i> PT Management</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_events.php"><i class="bi bi-calendar-heart-fill"></i> Manage Events</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_billing.php"><i class="bi bi-cash-coin me-2"></i> Financial Reports</a></li>
            <li class="nav-item" style="margin-top: auto; position: absolute; bottom: 30px; width: 100%;"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center bg-white p-4 rounded shadow-sm mb-4">
            <h4 class="m-0 fw-bold">1-on-1 Training Management</h4>
            <div class="text-muted fw-bold"><i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
        </div>

        <div class="card mb-5">
            <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 fw-bold">Trainer Working Hours (Generates Slots)</h5>
                <button class="btn btn-sm text-white fw-bold px-3" style="background-color: #8e44ad;" data-bs-toggle="modal" data-bs-target="#addHoursModal"><i class="bi bi-plus-lg me-1"></i> Add Shift</button>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="bg-light"><tr><th class="ps-4">Instructor</th><th>Day of Week</th><th>Shift Time</th><th class="text-end pe-4">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($availabilities as $av): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><i class="bi bi-person-badge text-muted me-2"></i>Coach <?= htmlspecialchars($av['instructor_name']) ?></td>
                                <td><span class="badge bg-secondary"><?= $av['day_of_week'] ?></span></td>
                                <td><?= date('h:i A', strtotime($av['start_time'])) ?> - <?= date('h:i A', strtotime($av['end_time'])) ?></td>
                                <td class="text-end pe-4">
                                    <form action="../controllers/AdminPTController.php" method="POST" class="d-inline confirm-form" data-confirm="delete this working shift">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="action" value="delete_availability"><input type="hidden" name="id" value="<?= $av['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"><i class="bi bi-trash3-fill"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if(empty($availabilities)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No working hours set. Members cannot book sessions.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white p-3">
                <h5 class="m-0 fw-bold">Member Booked Sessions</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="bg-light"><tr><th class="ps-4">Member</th><th>Trainer</th><th>Date & Time</th><th>Status</th><th class="text-end pe-4">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($sessions as $s): ?>
                            <tr>
                                <td class="ps-4 fw-bold">
                                    <?= htmlspecialchars($s['member_name']) ?><br>
                                    <small class="text-muted fw-normal"><?= htmlspecialchars($s['email']) ?></small>
                                </td>
                                <td class="align-middle">Coach <?= htmlspecialchars($s['instructor_name']) ?></td>
                                <td class="align-middle">
                                    <?= date('d M Y', strtotime($s['session_date'])) ?><br>
                                    <small class="text-muted"><?= date('h:i A', strtotime($s['start_time'])) ?> - <?= date('h:i A', strtotime($s['end_time'])) ?></small>
                                </td>
                                <td class="align-middle">
                                    <?php
                                        $badgeClass = 'bg-success';
                                        if ($s['session_status'] === 'Cancelled') $badgeClass = 'bg-danger';
                                        if ($s['session_status'] === 'Completed') $badgeClass = 'bg-primary';
                                        if ($s['session_status'] === 'Pending Cancellation' || $s['session_status'] === 'Pending Payment') $badgeClass = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= $s['session_status'] ?></span>
                                </td>
                                <td class="text-end pe-4 align-middle">
                                    <?php if ($s['session_status'] === 'Pending Cancellation'): ?>
                                        <div class="d-flex justify-content-end gap-2">
                                            <form action="../controllers/AdminPTController.php" method="POST" class="d-inline confirm-form" data-confirm="approve this cancellation and process refunds">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="action" value="approve_cancel">
                                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success fw-bold">Approve</button>
                                            </form>
                                            <form action="../controllers/AdminPTController.php" method="POST" class="d-inline confirm-form" data-confirm="reject this cancellation request and keep the session scheduled">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="action" value="reject_cancel">
                                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger fw-bold">Reject</button>
                                            </form>
                                        </div>
                                        
                                    <?php elseif ($s['session_status'] === 'Scheduled'): ?>
                                        <div class="d-flex justify-content-end gap-2">
                                            <form action="../controllers/AdminPTController.php" method="POST" class="d-inline confirm-form" data-confirm="mark this session as completed">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="action" value="complete_session">
                                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-primary" title="Mark Completed"><i class="bi bi-check2-all"></i></button>
                                            </form>
                                            
                                            <form action="../controllers/AdminPTController.php" method="POST" class="d-inline confirm-form" data-confirm="cancel this member's session">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="action" value="cancel_session"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addHoursModal"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header text-white" style="background-color: #8e44ad;"><h5 class="modal-title fw-bold">Add Trainer Shift</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form action="../controllers/AdminPTController.php" method="POST" class="confirm-form" data-confirm="save these working hours"><div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="add_availability">
            <div class="mb-3"><label class="form-label fw-bold">Instructor</label>
                <select name="instructor_id" class="form-select bg-light border-0" required>
                    <option value="">Select Instructor...</option>
                    <?php foreach($instructors as $i) echo "<option value='{$i['id']}'>Coach " . htmlspecialchars($i['name']) . "</option>"; ?>
                </select>
            </div>
            <div class="mb-3"><label class="form-label fw-bold">Day of Week</label>
                <select name="day_of_week" class="form-select bg-light border-0" required>
                    <option value="Monday">Monday</option><option value="Tuesday">Tuesday</option><option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option><option value="Friday">Friday</option><option value="Saturday">Saturday</option><option value="Sunday">Sunday</option>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-6"><label class="form-label fw-bold">Start Time</label><select name="start_time" class="form-select bg-light border-0" required><?= $timeOptions ?></select></div>
                <div class="col-6"><label class="form-label fw-bold">End Time</label><select name="end_time" class="form-select bg-light border-0" required><?= $timeOptions ?></select></div>
            </div>
        </div><div class="modal-footer"><button type="submit" class="btn text-white fw-bold w-100" style="background-color: #8e44ad;">Save Shift</button></div></form>
    </div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.confirm-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const confirmMsg = this.getAttribute('data-confirm');
                Swal.fire({
                    title: 'Confirm Action', text: `Are you sure you want to ${confirmMsg}?`, icon: 'warning',
                    showCancelButton: true, confirmButtonColor: '#8e44ad', cancelButtonColor: '#333',
                    confirmButtonText: 'Yes, proceed', background: '#1a1a1a', color: '#fff'
                }).then((result) => { if (result.isConfirmed) this.submit(); });
            });
        });
    </script>
</body>
</html>
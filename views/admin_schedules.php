<?php
//Author : Lim Jun Jie
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: login.php"); exit; }
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
require_once '../models/ClassDataFacade.php';

$schedules = ClassDataFacade::getAllSchedulesAPI();
$classes = ClassDataFacade::getAllClassesAPI(); 
$instructors = ClassDataFacade::getAllInstructorsAPI();

$timeOptions = '';
for ($h = 7; $h <= 22; $h++) {
    foreach (['00', '15', '30', '45'] as $m) {
        if ($h == 22 && $m != '00') continue;
        $timeVal = sprintf("%02d:%s", $h, $m);
        $timeDisplay = date('h:i A', strtotime($timeVal));
        $timeOptions .= "<option value='{$timeVal}'>{$timeDisplay}</option>";
    }
}

$alert = $_SESSION['admin_alert'] ?? null; unset($_SESSION['admin_alert']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Schedules - GoGym Admin</title>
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
        .filter-section select { border-radius: 8px; font-weight: 600; color: #495057; }
        .filter-section select:focus { border-color: #8e44ad; box-shadow: 0 0 0 0.25rem rgba(142, 68, 173, 0.25); }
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
            <li class="nav-item"><a class="nav-link active" href="admin_schedules.php"><i class="bi bi-calendar-week-fill me-2"></i> Schedules</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_pt.php"><i class="bi bi-person-vcard-fill me-2"></i> PT Management</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_events.php"><i class="bi bi-calendar-heart-fill"></i> Manage Events</a></li>
            <li class="nav-item"><a class="nav-link" href="admin_billing.php"><i class="bi bi-cash-coin me-2"></i> Financial Reports</a></li>
            <li class="nav-item" style="margin-top: auto; position: absolute; bottom: 30px; width: 100%;"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center bg-white p-4 rounded shadow-sm mb-4">
            <h4 class="m-0 fw-bold">Weekly Timeline</h4>
            <div class="text-muted fw-bold"><i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></div>
        </div>

        <div class="filter-section bg-white p-4 rounded shadow-sm mb-4">
            <h6 class="fw-bold mb-3" style="color: #8e44ad;"><i class="bi bi-funnel-fill me-1"></i>Filter</h6>
            <div class="row g-3">
                <div class="col-md-4">
                    <select id="filterDay" class="form-select bg-light border-0" onchange="applyFilters()">
                        <option value="ALL">All Days</option>
                        <option value="MON">Monday</option><option value="TUE">Tuesday</option>
                        <option value="WED">Wednesday</option><option value="THU">Thursday</option>
                        <option value="FRI">Friday</option><option value="SAT">Saturday</option><option value="SUN">Sunday</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <select id="filterClass" class="form-select bg-light border-0" onchange="applyFilters()">
                        <option value="ALL">All Class Types</option>
                        <?php foreach($classes as $c) echo "<option value='{$c['id']}'>" . htmlspecialchars($c['name']) . "</option>"; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <select id="filterInstructor" class="form-select bg-light border-0" onchange="applyFilters()">
                        <option value="ALL">All Instructors</option>
                        <?php foreach($instructors as $i) echo "<option value='{$i['id']}'>Coach " . htmlspecialchars($i['name']) . "</option>"; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 fw-bold">Session Directory</h5>
                <button class="btn btn-sm text-white fw-bold px-3" style="background-color: #8e44ad;" data-bs-toggle="modal" data-bs-target="#addScheduleModal"><i class="bi bi-plus-lg me-1"></i> Add Session</button>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="bg-light"><tr><th class="ps-4">Day</th><th>Start Time & Duration</th><th>Class Details</th><th>Instructor</th><th class="text-end pe-4">Action</th></tr></thead>
                    <tbody id="scheduleTableBody">
                        <?php foreach ($schedules as $s): 
                            $duration_mins = round(abs(strtotime($s['end_time']) - strtotime($s['start_time'])) / 60);
                        ?>
                            <tr class="schedule-row" data-day="<?= $s['day_of_week'] ?>" data-class="<?= $s['class_id'] ?>" data-instructor="<?= $s['instructor_id'] ?>">
                                <td class="ps-4"><span class="badge bg-info text-dark"><?= $s['day_of_week'] ?></span></td>
                                <td>
                                    <div class="fw-bold fs-6"><?= date('h:i A', strtotime($s['start_time'])) ?></div>
                                    <small class="text-muted fw-bold"><i class="bi bi-stopwatch me-1"></i><?= $duration_mins ?> Mins</small>
                                </td>
                                <td><div class="fw-bold text-dark"><?= htmlspecialchars($s['class_name']) ?></div><small class="text-muted"><?= htmlspecialchars($s['category']) ?></small></td>
                                <td><i class="bi bi-person-badge text-muted me-1"></i> Coach <?= htmlspecialchars($s['instructor_name']) ?></td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-primary rounded-circle me-1" onclick="openEditModal(<?= $s['id'] ?>, <?= $s['class_id'] ?>, <?= $s['instructor_id'] ?>, '<?= $s['day_of_week'] ?>', '<?= substr($s['start_time'],0,5) ?>', <?= $duration_mins ?>)"><i class="bi bi-pencil-square"></i></button>
                                    <form action="../controllers/AdminClassController.php" method="POST" class="d-inline confirm-form" data-confirm="permanently delete this schedule">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="action" value="delete_schedule"><input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="redirect" value="../views/admin_schedules.php">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"><i class="bi bi-trash3-fill"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noDataRow" class="<?= empty($schedules) ? '' : 'd-none' ?>">
                            <td colspan="5" class="text-center py-5 text-muted fw-bold"><i class="bi bi-calendar-x fs-2 d-block mb-2"></i> No sessions found matching your filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addScheduleModal"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header text-white" style="background-color: #8e44ad;"><h5 class="modal-title fw-bold">Schedule Session</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form action="../controllers/AdminClassController.php" method="POST" class="confirm-form" data-confirm="publish this new schedule session"><div class="modal-body">
            <!-- 🛡️ CSRF -->
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="add_schedule"><input type="hidden" name="redirect" value="../views/admin_schedules.php">
            
            <div class="mb-3"><label class="form-label fw-bold text-secondary">Class Type <span class="text-danger">*</span></label>
                <select name="class_id" id="add_class_id" class="form-select bg-light border-0" onchange="syncInstructors('add')" required>
                    <option value="">Select a class...</option>
                    <?php foreach($classes as $c) echo "<option value='{$c['id']}' data-category='".htmlspecialchars($c['category'])."'>{$c['name']} ({$c['category']})</option>"; ?>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-6"><label class="form-label fw-bold text-secondary">Instructor <span class="text-danger">*</span></label>
                    <select name="instructor_id" id="add_inst_id" class="form-select bg-light border-0" required disabled>
                        <option value="">Pick class first...</option>
                        <?php foreach($instructors as $i) echo "<option value='{$i['id']}' data-specialty='".htmlspecialchars($i['specialty'])."'>Coach {$i['name']}</option>"; ?>
                    </select>
                </div>
                <div class="col-6"><label class="form-label fw-bold text-secondary">Day <span class="text-danger">*</span></label>
                    <select name="day" class="form-select bg-light border-0" required><option value="MON">Monday</option><option value="TUE">Tuesday</option><option value="WED">Wednesday</option><option value="THU">Thursday</option><option value="FRI">Friday</option><option value="SAT">Saturday</option><option value="SUN">Sunday</option></select>
                </div>
            </div>
            <div class="row">
                <div class="col-6">
                    <label class="form-label fw-bold text-secondary">Start Time <span class="text-danger">*</span></label>
                    <select name="start_time" class="form-select bg-light border-0" required>
                        <option value="">Select time...</option>
                        <?= $timeOptions ?>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold text-secondary">Duration <span class="text-danger">*</span></label>
                    <select name="duration" class="form-select bg-light border-0" required>
                        <option value="30">30 Minutes</option><option value="60" selected>1 Hour</option><option value="90">1.5 Hours</option>
                        <option value="120">2 Hours</option><option value="150">2.5 Hours</option><option value="180">3 Hours</option>
                    </select>
                </div>
            </div>
        </div><div class="modal-footer"><button type="submit" class="btn text-white fw-bold w-100" style="background-color: #8e44ad;">Publish Schedule</button></div></form>
    </div></div></div>

    <div class="modal fade" id="editScheduleModal"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header bg-primary text-white"><h5 class="modal-title fw-bold">Edit Session</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <form action="../controllers/AdminClassController.php" method="POST" class="confirm-form" data-confirm="update this schedule details"><div class="modal-body">
            <!-- 🛡️ CSRF -->
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="edit_schedule"><input type="hidden" name="id" id="edit_id"><input type="hidden" name="redirect" value="../views/admin_schedules.php">
            
            <div class="mb-3"><label class="form-label fw-bold text-secondary">Class Type <span class="text-danger">*</span></label>
                <select name="class_id" id="edit_class_id" class="form-select bg-light border-0" onchange="syncInstructors('edit')" required>
                    <option value="">Select a class...</option>
                    <?php foreach($classes as $c) echo "<option value='{$c['id']}' data-category='".htmlspecialchars($c['category'])."'>{$c['name']} ({$c['category']})</option>"; ?>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-6"><label class="form-label fw-bold text-secondary">Instructor <span class="text-danger">*</span></label>
                    <select name="instructor_id" id="edit_inst_id" class="form-select bg-light border-0" required>
                        <option value="">Pick class first...</option>
                        <?php foreach($instructors as $i) echo "<option value='{$i['id']}' data-specialty='".htmlspecialchars($i['specialty'])."'>Coach {$i['name']}</option>"; ?>
                    </select>
                </div>
                <div class="col-6"><label class="form-label fw-bold text-secondary">Day <span class="text-danger">*</span></label>
                    <select name="day" id="edit_day" class="form-select bg-light border-0" required><option value="MON">Mon</option><option value="TUE">Tue</option><option value="WED">Wed</option><option value="THU">Thu</option><option value="FRI">Fri</option><option value="SAT">Sat</option><option value="SUN">Sun</option></select>
                </div>
            </div>
            <div class="row">
                <div class="col-6">
                    <label class="form-label fw-bold text-secondary">Start Time <span class="text-danger">*</span></label>
                    <select name="start_time" id="edit_start" class="form-select bg-light border-0" required>
                        <?= $timeOptions ?>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label fw-bold text-secondary">Duration <span class="text-danger">*</span></label>
                    <select name="duration" id="edit_duration" class="form-select bg-light border-0" required>
                        <option value="30">30 Minutes</option><option value="60">1 Hour</option><option value="90">1.5 Hours</option>
                        <option value="120">2 Hours</option><option value="150">2.5 Hours</option><option value="180">3 Hours</option>
                    </select>
                </div>
            </div>
        </div><div class="modal-footer"><button type="submit" class="btn btn-primary fw-bold w-100">Update Session</button></div></form>
    </div></div></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function syncInstructors(formType, preserveSelection = false) {
            const classSelect = document.getElementById(formType + '_class_id');
            const instSelect = document.getElementById(formType + '_inst_id');
            if (classSelect.selectedIndex <= 0) {
                instSelect.disabled = true;
                instSelect.innerHTML = '<option value="">Pick class first...</option>';
                return;
            }
            const selectedCat = classSelect.options[classSelect.selectedIndex].getAttribute('data-category');
            instSelect.disabled = false;
            let hasMatch = false;
            Array.from(instSelect.options).forEach(opt => {
                if (opt.value === "") { opt.text = "Select matching instructor..."; return; }
                const instructorSpecs = opt.getAttribute('data-specialty').split(', ');
                if (instructorSpecs.includes(selectedCat)) {
                    opt.style.display = ''; opt.disabled = false; hasMatch = true;
                } else {
                    opt.style.display = 'none'; opt.disabled = true;
                }
            });
            if (!preserveSelection) instSelect.value = ''; 
        }

        function openEditModal(id, cId, iId, day, start, duration) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_class_id').value = cId;
            document.getElementById('edit_day').value = day;
            document.getElementById('edit_start').value = start;
            document.getElementById('edit_duration').value = duration;
            syncInstructors('edit', true);
            document.getElementById('edit_inst_id').value = iId;
            new bootstrap.Modal(document.getElementById('editScheduleModal')).show();
        }

        function applyFilters() {
            const fDay = document.getElementById('filterDay').value;
            const fClass = document.getElementById('filterClass').value;
            const fInst = document.getElementById('filterInstructor').value;
            const rows = document.querySelectorAll('.schedule-row');
            let visibleCount = 0;
            rows.forEach(row => {
                const rDay = row.getAttribute('data-day');
                const rClass = row.getAttribute('data-class');
                const rInst = row.getAttribute('data-instructor');
                if ((fDay === 'ALL' || fDay === rDay) && (fClass === 'ALL' || fClass === rClass) && (fInst === 'ALL' || fInst === rInst)) {
                    row.classList.remove('d-none'); visibleCount++;
                } else { row.classList.add('d-none'); }
            });
            document.getElementById('noDataRow').classList.toggle('d-none', visibleCount !== 0);
        }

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
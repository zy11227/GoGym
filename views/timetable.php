<?php
//Author : Lim Jun Jie
date_default_timezone_set('Asia/Kuala_Lumpur');
session_start();

if (!isset($_SESSION['member_id'])) {
    $_SESSION['errors']['general'] = "Access Denied. Please login to view and book classes.";
    header("Location: login.php?redirect=timetable.php");
    exit;
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
require_once '../models/ClassDataFacade.php';
$club_id = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 1;
$member_id = $_SESSION['member_id'];
$weeklySchedules = ClassDataFacade::getWeeklySchedulesAPI($club_id, $member_id);

$alert = $_SESSION['booking_alert'] ?? null;
unset($_SESSION['booking_alert']); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Class Timetable</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body { display: flex; flex-direction: column; min-height: 100vh; background-color: #0a0a0a; color: #ffffff; font-family: 'Montserrat', sans-serif; margin: 0; }
        .timetable-hero { padding: 100px 0 60px 0; text-align: center; background: linear-gradient(rgba(10, 10, 10, 0.75), rgba(10, 10, 10, 0.95)), url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop'); background-size: cover; background-position: center; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .timetable-hero h1 { font-weight: 900; font-style: italic; text-transform: uppercase; font-size: 3.8rem; letter-spacing: -2px; text-shadow: 2px 2px 10px rgba(0,0,0,0.5); }
        .timetable-hero span { color: #8e44ad; }
        .main-content { flex: 1; padding-bottom: 80px; padding-top: 40px; }
        
        .day-picker { display: flex; justify-content: center; gap: 12px; margin-bottom: 25px; flex-wrap: wrap; }
        .day-btn { background: #111; border: 1px solid #333; color: #fff; padding: 12px 25px; font-weight: 900; font-style: italic; text-transform: uppercase; transition: 0.3s; cursor: pointer; border-radius: 10px; text-align: center; min-width: 110px; }
        .day-btn span.day { display: block; font-size: 1.1rem; }
        .day-btn span.date { display: block; font-size: 0.8rem; color: #8e44ad; font-weight: 700; font-style: normal; margin-top: 5px; letter-spacing: 1px; }
        .day-btn:hover, .day-btn.active { border-color: #b829e3; background-color: rgba(142, 68, 173, 0.15); box-shadow: 0 0 20px rgba(142, 68, 173, 0.4); transform: translateY(-3px); }
        .day-btn.active span.day { color: #b829e3; }
        .day-btn.active span.date { color: #fff; }

        .category-picker { display: flex; justify-content: center; gap: 10px; margin-bottom: 40px; flex-wrap: wrap; }
        .cat-btn { background: transparent; border: 1px solid rgba(255,255,255,0.2); color: #aaa; padding: 6px 18px; font-weight: 700; text-transform: uppercase; font-size: 0.75rem; border-radius: 50px; transition: 0.3s; cursor: pointer; }
        .cat-btn:hover, .cat-btn.active { background: #8e44ad; color: #fff; border-color: #8e44ad; box-shadow: 0 3px 10px rgba(142, 68, 173, 0.3); }
        
        .table-container { background-color: #111; border: 1px solid #333; padding: 25px; border-radius: 15px; }
        .table { color: white !important; margin-bottom: 0; }
        .table thead th { border-bottom: 2px solid #8e44ad; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; padding: 20px; color: rgba(255,255,255,0.7); }
        .table tbody td { padding: 25px 20px; border-bottom: 1px solid #222; vertical-align: middle; }
        
        .class-name { font-weight: 900; font-style: italic; text-transform: uppercase; font-size: 1.2rem; display: block; color: #fff; }
        .instructor { font-size: 0.85rem; color: rgba(255,255,255,0.5); font-weight: 600; }
        .category-badge { display: inline-block; padding: 3px 8px; background: rgba(142, 68, 173, 0.2); color: #b829e3; border-radius: 4px; font-size: 0.65rem; font-weight: bold; text-transform: uppercase; margin-top: 5px; border: 1px solid rgba(142, 68, 173, 0.4); }
        
        .capacity-bar-bg { background-color: #333; height: 6px; width: 100px; border-radius: 10px; margin-top: 5px; overflow: hidden; }
        .capacity-bar-fill { background-color: #8e44ad; height: 100%; transition: width 0.5s; }
        .capacity-bar-fill.full { background-color: #ff4757; }
        .capacity-bar-fill.waitlist { background-color: #f39c12; }
        .capacity-text { font-size: 0.7rem; color: #aaa; text-transform: uppercase; font-weight: 700; margin-top: 3px; display: block; }
        
        .btn-book { background: linear-gradient(45deg, #8e44ad, #b829e3); border: none; color: white; font-weight: 900; font-style: italic; text-transform: uppercase; padding: 10px 25px; font-size: 0.8rem; border-radius: 50px; transition: 0.3s; cursor: pointer; }
        .btn-book:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(142, 68, 173, 0.4); }
        
        .btn-cancel { background: transparent !important; border: 2px solid #ff4757 !important; color: #ff4757 !important; }
        .btn-cancel:hover { background: #ff4757 !important; color: white !important; box-shadow: 0 5px 15px rgba(255, 71, 87, 0.4) !important; }
        
        .btn-waitlist { background: transparent !important; border: 2px solid #f39c12 !important; color: #f39c12 !important; }
        .btn-waitlist:hover { background: #f39c12 !important; color: white !important; box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4) !important; }
        
        .btn-past { background: #222 !important; color: rgba(255,255,255,0.2) !important; cursor: not-allowed; box-shadow: none !important; transform: none !important; }
        .schedule-row { transition: opacity 0.3s ease; }
    </style>
</head>
<body>
    
    <?php include '../includes/navbar.php'; ?>

    <?php if ($alert): ?>
        <div id="phpAlertData" class="d-none" data-status="<?= htmlspecialchars($alert['status']) ?>" data-title="<?= htmlspecialchars($alert['title']) ?>" data-message="<?= htmlspecialchars($alert['message']) ?>"></div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({ icon: '<?= $alert['status'] ?>', title: '<?= htmlspecialchars($alert['title']) ?>', text: '<?= htmlspecialchars($alert['message']) ?>', confirmButtonText: 'GOT IT', confirmButtonColor: '#8e44ad', background: '#1a1a1a', color: '#fff' });
            });
        </script>
    <?php endif; ?>

    <div class="timetable-hero">
        <div class="container">
            <h1>CLASS <span>TIMETABLE</span></h1>
            <p class="opacity-75 text-uppercase fw-bold mt-2" style="letter-spacing: 1px;">Smart Waitlist Enabled.</p>
        </div>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="day-picker" id="dayPicker">
                <?php
                $firstDate = null;
                $firstFullDate = null;
                foreach ($weeklySchedules as $date => $dayData) {
                    if (!$firstDate) { $firstDate = $date; $firstFullDate = date('l, j F Y', strtotime($date)); }
                    $activeClass = $dayData['is_today'] ? 'active' : '';
                    $dayLabel = $dayData['is_today'] ? 'TODAY' : $dayData['day_abbr'];
                    $fullDateStr = date('l, j F Y', strtotime($date));
                    echo "<button class=\"day-btn $activeClass\" data-targetdate=\"$date\" data-fulldate=\"$fullDateStr\"><span class=\"day\">$dayLabel</span><span class=\"date\">{$dayData['display_date']}</span></button>\n";
                }
                ?>
            </div>

            <div class="category-picker" id="categoryPicker">
                <button class="cat-btn active" data-category="ALL">Show All</button>
                <button class="cat-btn" data-category="HIIT">HIIT</button>
                <button class="cat-btn" data-category="Yoga">Yoga</button>
                <button class="cat-btn" data-category="Zumba">Zumba</button>
                <button class="cat-btn" data-category="Cardio">Cardio</button>
                <button class="cat-btn" data-category="Strength">Strength</button>
            </div>

            <div class="table-container shadow-lg">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2" style="border-bottom: 1px solid #333; flex-wrap: wrap; gap: 15px;">
                    <h4 class="m-0" style="font-weight: 900; font-style: italic; color: #fff; font-size: 1.2rem;">SCHEDULE FOR: <span id="currentViewDate" style="color: #b829e3; text-transform: uppercase;"></span></h4>
                    <a href="profile.php#my-classes" class="btn" style="background: rgba(142, 68, 173, 0.2); color: #b829e3; border: 1px solid #8e44ad; font-weight: 800; text-transform: uppercase; font-size: 0.8rem; border-radius: 50px; padding: 8px 20px; transition: 0.3s;" onmouseover="this.style.background='#8e44ad'; this.style.color='#fff';" onmouseout="this.style.background='rgba(142, 68, 173, 0.2)'; this.style.color='#b829e3';"><i class="bi bi-calendar-check me-2"></i>My Timetable</a>
                </div>

                <div class="table-responsive">
                    <table class="table table-dark">
                        <thead><tr><th style="width: 20%;">Time</th><th style="width: 40%;">Class Details</th><th style="width: 20%;">Capacity</th><th style="width: 20%; text-align: right;">Action</th></tr></thead>
                        <tbody id="timetableBody">
                            <?php 
                            $hasAnyClass = false;
                            foreach ($weeklySchedules as $date => $dayData): 
                                foreach ($dayData['classes'] as $details):
                                    $hasAnyClass = true;
                                    $percentBooked = ($details['current_bookings'] / $details['max_capacity']) * 100;
                                    $barClass = $details['is_full'] ? 'full' : ($percentBooked > 80 ? 'waitlist' : '');
                            ?>
                                    <tr class="schedule-row" data-date="<?= $date ?>" data-category="<?= htmlspecialchars($details['category']) ?>">
                                        <td class="fw-bold fs-5 text-purple" style="color: #b829e3;"><?= $details['display_time'] ?></td>
                                        <td>
                                            <span class="class-name"><?= htmlspecialchars($details['class_name']) ?></span>
                                            <span class="instructor">with <?= htmlspecialchars($details['instructor_name']) ?></span>
                                            <span class="category-badge"><?= htmlspecialchars($details['category']) ?></span>
                                        </td>
                                        <td>
                                            <div class="capacity-bar-bg">
                                                <div class="capacity-bar-fill <?= $barClass ?>" style="width: <?= $percentBooked ?>%;"></div>
                                            </div>
                                            <span class="capacity-text">
                                                <?php if($details['is_full']) echo "<span class='text-warning'><i class='bi bi-fire'></i> FULL</span>"; else echo "{$details['current_bookings']} / {$details['max_capacity']} Booked"; ?>
                                            </span>
                                        </td>
                                        <td align="right">
                                            <form action="../controllers/BookClassController.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                <input type="hidden" name="schedule_id" value="<?= $details['schedule_id'] ?>">
                                                <input type="hidden" name="class_date" value="<?= $details['class_date'] ?>">
                                                <input type="hidden" name="redirect" value="../views/timetable.php">
                                                
                                                <?php if ($details['is_past']): ?>
                                                    <button type="button" class="btn btn-book btn-past" disabled>Session Ended</button>
                                                <?php elseif ($details['has_booked']): ?>
                                                    <button type="submit" name="action" value="cancel" class="btn btn-book btn-cancel">Cancel Spot</button>
                                                <?php elseif ($details['is_waitlisted']): ?>
                                                    <button type="submit" name="action" value="leave_waitlist" class="btn btn-book btn-waitlist">Leave Waitlist</button>
                                                <?php elseif ($details['is_full']): ?>
                                                    <button type="submit" name="action" value="join_waitlist" class="btn btn-book btn-waitlist">Join Waitlist</button>
                                                <?php else: ?>
                                                    <button type="submit" name="action" value="book" class="btn btn-book">Book Spot</button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                    </tr>
                            <?php endforeach; endforeach; 
                            if (!$hasAnyClass): ?><tr><td colspan="4" class="text-center py-5 text-muted fw-bold">No classes scheduled.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                    <div id="noClassMsg" class="text-center py-5 text-muted fw-bold d-none">No classes scheduled for this selection.</div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const dayBtns = document.querySelectorAll('.day-btn');
            const catBtns = document.querySelectorAll('.cat-btn');
            const noClassMsg = document.getElementById('noClassMsg');
            const currentViewDateTitle = document.getElementById('currentViewDate');
            
            let currentTargetDate = '<?= $firstDate ?>';
            let currentCategory = 'ALL';
            
            function filterClasses() {
                let hasVisibleClass = false;
                document.querySelectorAll('.schedule-row').forEach(row => {
                    const rowDate = row.getAttribute('data-date');
                    const rowCategory = row.getAttribute('data-category');
                    if (rowDate === currentTargetDate && (currentCategory === 'ALL' || rowCategory === currentCategory)) {
                        row.classList.remove('d-none'); hasVisibleClass = true;
                    } else { row.classList.add('d-none'); }
                });
                noClassMsg.classList.toggle('d-none', hasVisibleClass);
            }

            currentViewDateTitle.textContent = '<?= $firstFullDate ?>';
            filterClasses();

            dayBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    dayBtns.forEach(b => b.classList.remove('active')); this.classList.add('active');
                    currentTargetDate = this.getAttribute('data-targetdate'); currentViewDateTitle.textContent = this.getAttribute('data-fulldate');
                    filterClasses();
                });
            });

            catBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    catBtns.forEach(b => b.classList.remove('active')); this.classList.add('active');
                    currentCategory = this.getAttribute('data-category'); filterClasses();
                });
            });
            
            document.body.addEventListener('submit', async function(e) {
                const actionUrl = e.target.getAttribute('action');
                if (e.target.tagName === 'FORM' && actionUrl && actionUrl.includes('BookClassController.php')) {
                    e.preventDefault(); 
                    const form = e.target; const submitBtn = e.submitter; 
                    const originalContent = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
                    submitBtn.disabled = true;
                    
                    const formData = new FormData(form);
                    if (submitBtn.name) formData.append(submitBtn.name, submitBtn.value);

                    try {
                        const response = await fetch(actionUrl, { method: 'POST', body: formData, credentials: 'same-origin' });
                        if (!response.ok) throw new Error(`Server returned status: ${response.status}`);
                        const html = await response.text();
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        
                        const newTableBody = doc.getElementById('timetableBody');
                        if (!newTableBody) throw new Error("Session expired. Please refresh.");
                        
                        document.getElementById('timetableBody').innerHTML = newTableBody.innerHTML;
                        
                        const alertData = doc.getElementById('phpAlertData');
                        if (alertData) {
                            Swal.fire({ icon: alertData.getAttribute('data-status'), title: alertData.getAttribute('data-title'), text: alertData.getAttribute('data-message'), confirmButtonText: 'GOT IT', confirmButtonColor: '#8e44ad', background: '#1a1a1a', color: '#fff' });
                        }
                        filterClasses();
                    } catch (error) {
                        Swal.fire('Error', 'Action failed.', 'error');
                        if (document.body.contains(submitBtn)) { submitBtn.innerHTML = originalContent; submitBtn.disabled = false; }
                    }
                }
            });
        });
    </script>
</body>
</html>
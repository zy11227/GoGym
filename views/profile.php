<?php
//Author : Chin Sze Ching
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once '../config/Database.php';
require_once '../models/ClassDataFacade.php';
require_once '../models/TrainerService.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$member_id = $_SESSION['member_id'];

try {
    $db = Database::getInstance();

    // Fetch member basic info
    $stmtMember = $db->prepare("SELECT name, email FROM members WHERE id = ?");
    $stmtMember->execute([$member_id]);
    $memberInfo = $stmtMember->fetch(PDO::FETCH_ASSOC);
    if (!$memberInfo)
        die("Error: Member profile not found.");

    $name = $memberInfo['name'] ?? 'Member';
    $email = $memberInfo['email'] ?? '';


    //This supports the queued plan can buy one more plan even have current plan 
    $stmtMs = $db->prepare("
        SELECT mp.plan_name AS membership_plan, ms.status AS membership_status,
               ms.start_date, ms.expiry_date
        FROM memberships ms
        LEFT JOIN membership_plans mp ON ms.plan_id = mp.id
        WHERE ms.member_id = ?
        ORDER BY ms.start_date ASC
    ");
    $stmtMs->execute([$member_id]);
    $userRows = $stmtMs->fetchAll(PDO::FETCH_ASSOC);

    $currentPlan = null;
    $queuedPlan = null;
    $latestExpiredPlan = null;
    $today = date('Y-m-d');

    foreach ($userRows as $row) {
        if (empty($row['membership_plan']))
            continue;

        $start = $row['start_date'] ?? $today;
        $end = $row['expiry_date'] ?? '1970-01-01';
        $st = $row['membership_status'];

        // Active right now
        if ($start <= $today && $end >= $today && $st === 'Active') {
            $currentPlan = $row;
        }
        // Queued — starts in the future
        elseif ($start > $today && in_array($st, ['Active', 'Pending', 'Upcoming'])) {
            $queuedPlan = $row;
        }
        // Expired
        elseif ($end < $today || $st === 'Expired') {
            $latestExpiredPlan = $row;
        }
    }

    // Determine what to display for the "Current Plan" section
    if ($currentPlan) {
        $plan = $currentPlan['membership_plan'];
        $status = $currentPlan['membership_status'];
        $expiry = date('d M Y', strtotime($currentPlan['expiry_date']));
    } elseif ($latestExpiredPlan) {
        $plan = $latestExpiredPlan['membership_plan'];
        $status = 'Expired';
        $expiry = date('d M Y', strtotime($latestExpiredPlan['expiry_date']));
    } else {
        $plan = 'None';
        $status = 'Inactive';
        $expiry = 'N/A';
    }

    if (empty($plan) || $plan === 'None') {
        $display_status = '<span class="badge bg-secondary text-white px-3 py-2 rounded-pill shadow-sm" style="letter-spacing: 1px;">NONE</span>';
        $button_text = 'JOIN MEMBERSHIP &rarr;';
        $button_link = 'membership.php';
    } elseif ($status === 'Inactive' || $status === 'Expired') {
        $display_status = '<span class="badge bg-danger text-white px-3 py-2 rounded-pill shadow-sm" style="letter-spacing: 1px;">EXPIRED</span>';
        $button_text = 'RENEW MEMBERSHIP &rarr;';
        $button_link = 'membership.php';
    } else {
        $display_status = '<span class="badge bg-success text-white px-3 py-2 rounded-pill shadow-sm" style="letter-spacing: 1px;">ACTIVE</span>';
        $button_text = 'VIEW PLANS &rarr;';
        $button_link = 'membership.php';
    }

    $stmtEvents = $db->prepare("
        SELECT e.title, e.event_date, e.description 
        FROM events e
        JOIN event_registrations er ON e.id = er.event_id
        WHERE er.member_id = ?
        ORDER BY e.event_date ASC
    ");
    $stmtEvents->execute([$member_id]);
    $myEvents = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);

    $myClasses = ClassDataFacade::getMemberBookingsAPI($member_id);
    $myWaitlists = ClassDataFacade::getMemberWaitlistsAPI($member_id);
    $pt_sessions = TrainerService::getMemberSessions($member_id);

    $alert = $_SESSION['success'] ?? $_SESSION['booking_alert'] ?? null;
    $alertType = isset($_SESSION['success']) ? 'success' : ($alert['status'] ?? null);
    unset($_SESSION['success'], $_SESSION['booking_alert']);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>My Profile - GoGym</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            body {
                background-image: url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop');
                background-size: cover;
                background-position: center;
                background-attachment: fixed;
                margin: 0;
                padding: 0;
                font-family: 'Montserrat', sans-serif;
            }
            .bg-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(17, 0, 28, 0.85);
                z-index: -1;
            }
            .profile-card {
                border-radius: 15px;
                border: 1px solid #8e44ad;
                background-color: rgba(33, 37, 41, 0.95) !important;
                box-shadow: 0 0 25px rgba(142, 68, 173, 0.4);
            }
            .nav-pills .nav-link {
                color: #fff;
                border: 1px solid #333;
                margin-right: 10px;
                transition: 0.3s;
            }
            .nav-pills .nav-link.active, .nav-pills .show>.nav-link {
                background-color: #8e44ad;
                color: #fff;
                border-color: #8e44ad;
                box-shadow: 0 5px 15px rgba(142, 68, 173, 0.4);
            }
            .nav-pills .nav-link:hover:not(.active) {
                border-color: #8e44ad;
                color: #b829e3;
            }
            /* Queued plan notice box */
            .queued-plan-box {
                background: linear-gradient(135deg, rgba(142,68,173,0.12), rgba(184,41,227,0.06));
                border-left: 4px solid #b829e3;
                border-radius: 10px;
                padding: 16px 20px;
                margin-top: 8px;
                margin-bottom: 20px;
            }
            .queued-plan-box .qp-title {
                font-size: 0.75rem;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 2px;
                color: #b829e3;
                margin-bottom: 8px;
            }
            .queued-plan-box .qp-body {
                font-size: 0.9rem;
                color: rgba(255,255,255,0.8);
                line-height: 1.6;
            }
            .queued-plan-box .qp-body strong {
                color: #ffffff;
            }
        </style>
    </head>
    <body>
        <div class="bg-overlay"></div>
        <?php include '../includes/navbar.php'; ?>

        <?php if ($alert): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    Swal.fire({
                        icon: '<?= $alertType ?>', title: '<?= is_array($alert) ? htmlspecialchars($alert['title']) : "Success" ?>', text: '<?= is_array($alert) ? htmlspecialchars($alert['message']) : htmlspecialchars($alert) ?>', confirmButtonColor: '#8e44ad', background: '#1a1a1a', color: '#fff'
                    });
                });
            </script>
        <?php endif; ?>

        <div class="container" style="position: relative; z-index: 1; margin-top: 60px; margin-bottom: 100px;">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card text-white profile-card">
                        <div class="card-header text-center py-4" style="border-bottom: 1px solid rgba(142, 68, 173, 0.5);">
                            <i class="bi bi-person-circle" style="font-size: 4rem; color: #8e44ad;"></i>
                            <h3 class="mb-0 mt-2 fw-bold text-uppercase" style="letter-spacing: 1px;"><?php echo htmlspecialchars($name); ?></h3>
                        </div>

                        <div class="card-body p-5">
                            <div class="row mb-4 align-items-center">
                                <div class="col-sm-4 fw-bold text-uppercase text-light opacity-75" style="letter-spacing: 1px;">Email</div>
                                <div class="col-sm-8 fs-5"><?php echo htmlspecialchars($email); ?></div>
                            </div>

                            <hr style="border-color: rgba(255, 255, 255, 0.15); margin: 30px 0;">

                            <h5 class="text-uppercase mb-4" style="color: #b829e3; font-weight: 800;">Membership Details</h5>
                            <div class="row mb-3 align-items-center"><div class="col-sm-4 fw-bold text-uppercase text-light opacity-75">Current Plan</div><div class="col-sm-8 fw-bold fs-5 text-white"><?php echo htmlspecialchars($plan); ?></div></div>
                            <div class="row mb-3 align-items-center"><div class="col-sm-4 fw-bold text-uppercase text-light opacity-75">Status</div><div class="col-sm-8"><?= $display_status ?></div></div>
                            <div class="row mb-4 align-items-center"><div class="col-sm-4 fw-bold text-uppercase text-light opacity-75">Expires On</div><div class="col-sm-8 fs-5 fw-bold text-white"><?php echo htmlspecialchars($expiry); ?></div></div>

                            <?php if ($queuedPlan): ?>
                                <div class="queued-plan-box">
                                    <div class="qp-title">
                                        <i class="bi bi-calendar-plus-fill me-2"></i>Upcoming Queued Plan
                                    </div>
                                    <div class="qp-body">
                                        Your new <strong><?= htmlspecialchars($queuedPlan['membership_plan']) ?></strong> plan 
                                        will start after your current plan ends on 
                                        <strong><?= date('d M Y', strtotime($queuedPlan['start_date'])) ?></strong>. 
                                        It will expire on 
                                        <strong><?= date('d M Y', strtotime($queuedPlan['expiry_date'])) ?></strong>.
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="text-center mt-4">
                                <a href="<?= $button_link ?>" class="btn w-100 rounded-pill py-3 fw-bold" style="background-color: #8e44ad; color: white; transition: 0.3s; letter-spacing: 1px;"><?= $button_text ?></a>
                            </div>

                            <hr style="border-color: rgba(255, 255, 255, 0.15); margin: 40px 0;">

                            <h5 class="text-uppercase mb-4" style="color: #b829e3; font-weight: 800;">My Registered Events</h5>
                            <?php if (empty($myEvents)): ?>
                                <div class="text-center p-4" style="background-color: rgba(0,0,0,0.3); border-radius: 10px; border: 1px dashed #555;">
                                    <p class="text-light opacity-75 mb-3">You haven't joined any events yet.</p>
                                    <a href="events.php" class="btn btn-sm btn-outline-light rounded-pill px-4">Browse Upcoming Events</a>
                                </div>
                            <?php else: ?>
                                <div class="list-group">
                                    <?php foreach ($myEvents as $event): ?>
                                        <div class="list-group-item list-group-item-action mb-2" style="background-color: #050505; color: white; border: 1px solid #444; border-radius: 8px;">
                                            <div class="d-flex w-100 justify-content-between align-items-center">
                                                <!-- 更新了这里，直接读取数组值 -->
                                                <h5 class="mb-1" style="font-weight: 700;"><?= htmlspecialchars($event['title']) ?></h5>
                                                <small style="color: #8e44ad; font-weight: bold;"><i class="bi bi-clock"></i> <?= date('l, d M Y - h:i A', strtotime($event['event_date'])) ?></small>
                                            </div>
                                            <p class="mb-1 text-light opacity-75" style="font-size: 0.9rem;"><?= htmlspecialchars($event['description']) ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <hr style="border-color: rgba(255, 255, 255, 0.15); margin: 40px 0;">

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="text-uppercase mb-0" style="color: #b829e3; font-weight: 800;"><i class="bi bi-person-badge me-2"></i>My 1-on-1 Sessions</h5>
                                <a href="personal_trainer.php" class="btn btn-sm rounded-pill fw-bold" style="background-color: #8e44ad; color: white; padding: 6px 18px;">Book New</a>
                            </div>

                            <?php if (empty($pt_sessions)): ?>
                                <div class="text-center p-4" style="background-color: rgba(0,0,0,0.3); border-radius: 10px; border: 1px dashed #555;">
                                    <i class="bi bi-person-x fs-1 text-muted mb-2 d-block"></i>
                                    <p class="text-light opacity-75 mb-0 fw-bold">You haven't booked any personal training sessions yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="list-group">
                                    <?php
                                    foreach ($pt_sessions as $session):
                                        $sessionDate = date('l, d M Y', strtotime($session['session_date']));
                                        $startTime = date('h:i A', strtotime($session['start_time']));
                                        $endTime = date('h:i A', strtotime($session['end_time']));

                                        // Timer & Expiration Logic
                                        $timeElapsed = time() - strtotime($session['created_at'] ?? 'now');
                                        $minutesLeft = floor((900 - $timeElapsed) / 60);
                                        $classHasEnded = strtotime($session['session_date'] . ' ' . $session['end_time']) < time();

                                        $paymentStatusStr = trim(strtoupper(strip_tags($session['payment_status'] ?? 'PENDING')));

                                        $isPaid = (strpos($paymentStatusStr, 'PAID') !== false);
                                        $isCancelled = (strpos($paymentStatusStr, 'CANCEL') !== false || $session['session_status'] === 'Pending Cancellation' || $session['session_status'] === 'Cancelled');

                                        $isVoided = (strpos($paymentStatusStr, 'VOID') !== false || $minutesLeft <= 0 || $classHasEnded);

                                        $showPayButtonAndTimer = (!$isPaid && !$isCancelled && !$isVoided && $session['session_status'] === 'Pending Payment');

                                        $statusClass = match ($session['session_status']) {
                                            'Scheduled' => 'bg-success',
                                            'Pending Payment' => 'bg-warning text-dark',
                                            'Pending Cancellation' => 'bg-info text-dark',
                                            'Cancelled' => 'bg-secondary',
                                            default => 'bg-secondary',
                                        };
                                        ?>
                                        <div class="list-group-item d-flex justify-content-between align-items-center mb-3" style="background-color: #050505; color: white; border: 1px solid #444; border-radius: 8px; padding: 15px;">
                                            <div>
                                                <span class="badge mb-2 me-1 <?= $statusClass ?>">
                                                    <?= $isVoided && !$isPaid ? 'EXPIRED' : strtoupper(htmlspecialchars($session['session_status'])) ?>
                                                </span>
                                                <h5 class="mb-2 mt-1" style="font-weight: 700; text-transform: uppercase;">Coach <?= htmlspecialchars($session['instructor_name']) ?></h5>
                                                <div class="text-light opacity-75" style="font-size: 0.85rem; font-weight: 600;">
                                                    <i class="bi bi-calendar-event me-1" style="color: #8e44ad;"></i> <?= $sessionDate ?> &nbsp;|&nbsp; 
                                                    <i class="bi bi-clock me-1" style="color: #8e44ad;"></i> <?= $startTime ?> - <?= $endTime ?> &nbsp;|&nbsp; 
                                                    <i class="bi bi-tag me-1" style="color: #8e44ad;"></i> <?= htmlspecialchars($session['specialty']) ?>
                                                    <br><i class="bi bi-credit-card-fill me-1 mt-2" style="color: #8e44ad;"></i> Payment: 
                                                    <span class="fw-bold">
                                                        <?php
                                                        if ($session['session_status'] === 'Pending Cancellation') {
                                                            echo '<span class="text-info" style="letter-spacing: 1px;">PROCESSING CANCEL...</span>';
                                                        } else {
                                                            if ($isPaid) {
                                                                echo "<span class='text-success'>PAID</span>";
                                                            } elseif ($isVoided) {
                                                                echo "<span class='text-danger'>VOIDED</span>";
                                                            } else {
                                                                $payClass = ($session['payment_status'] === 'Refunded' ? 'text-info' : 'text-warning');
                                                                echo "<span class='$payClass'>" . strtoupper(htmlspecialchars($session['payment_status'] ?? 'PENDING')) . "</span>";
                                                            }
                                                        }
                                                        ?>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="d-flex flex-column gap-2 align-items-end">
                                                <?php if ($showPayButtonAndTimer): ?>
                                                    <a href="pt_checkout.php?session_id=<?= $session['id'] ?>" class="btn btn-sm btn-success rounded-pill px-4 fw-bold shadow-sm" style="letter-spacing: 1px;">PAY NOW (RM 100)</a>
                                                    <small class="text-warning fw-bold" style="font-size: 0.75rem;">Expires in <?= $minutesLeft ?> mins</small>
                                                <?php endif; ?>

                                                <?php if ($session['session_status'] === 'Scheduled' && !$classHasEnded): ?>
                                                    <form action="../controllers/PersonalTrainerController.php" method="POST" class="smart-cancel-form">
                                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="session_id" value="<?= $session['id'] ?>">
                                                        <input type="hidden" name="redirect" value="../views/profile.php">
                                                        <button type="submit" class="btn btn-sm" style="border: 1px solid #ff4757; color: #ff4757; border-radius: 50px; padding: 6px 15px; font-weight: 700; transition: 0.3s; text-transform: uppercase;" onmouseover="this.style.background = '#ff4757'; this.style.color = '#fff';" onmouseout="this.style.background = 'transparent'; this.style.color = '#ff4757';">Request Cancel</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <hr style="border-color: rgba(255, 255, 255, 0.15); margin: 40px 0;">

                            <div class="d-flex justify-content-between align-items-center mb-4" id="my-classes" style="scroll-margin-top: 100px;">
                                <h5 class="text-uppercase mb-0" style="color: #b829e3; font-weight: 800;"><i class="bi bi-lightning-charge-fill me-2"></i>My Classes & Waitlists</h5>
                                <a href="timetable.php" class="btn btn-sm rounded-pill fw-bold" style="background-color: #8e44ad; color: white; padding: 6px 18px;">Book More</a>
                            </div>

                            <ul class="nav nav-pills mb-3" id="classTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active rounded-pill fw-bold px-4" id="booked-tab" data-bs-toggle="pill" data-bs-target="#booked" type="button" role="tab">Confirmed Spots</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link rounded-pill fw-bold px-4" id="waitlist-tab" data-bs-toggle="pill" data-bs-target="#waitlist" type="button" role="tab">Waitlisted <span class="badge bg-warning text-dark ms-1"><?= count($myWaitlists) ?></span></button>
                                </li>
                            </ul>

                            <div class="tab-content mt-4" id="classTabsContent">
                                <div class="tab-pane fade show active" id="booked" role="tabpanel">
                                    <?php if (empty($myClasses)): ?>
                                        <div class="text-center p-4" style="background-color: rgba(0,0,0,0.3); border-radius: 10px; border: 1px dashed #555;">
                                            <i class="bi bi-calendar-x fs-1 text-muted mb-2 d-block"></i>
                                            <p class="text-light opacity-75 mb-0 fw-bold">You haven't booked any classes yet.</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php
                                            foreach ($myClasses as $myClass):
                                                $startTime = date('h:i A', strtotime($myClass['start_time']));
                                                $classDate = date('l, d M Y', strtotime($myClass['class_date']));
                                                ?>
                                                <div class="list-group-item d-flex justify-content-between align-items-center mb-3" style="background-color: #050505; color: white; border: 1px solid #444; border-radius: 8px; padding: 15px;">
                                                    <div>
                                                        <span class="badge bg-success mb-2 me-1">CONFIRMED</span>
                                                        <span class="badge mb-2" style="background: rgba(142, 68, 173, 0.2); color: #b829e3; border: 1px solid #8e44ad; letter-spacing: 1px;"><?= htmlspecialchars($myClass['category']) ?></span>
                                                        <h5 class="mb-2" style="font-weight: 700; text-transform: uppercase;"><?= htmlspecialchars($myClass['class_name']) ?></h5>
                                                        <div class="text-light opacity-75" style="font-size: 0.85rem; font-weight: 600;">
                                                            <i class="bi bi-calendar-event me-1" style="color: #8e44ad;"></i> <?= $classDate ?> &nbsp;|&nbsp; 
                                                            <i class="bi bi-clock me-1" style="color: #8e44ad;"></i> <?= $startTime ?> &nbsp;|&nbsp; 
                                                            <i class="bi bi-person-badge me-1" style="color: #8e44ad;"></i> Coach <?= htmlspecialchars($myClass['instructor_name']) ?>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <form action="../controllers/BookClassController.php" method="POST" class="smart-cancel-form">
                                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                            <input type="hidden" name="schedule_id" value="<?= $myClass['schedule_id'] ?>">
                                                            <input type="hidden" name="class_date" value="<?= $myClass['class_date'] ?>">
                                                            <input type="hidden" name="action" value="cancel">
                                                            <input type="hidden" name="redirect" value="../views/profile.php#my-classes">
                                                            <button type="submit" class="btn btn-sm" style="border: 1px solid #ff4757; color: #ff4757; border-radius: 50px; padding: 6px 15px; font-weight: 700; transition: 0.3s; text-transform: uppercase;" onmouseover="this.style.background = '#ff4757'; this.style.color = '#fff';" onmouseout="this.style.background = 'transparent'; this.style.color = '#ff4757';">Cancel</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="tab-pane fade" id="waitlist" role="tabpanel">
                                    <?php if (empty($myWaitlists)): ?>
                                        <div class="text-center p-4" style="background-color: rgba(0,0,0,0.3); border-radius: 10px; border: 1px dashed #555;">
                                            <i class="bi bi-emoji-smile fs-1 text-muted mb-2 d-block"></i>
                                            <p class="text-light opacity-75 mb-0 fw-bold">You are not on any waitlists right now.</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="list-group">
                                            <?php
                                            foreach ($myWaitlists as $wl):
                                                $startTime = date('h:i A', strtotime($wl['start_time']));
                                                $classDate = date('l, d M Y', strtotime($wl['class_date']));
                                                ?>
                                                <div class="list-group-item d-flex justify-content-between align-items-center mb-3" style="background-color: #050505; color: white; border: 1px solid #444; border-radius: 8px; padding: 15px; border-left: 4px solid #f39c12;">
                                                    <div>
                                                        <span class="badge bg-warning text-dark mb-2 me-1"><i class="bi bi-hourglass-split"></i> WAITING IN LINE</span>
                                                        <h5 class="mb-2" style="font-weight: 700; text-transform: uppercase;"><?= htmlspecialchars($wl['class_name']) ?></h5>
                                                        <div class="text-light opacity-75" style="font-size: 0.85rem; font-weight: 600;">
                                                            <i class="bi bi-calendar-event me-1" style="color: #f39c12;"></i> <?= $classDate ?> &nbsp;|&nbsp; 
                                                            <i class="bi bi-clock me-1" style="color: #f39c12;"></i> <?= $startTime ?>
                                                        </div>
                                                        <small class="text-warning mt-2 d-block" style="font-size: 0.75rem;"><i class="bi bi-info-circle me-1"></i>If a spot opens up, you will be auto-promoted.</small>
                                                    </div>
                                                    <div>
                                                        <form action="../controllers/BookClassController.php" method="POST" class="smart-cancel-form">
                                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                            <input type="hidden" name="schedule_id" value="<?= $wl['schedule_id'] ?>">
                                                            <input type="hidden" name="class_date" value="<?= $wl['class_date'] ?>">
                                                            <input type="hidden" name="action" value="leave_waitlist">
                                                            <input type="hidden" name="redirect" value="../views/profile.php#my-classes">
                                                            <button type="submit" class="btn btn-sm" style="border: 1px solid #f39c12; color: #f39c12; border-radius: 50px; padding: 6px 15px; font-weight: 700; transition: 0.3s; text-transform: uppercase;" onmouseover="this.style.background = '#f39c12'; this.style.color = '#fff';" onmouseout="this.style.background = 'transparent'; this.style.color = '#f39c12';">Leave Line</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center mt-5 mb-4 px-3">
                <hr style="border-color: rgba(255,255,255,0.1); margin-bottom: 25px;">
                <p class="text-white-50 small mb-3">Need to check your past transactions or download a receipt?</p>
                <a href="payment_history.php" class="btn rounded-pill px-4 py-2 fw-bold shadow-sm" 
                   style="letter-spacing: 1px; border: 2px solid #b829e3; color: #b829e3; background: transparent; transition: 0.3s;"
                   onmouseover="this.style.background = '#b829e3'; this.style.color = '#fff'; this.style.boxShadow = '0 0 15px rgba(184,41,227,0.4)';" 
                   onmouseout="this.style.background = 'transparent'; this.style.color = '#b829e3'; this.style.boxShadow = 'none';">
                    <i class="bi bi-receipt-cutoff me-2"></i> VIEW BILLING HISTORY
                </a>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
                       document.addEventListener('DOMContentLoaded', function () {
                           const forms = document.querySelectorAll('.smart-cancel-form');
                           forms.forEach(form => {
                               form.addEventListener('submit', function (e) {
                                   e.preventDefault();
                                   const actionInput = this.querySelector('input[name="action"]');
                                   const action = actionInput ? actionInput.value : '';
                                   let alertTitle = 'Cancel Booking?';
                                   let alertText = "Are you sure you want to request to cancel this session?";
                                   let btnColor = '#ff4757';
                                   let btnText = 'Yes, request it!';
                                   if (action === 'leave_waitlist') {
                                       alertTitle = 'Leave Waitlist?';
                                       alertText = "Are you sure you want to leave? You will lose your queue position.";
                                       btnColor = '#f39c12';
                                       btnText = 'Yes, leave line!';
                                   }
                                   Swal.fire({
                                       title: alertTitle, text: alertText, icon: 'warning', showCancelButton: true, confirmButtonColor: btnColor, cancelButtonColor: '#333', confirmButtonText: btnText, background: '#1a1a1a', color: '#fff'
                                   }).then((result) => {
                                       if (result.isConfirmed)
                                           form.submit();
                                   });
                               });
                           });
                           if (window.location.hash === "#waitlist") {
                               var waitlistTab = new bootstrap.Tab(document.querySelector('#waitlist-tab'));
                               waitlistTab.show();
                           }
                       });
        </script>

        <?php include '../includes/footer.php'; ?>
    </body>
</html>
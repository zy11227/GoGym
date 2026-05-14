<?php
// Author : Chin Wai Kin
session_start();

if (!isset($_SESSION['member_id'])) {
    $_SESSION['errors']['general'] = "Access Denied. Please login to view and book classes.";
    header("Location: login.php?redirect=timetable.php");
    exit;
}

require_once '../models/TrainerService.php'; 
$trainers = TrainerService::getAllTrainers(); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Trainers - GoGym</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #0a0a0a; color: #ffffff; font-family: 'Montserrat', sans-serif; }
        .hero-section {
            background: linear-gradient(to right, rgba(10, 10, 10, 0.9) 20%, rgba(26, 0, 36, 0.7) 100%), 
                        url('https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?q=80&w=1470&auto=format&fit=crop') center/cover no-repeat;
            min-height: 40vh;
            display: flex; align-items: center;
        }
        .trainer-card {
            background-color: #11001c;
            border: 1px solid rgba(142, 68, 173, 0.3);
            border-radius: 15px;
            transition: 0.3s;
        }
        .trainer-card:hover { border-color: #8e44ad; transform: translateY(-5px); }
        .btn-purple { background-color: #8e44ad; color: white; border: none; }
        .btn-purple:hover { background-color: #732d91; color: white; }
        
        /* Custom styling for date/select inputs to match the dark theme */
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="hero-section mb-5">
    <div class="container text-center">
        <h1 style="font-weight: 900; font-style: italic; text-transform: uppercase; font-size: 3.5rem; letter-spacing: -1px;">
            1-ON-1 <span style="color: #8e44ad;">TRAINING</span>
        </h1>
        <p class="fs-5 text-light opacity-75">Book a premium session to reach your goals faster.</p>
    </div>
</div>

<div class="container pb-5">
    <?php if (isset($_SESSION['booking_alert'])): ?>
        <?php $alert = $_SESSION['booking_alert']; ?>
        <div class="alert alert-<?= $alert['status'] === 'success' ? 'success' : ($alert['status'] === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show" role="alert">
            <strong><?= htmlspecialchars($alert['title']) ?>:</strong> <?= htmlspecialchars($alert['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['booking_alert']); ?>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($trainers as $trainer): ?>
            <div class="col-md-4">
                <div class="trainer-card p-4 h-100 d-flex flex-column">
                    <div class="text-center mb-4">
                        <i class="bi bi-person-badge fs-1" style="color: #8e44ad;"></i>
                        <h4 class="fw-bold mt-2 mb-0 text-uppercase"><?= htmlspecialchars($trainer['name']) ?></h4>
                        <span class="badge bg-dark border border-secondary mt-2"><?= htmlspecialchars($trainer['specialty']) ?></span>
                    </div>
                    
                    <form action="../controllers/PersonalTrainerController.php" method="POST" class="mt-auto">
                        <input type="hidden" name="action" value="book">
                        <input type="hidden" name="instructor_id" value="<?= $trainer['id'] ?>">
                        
                        <div class="mb-3">
                            <label class="form-label text-light opacity-75" style="font-size: 0.85rem;">Session Date</label>
                            <input type="date" name="session_date" class="form-control bg-dark text-white border-secondary shadow-none session-date-input" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label text-light opacity-75" style="font-size: 0.85rem;">Available Time Slot (1 Hour)</label>
                            <select name="start_time" class="form-select bg-dark text-white border-secondary shadow-none slot-dropdown" required disabled>
                                <option value="">Please select a date first...</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-purple w-100 rounded-pill fw-bold text-uppercase submit-btn" disabled>
                            Secure Spot
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dateInputs = document.querySelectorAll('.session-date-input');
    
    dateInputs.forEach(input => {
        input.addEventListener('change', function() {
            const date = this.value;
            const form = this.closest('form');
            const instructorId = form.querySelector('input[name="instructor_id"]').value;
            const slotDropdown = form.querySelector('.slot-dropdown');
            const submitBtn = form.querySelector('.submit-btn');

            slotDropdown.innerHTML = '<option value="">Loading slots...</option>';
            slotDropdown.disabled = true;
            submitBtn.disabled = true;

            fetch(`../api/get_slots.php?instructor_id=${instructorId}&date=${date}`)
                .then(response => response.json())
                .then(data => {
                    slotDropdown.innerHTML = ''; 
                    
                    if (data.status === 'success' && data.slots.length > 0) {
                        slotDropdown.innerHTML = '<option value="">-- Choose a time slot --</option>';
                        data.slots.forEach(slot => {
                            const isDisabled = slot.value === "" ? "disabled" : "";
                            slotDropdown.innerHTML += `<option value="${slot.value}" ${isDisabled}>${slot.label}</option>`;
                        });
                        slotDropdown.disabled = false;
                    } else {
                        slotDropdown.innerHTML = '<option value="">No slots available this day.</option>';
                    }
                })
                .catch(error => {
                    slotDropdown.innerHTML = '<option value="">Error loading slots.</option>';
                });
        });
    });

    document.querySelectorAll('.slot-dropdown').forEach(dropdown => {
        dropdown.addEventListener('change', function() {
            const form = this.closest('form');
            const submitBtn = form.querySelector('.submit-btn');
            submitBtn.disabled = (this.value === "");
        });
    });
});
</script>
</body>
</html>
<?php
//Author : Chin Sze Ching
session_start();
require_once '../config/Database.php'; 


try {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM clubs WHERE is_active = 1");
    $stmt->execute();
    $gyms = $stmt->fetchAll(PDO::FETCH_OBJ);
} catch (Exception $e) {
    $gyms = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Find A Club</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-color: #0a0a0a;
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            margin: 0;
        }

        .main-content {
            flex: 1; 
            padding: 80px 0;
        }

        .section-title {
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            font-size: 3rem;
            text-align: center;
            margin-bottom: 50px;
        }

        .section-title span { color: #8e44ad; }


        .club-card {
            background-color: #111;
            border: 1px solid #333;
            border-radius: 0;
            transition: all 0.3s ease;
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .club-card:hover {
            border-color: #8e44ad;
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(142, 68, 173, 0.3);
        }

        .club-img-wrapper {
            height: 220px;
            overflow: hidden;
        }

        .club-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .club-details {
            padding: 25px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .club-name {
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            font-size: 1.3rem;
            margin-bottom: 5px;
        }

        .club-addr {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
            margin-bottom: 25px;
        }

        .btn-elite {
            border-radius: 0;
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            padding: 12px;
            font-size: 0.85rem;
            position: relative; 
            z-index: 10;       
        }

        .btn-purple {
            background-color: #8e44ad;
            color: white;
            border: none;
        }

        .btn-purple:hover {
            background-color: #732d91;
            color: white;
        }

        .button-group {
            margin-top: auto; 
        }
    </style>
</head>
<body>
    
<?php include '../includes/navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <h1 class="section-title">OUR <span>CLUBS</span></h1>
            
            <div class="row g-4">
                <?php if (empty($gyms)): ?>
                    <div class="col-12 text-center text-muted">
                        <p>No clubs found. Check back soon!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($gyms as $club): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="club-card shadow">
                                <div class="club-img-wrapper">
                                    <img src="<?= htmlspecialchars($club->image_url, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($club->club_name, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="club-details">
                                    <h3 class="club-name"><?= htmlspecialchars($club->club_name, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p class="club-addr">
                                        <i class="bi bi-geo-alt-fill me-1" style="color: #8e44ad;"></i> 
                                        <?= htmlspecialchars($club->location_address, ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    
                                    <div class="d-grid gap-2 button-group">
                                        <a href="timetable.php?club_id=<?= htmlspecialchars($club->club_id ?? $club->id, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-elite btn-purple">
                                            View Timetable
                                        </a>
                                        <a href="<?= htmlspecialchars($club->google_maps_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-elite btn-outline-light border-secondary">
                                            Get Directions
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

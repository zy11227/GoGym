<?php
//Author : Lim Jun Jie
session_start();
require_once '../models/EventFacade.php';

$events = EventFacade::getPublishedEventsAPI();
$eventImages = [
    'https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?q=80&w=1000&auto=format&fit=crop', //yoga
    'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1000&auto=format&fit=crop', // strength
    'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?q=80&w=1000&auto=format&fit=crop',  //punch
    'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?q=80&w=1000&auto=format&fit=crop'  //background
];

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Upcoming Events</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body {
            background-image: url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop'); 
            background-size: cover;       
            background-position: center;  
            background-attachment: fixed; 
            font-family: 'Montserrat', sans-serif;
            color: white;
            margin: 0;
            padding-bottom: 80px;
        }
        .bg-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(17, 0, 28, 0.85); 
            z-index: -1;
        }
        .hero-section { padding: 100px 0 60px 0; text-align: center; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .hero-section h1 { font-weight: 900; font-style: italic; text-transform: uppercase; font-size: 3.5rem; letter-spacing: -2px; }
        .hero-section span { color: #8e44ad; }
        
        .event-card {
            background-color: rgba(20, 20, 20, 0.8);
            border: 1px solid #333;
            border-radius: 15px;
            transition: 0.3s;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .event-card:hover {
            transform: translateY(-10px);
            border-color: #8e44ad;
            box-shadow: 0 10px 30px rgba(142, 68, 173, 0.3);
        }
        .event-img {
            height: 220px;
            background-size: cover;
            background-position: center;
            border-bottom: 3px solid #8e44ad;
            transition: transform 0.5s ease;
        }
        .event-card:hover .event-img {
            transform: scale(1.05);
        }
        .img-wrapper {
            overflow: hidden; 
        }
        .event-body { padding: 25px; flex: 1; display: flex; flex-direction: column; background-color: rgba(20, 20, 20, 0.95); z-index: 1;}
        .event-title { font-weight: 800; text-transform: uppercase; font-size: 1.4rem; margin-bottom: 15px; }
        .event-date { color: #b829e3; font-weight: 700; margin-bottom: 15px; font-size: 0.9rem; }
        .event-desc { color: #aaa; font-size: 0.95rem; line-height: 1.6; margin-bottom: 25px; flex: 1; }
        .btn-purple { background: #8e44ad; color: white; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; border-radius: 50px; padding: 12px 20px; transition: 0.3s; }
        .btn-purple:hover { background: #b829e3; color: white; box-shadow: 0 5px 15px rgba(184, 41, 227, 0.4); }
    </style>
</head>
<body>
    <div class="bg-overlay"></div>
    <?php include '../includes/navbar.php'; ?>
    <?php if ($msg): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                let isError = <?= (strpos($msg, 'error') !== false || strpos($msg, 'already') !== false) ? 'true' : 'false' ?>;
                Swal.fire({
                    icon: isError ? 'warning' : 'success',
                    title: isError ? 'Notice' : 'Success!',
                    text: '<?= htmlspecialchars($msg) ?>',
                    confirmButtonColor: '#8e44ad',
                    background: '#1a1a1a',
                    color: '#fff'
                });
            });
        </script>
    <?php endif; ?>

    <div class="hero-section">
        <div class="container">
            <h1>UPCOMING <span>EVENTS</span></h1>
            <p class="opacity-75 text-uppercase fw-bold mt-3" style="letter-spacing: 2px;">Join the community. Push your limits.</p>
        </div>
    </div>

    <div class="container mt-5">
        <div class="row g-4">
            <?php foreach ($events as $event): 
                $imgIndex = $event['id'] % count($eventImages);
                $bgImage = $eventImages[$imgIndex];
            ?>
                <div class="col-md-4">
                    <div class="event-card shadow-lg">
                        <div class="img-wrapper">
                            <div class="event-img" style="background-image: url('<?= $bgImage ?>');"></div>
                        </div>
                        
                        <div class="event-body">
                            <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
                            
                            <div class="event-date">
                                <i class="bi bi-clock-history me-2"></i>
                                <?= date('l, d M Y - h:i A', strtotime($event['event_date'])) ?>
                            </div>
                            
                            <p class="event-desc">
                                <?= nl2br(htmlspecialchars($event['description'])) ?>
                            </p>
                            
                            <form action="join_event.php" method="POST" class="mt-auto">
                                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                <button type="submit" class="btn btn-purple w-100">
                                    JOIN EVENT <i class="bi bi-arrow-right ms-2"></i>
                                </button>
                            </form>
                            
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if(empty($events)): ?>
                <div class="col-12 text-center mt-5">
                    <div class="p-5" style="background-color: rgba(0,0,0,0.4); border-radius: 15px; border: 1px dashed #666;">
                        <i class="bi bi-calendar-x" style="font-size: 3rem; color: #8e44ad;"></i>
                        <h4 class="mt-3 text-muted">No upcoming events right now. Check back later!</h4>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
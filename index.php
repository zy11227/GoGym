<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { background-color: #0a0a0a; color: #ffffff; font-family: 'Montserrat', sans-serif; margin: 0; }
        
        .hero-section {
            background: linear-gradient(to right, rgba(10, 10, 10, 0.9) 20%, rgba(26, 0, 36, 0.7) 100%), 
                        url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop') center/cover no-repeat;
            min-height: 70vh;
            display: flex;
            align-items: center;
        }
        .hero-text h1 { font-weight: 900; font-style: italic; text-transform: uppercase; font-size: 4.5rem; letter-spacing: -2px; margin-bottom: 20px; line-height: 1.1; }
        .hero-text h1 span { color: #8e44ad; }
        
        /* Celebrity Fitness Style Promo Cards */
        .promo-card {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            height: 300px;
            display: flex;
            align-items: flex-end;
            padding: 20px;
            text-decoration: none;
            transition: 0.3s;
        }
        .promo-card:hover { transform: scale(1.02); }
        .promo-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(to top, rgba(142, 68, 173, 0.9) 0%, rgba(0,0,0,0) 70%);
            z-index: 1;
        }
        .promo-bg { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0; }
        .promo-content { position: relative; z-index: 2; width: 100%; display: flex; justify-content: space-between; align-items: flex-end; }
        .promo-title { color: white; font-weight: 900; font-size: 1.2rem; text-transform: uppercase; margin: 0; max-width: 80%; }
        .promo-icon { color: white; font-size: 1.5rem; }
    </style>
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <div class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 hero-text">
                    <h1>Push Your <span>Limits</span>.<br>Break Your <span>Boundaries</span>.</h1>
                    <p class="fs-5 text-light opacity-75 mb-4">Welcome to GoGym. The ultimate premium fitness experience.</p>
                    <a href="views/register.php" class="btn" style="background-color: #8e44ad; color: white; font-weight: 900; font-style: italic; padding: 15px 40px; font-size: 1.2rem;">JOIN ONLINE <i class="bi bi-arrow-up-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-5 mt-4 mb-5">
        <div class="row g-4">
            <div class="col-md-4">
                <a href="#" class="promo-card">
                    <img src="https://images.unsplash.com/photo-1517836357463-d25dfeac3438?q=80&w=1470&auto=format&fit=crop" class="promo-bg" alt="Community">
                    <div class="promo-content">
                        <h3 class="promo-title">Malaysia's Largest Fitness Community</h3>
                        <i class="bi bi-arrow-up-right promo-icon"></i>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4">
                <a href="views/events.php" class="promo-card">
                    <img src="https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?q=80&w=1470&auto=format&fit=crop" class="promo-bg" alt="Events">
                    <div class="promo-content">
                        <h3 class="promo-title">Upcoming Events</h3>
                        <i class="bi bi-arrow-up-right promo-icon"></i>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4">
                <a href="#" class="promo-card">
                    <img src="https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?q=80&w=1470&auto=format&fit=crop" class="promo-bg" alt="Commitment">
                    <div class="promo-content">
                        <h3 class="promo-title">100 Hours.<br>100% Commitment.</h3>
                        <i class="bi bi-arrow-up-right promo-icon"></i>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
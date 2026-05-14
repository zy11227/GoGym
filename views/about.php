<!-- Author : Chin Sze Ching -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | About Us</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background-color: #0a0a0a;
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            margin: 0;
        }

        .navbar { background-color: #11001c; padding: 15px 0; }
        .navbar-brand { font-weight: 900; font-style: italic; font-size: 1.8rem; color: #ffffff !important; letter-spacing: -1px; }
        .navbar-brand span { color: #8e44ad; }
        .nav-link-center { color: #ffffff !important; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin: 0 12px; transition: 0.2s; }
        .nav-link-center:hover { color: #8e44ad !important; }
        .btn-join-online { border: 1px solid #ffffff; border-radius: 20px; color: #ffffff; font-size: 0.75rem; font-weight: 800; padding: 8px 20px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; transition: 0.3s; }
        .btn-join-online:hover { background-color: #ffffff; color: #11001c; }
        .nav-icon { color: #ffffff; font-size: 1.1rem; margin-left: 18px; transition: 0.2s; text-decoration: none; }
        .nav-icon:hover { color: #8e44ad; }
        .lang-select { color: #ffffff; font-size: 0.75rem; font-weight: 800; margin-left: 18px; cursor: pointer; }

        /*about us*/
        .about-header {
            background: linear-gradient(to right, rgba(10, 10, 10, 0.95) 10%, rgba(142, 68, 173, 0.4) 100%), 
                        url('https://images.unsplash.com/photo-1517836357463-d25dfeac3438?q=80&w=1470&auto=format&fit=crop') center/cover no-repeat;
            padding: 100px 0;
            text-align: center;
            border-bottom: 5px solid #8e44ad;
        }
        .about-header h1 {
            font-weight: 900; font-style: italic; text-transform: uppercase;
            font-size: 4rem; letter-spacing: -2px;
        }
        .about-header h1 span { color: #8e44ad; }

        /*content*/
        .text-purple { color: #8e44ad !important; }
        .value-box {
            background-color: #111111;
            padding: 40px;  
            border-left: 4px solid #8e44ad;
            height: 100%;
            transition: 0.3s;
        }
        .value-box:hover { transform: translateY(-5px); background-color: #1a1a1a; }
        .value-icon { font-size: 2.5rem; color: #8e44ad; margin-bottom: 15px; }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>


    <div class="about-header">
        <div class="container">
            <h1>NOT JUST A GYM.<br>A <span>REVOLUTION</span>.</h1>
        </div>
    </div>

    <div class="container py-5 mt-5">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 class="fw-bold fst-italic text-uppercase mb-4">The <span class="text-purple">Origin</span></h2>
                <p class="fs-5 text-light opacity-75" style="line-height: 1.8;">
                    GoGym was born out of pure frustration with the status quo. We were tired of overcrowded, uninspiring commercial gyms filled with broken equipment and a complete lack of community. 
                </p>
                <p class="fs-5 text-light opacity-75" style="line-height: 1.8;">
                    We decided to build something different. An elite training sanctuary designed for those who demand more from themselves. Whether you are a seasoned athlete or just starting your journey, GoGym provides the state-of-the-art tools, the expert guidance, and the high-voltage atmosphere you need to shatter your personal records.
                </p>
            </div>
            <div class="col-lg-6 text-center">
                <img src="https://images.unsplash.com/photo-1540497077202-7c8a3999166f?q=80&w=1470&auto=format&fit=crop" alt="GoGym Facility" class="img-fluid border-bottom border-purple" style="border-bottom-width: 5px !important; border-color: #8e44ad !important;">
            </div>
        </div>
    </div>

<div class="container py-5 mb-5">
        <h2 class="text-center fw-bold fst-italic text-uppercase mb-5">THE GOGYM <span class="text-purple">DIFFERENCE</span></h2>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="value-box">
                    <i class="bi bi-lightning-charge-fill value-icon"></i>
                    <h4 class="fw-bold text-uppercase mb-3">Elite Equipment</h4>
                    <p class="text-light opacity-75">No compromises. Our facility is fully equipped with the latest, biomechanically superior machines and a massive free-weight zone.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="value-box">
                    <i class="bi bi-people-fill value-icon"></i>
                    <h4 class="fw-bold text-uppercase mb-3">Iron-Clad Community</h4>
                    <p class="text-light opacity-75">You are the average of the people you train with. Join a supportive, high-energy community that refuses to let you quit.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="value-box">
                    <i class="bi bi-trophy-fill value-icon"></i>
                    <h4 class="fw-bold text-uppercase mb-3">Expert Coaching</h4>
                    <p class="text-light opacity-75">Our Personal Trainers aren't just staff; they are elite athletes and certified experts dedicated to engineering your success.</p>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
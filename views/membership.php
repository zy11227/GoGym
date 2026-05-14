<?php
//Author : Chin Sze Ching
session_start(); 

require_once '../models/MembershipPlan.php';

$plans = MembershipFactory::getAllPlans();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Membership</title>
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

        /* The Full Page Background Wrapper */
        .membership-page-wrapper {
            background: linear-gradient(rgba(10, 10, 10, 0.75), rgba(10, 10, 10, 0.95)), 
                        url('https://images.unsplash.com/photo-1540497077202-7c8a3999166f?q=80&w=1470&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            padding-bottom: 80px;
        }

        /* Hero Header Section */
        .membership-header {
            padding: 100px 0 40px;
            text-align: center;
        }

        .membership-header h1 {
            font-weight: 900;
            font-style: italic;
            font-size: 3.8rem;
            text-transform: uppercase;
            letter-spacing: -2px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        /* Premium Card Styling */
        .plan-card {
            background: rgba(17, 17, 17, 0.85); 
            backdrop-filter: blur(12px); 
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            padding-top: 50px; 
        }

        .plan-card:hover {
            transform: translateY(-15px);
            background: rgba(25, 20, 30, 0.95);
            border-color: #8e44ad;
            box-shadow: 0 20px 40px rgba(142, 68, 173, 0.2);
        }

        .plan-card.popular {
            border: 2px solid #8e44ad;
            transform: scale(1.05);
            background: rgba(20, 15, 25, 0.9);
        }

        /* The Premium "Longer and Nicer" Floating Badge */
         .popular-badge {
            background: #8e44ad;
            color: white;
            padding: 6px 20px;
            position: absolute;
            top: 20px;
            right: -30px;
            transform: rotate(45deg);
            font-size: 0.75rem;
            font-weight: 900;
            width: 140px;
            letter-spacing: 1px;
        }

        .plan-name {
            font-weight: 800;
            font-size: 1.2rem;
            color: #b829e3;
            margin-bottom: 15px;
            letter-spacing: 1px;
            margin-top: 10px;
        }

        /* The Modern Pricing Layout */
        .plan-price {
            display: flex;
            justify-content: center;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 10px;
            white-space: nowrap;
            color: #ffffff;
        }

        .plan-price .currency {
            font-size: 1.4rem;
            font-weight: 700;
            color: #8e44ad;
            opacity: 0.9;
        }

        .plan-price .amount {
            font-size: 3.2rem;
            font-weight: 900;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: -2px;
            line-height: 1;
        }

        .plan-features {
            list-style: none;
            padding: 0;
            margin: 30px 0;
            text-align: left;
        }

        .plan-features li {
            margin-bottom: 15px;
            font-size: 0.95rem;
            color: rgba(255,255,255,0.8);
            font-weight: 500;
        }

        .plan-features li i {
            color: #8e44ad;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .btn-select {
            background: #8e44ad;
            color: white;
            font-weight: 900;
            font-size: 1.1rem;
            border-radius: 50px;
            padding: 15px 30px;
            transition: 0.3s;
            text-decoration: none;
            margin-top: auto;
            display: block;
            border: 2px solid #8e44ad;
        }

        .btn-select:hover {
            background: transparent;
            color: #ffffff;
            box-shadow: 0 0 15px rgba(142, 68, 173, 0.5);
        }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="membership-page-wrapper">
        
        <div class="membership-header">
            <div class="container">
                <h1>SELECT YOUR <span style="color: #b829e3;">PLAN</span></h1>
                <p class="text-light opacity-75">Elite facilities. Unstoppable community. Start your journey today.</p>
            </div>
        </div>

        <div class="container py-4">
            <div class="row g-4 justify-content-center">
                <?php foreach ($plans as $plan): 
                    // FIXED: Using array syntax $plan['duration']
                    $isPopular = ($plan['duration'] == 12); 
                    
                    // FIXED: Changed to member_id to match your login!
                    if (isset($_SESSION['member_id'])) {
                        $button_link = "MembershipPlanCheckout.php?plan_id=" . htmlspecialchars($plan['id'], ENT_QUOTES, 'UTF-8');
                    } else {
                        $button_link = "login.php?redirect=membership.php";
                    }            
                ?>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="plan-card <?= $isPopular ? 'popular' : '' ?>">
                            <?php if($isPopular): ?>
                                <div class="popular-badge">BEST VALUE</div>
                            <?php endif; ?>

                            <div class="plan-name text-uppercase"><?= htmlspecialchars($plan['name']) ?></div>
                            
                            <div class="plan-price">
                                <span class="currency">RM</span>
                                <span class="amount"><?= number_format($plan['price'], 0, '.', '') ?></span>
                            </div>
                            
                            <p class="text-light opacity-50 small text-uppercase mb-4" style="letter-spacing: 1px;">
                                Duration: <?= $plan['duration'] ?> Months
                            </p>

                            <ul class="plan-features">
                                <li><i class="bi bi-check-circle-fill"></i> 24/7 Gym Access</li>
                                <li><i class="bi bi-check-circle-fill"></i> Free Fitness Assessment</li>
                                <li><i class="bi bi-check-circle-fill"></i> All Group Classes</li>
                                <?php if($plan['duration'] >= 6): ?>
                                    <li><i class="bi bi-check-circle-fill"></i> 2x Guest Passes / Mth</li>
                                <?php endif; ?>
                                <?php if($isPopular): ?>
                                    <li><i class="bi bi-star-fill" style="color: #f1c40f;"></i> Free Personal Training</li>
                                <?php endif; ?>
                            </ul>

                            <a href="<?= $button_link ?>" class="btn-select">SELECT PLAN</a>
                        </div>
                    </div>

                <?php endforeach; ?>
            </div>
        </div>
        
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
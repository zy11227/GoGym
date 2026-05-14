<?php
//Author : Chin Sze Ching
session_start();

// 1. Ask the Factory for all the FAQs
require_once '../models/FAQ.php';
$faqs = FAQFactory::getAllFAQs();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | FAQ</title>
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

        .faq-title {
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            font-size: 3.5rem;
            text-align: center;
            margin-bottom: 50px;
        }

        .faq-title span { color: #8e44ad; }

        .accordion-item {
            background-color: #111 !important;
            border: 1px solid #333 !important;
            margin-bottom: 10px;
        }

        .accordion-button {
            background-color: #111 !important;
            color: white !important;
            font-weight: 700;
            text-transform: uppercase;
            box-shadow: none !important;
        }

        .accordion-button:not(.collapsed) {
            color: #8e44ad !important;
            border-bottom: 1px solid #8e44ad;
        }

        .accordion-body {
            background-color: #050505;
            color: #bbb;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <h1 class="faq-title">FREQUENTLY ASKED <span>QUESTIONS</span></h1>
            
            <div class="accordion accordion-flush" id="faqAccordion">
                
                <?php foreach ($faqs as $index => $faq): ?>
                    <?php 
                        // Create a unique ID for each accordion item (collapse0, collapse1, etc.)
                        $collapseId = "collapse" . $index; 
                        // Make only the first item open by default
                        $isOpen = ($index === 0);
                    ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button <?= $isOpen ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>">
                                <?= htmlspecialchars($faq->getQuestion()) ?>
                            </button>
                        </h2>
                        <div id="<?= $collapseId ?>" class="accordion-collapse collapse <?= $isOpen ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <?= $faq->getAnswer() ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
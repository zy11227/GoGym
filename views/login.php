<?php
//Author : Chin Sze Ching
session_start();

// Retrieve error messages and form data from session
$errors = $_SESSION['errors'] ?? [];
$formData = $_SESSION['form_data'] ?? [];

// Compatibility for general errors (like lockout messages)
if (isset($_SESSION['error'])) {
    $errors['general'] = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Clear session to prevent persistent error display on refresh
unset($_SESSION['errors']);
unset($_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column; 
            background: linear-gradient(rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.8)), 
                        url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=1470&auto=format&fit=crop') center/cover no-repeat fixed;
            color: #ffffff;
            font-family: 'Montserrat', sans-serif;
            margin: 0;
        }

        .login-page-wrapper {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .login-card {
            background: rgba(17, 17, 17, 0.9);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 50px 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            font-size: 2.2rem;
            letter-spacing: -1px;
            margin: 0;
        }

        .form-label {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
            letter-spacing: 1px;
            margin-bottom: 8px;
            display: block;
            text-align: left;
        }

        .form-control {
            background-color: rgba(10, 10, 10, 0.8) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #8e44ad !important;
            box-shadow: 0 0 15px rgba(142, 68, 173, 0.3) !important;
        }

        .form-control.is-invalid {
            border-color: #ff4757 !important;
            box-shadow: 0 0 10px rgba(255, 71, 87, 0.3) !important;
        }

        .invalid-feedback {
            font-size: 0.75rem;
            font-weight: 700;
            color: #ff4757;
            display: block;
            margin-top: 6px;
            margin-bottom: 15px;
            padding-left: 5px;
            text-align: left;
        }

        .btn-gym {
            background: linear-gradient(45deg, #8e44ad, #b829e3);
            color: white;
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            letter-spacing: 2px;
            border: none;
            border-radius: 50px;
            padding: 15px;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .btn-gym:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(142, 68, 173, 0.4);
            background: linear-gradient(45deg, #9b20c2, #8e44ad);
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.8rem;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #b829e3;
        }

        .highlight-link {
            color: #b829e3 !important;
        }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <?php if (isset($_SESSION['register_success'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'SUCCESS!',
                    text: '<?= addslashes($_SESSION['register_success']) ?>',
                    confirmButtonText: 'LOG IN NOW',
                    confirmButtonColor: '#8e44ad',
                    background: '#1a1a1a',
                    color: '#fff',
                    backdrop: `rgba(0,0,0,0.8)`
                });
            });
        </script>
        <?php unset($_SESSION['register_success']); ?>
    <?php endif; ?>

    <div class="login-page-wrapper">
        <div class="login-card">
            <div class="login-header">
                <h2>WELCOME <span style="color: #b829e3;">BACK</span></h2>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger mb-4 text-start" style="background: rgba(220, 53, 69, 0.2); border: 1px solid #dc3545; color: #ff6b6b; border-radius: 10px; font-weight: 600; font-size: 0.9rem;">
                    <i class="bi bi-shield-lock-fill me-2"></i> <?= htmlspecialchars($errors['general']) ?>
                </div>
            <?php endif; ?>

            <form action="../controllers/LoginController.php" method="POST" novalidate>
                <?php $redirect_to = $_GET['redirect'] ?? '../index.php'; ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_to, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3" style="text-align: left;">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" placeholder="ENTER YOUR EMAIL" value="<?= htmlspecialchars($formData['email'] ?? '') ?>" required>
                    <?php if(isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?= $errors['email'] ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4" style="text-align: left;">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" placeholder="••••••••" required>
                    <?php if(isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?= $errors['password'] ?></div>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn-gym mb-4">Login Now</button>
                
                <div class="text-center footer-links">
                    <p class="mb-2">NOT A MEMBER YET? <a href="register.php" class="highlight-link text-uppercase ms-1">Join the club</a></p>
                    <p class="mb-0"><a href="../index.php" class="text-uppercase"><i class="bi bi-arrow-left me-1"></i> Back to Home</a></p>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

</body>
</html>
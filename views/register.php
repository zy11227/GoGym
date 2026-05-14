<?php
//Author : Chin Sze Ching
session_start();
require_once '../config/Database.php'; 

$formData = $_SESSION['form_data'] ?? [];
$errors = $_SESSION['errors'] ?? [];

unset($_SESSION['form_data']);
unset($_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoGym | Join The Club</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,700;0,900;1,900&display=swap" rel="stylesheet">
    
    <style>
        body { background-color: #0a0a0a; color: #ffffff; font-family: 'Montserrat', sans-serif; margin: 0; display: flex; flex-direction: column; min-height: 100vh; }
        .register-page-wrapper { background: linear-gradient(rgba(10, 10, 10, 0.75), rgba(10, 10, 10, 0.95)), url('https://images.unsplash.com/photo-1593079831268-3381b0db4a77?q=80&w=1469&auto=format&fit=crop'); background-size: cover; background-position: center; background-attachment: fixed; flex-grow: 1; display: flex; align-items: center; justify-content: center; padding: 80px 20px; }
        .register-card { background: rgba(17, 17, 17, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 20px; padding: 50px; width: 100%; max-width: 850px; box-shadow: 0 15px 40px rgba(0,0,0,0.6); }
        .register-header { text-align: center; margin-bottom: 40px; }
        .register-header h2 { font-weight: 900; font-style: italic; text-transform: uppercase; font-size: 2.5rem; letter-spacing: -1px; margin: 0; }
        .register-header p { color: rgba(255, 255, 255, 0.6); font-weight: 500; margin-top: 10px; letter-spacing: 1px; text-transform: uppercase; font-size: 0.85rem; }
        .form-label { font-weight: 800; text-transform: uppercase; font-size: 0.75rem; color: rgba(255, 255, 255, 0.7); margin-bottom: 8px; letter-spacing: 1px; }
        
        .form-control, .form-select { background-color: rgba(10, 10, 10, 0.8) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; color: #ffffff !important; border-radius: 10px; padding: 14px 18px; transition: all 0.3s ease; margin-bottom: 5px; }
        .form-control:focus, .form-select:focus { border-color: #8e44ad !important; box-shadow: 0 0 15px rgba(142, 68, 173, 0.3) !important; background-color: #111 !important; }
        .form-select option { background-color: #1a1a1a; color: #ffffff; }
        
        /* 🔥 精确的高亮错误样式 🔥 */
        .form-control.is-invalid, .form-select.is-invalid { border-color: #ff4757 !important; box-shadow: 0 0 10px rgba(255, 71, 87, 0.3) !important; }
        .invalid-feedback { font-size: 0.75rem; font-weight: 700; color: #ff4757; display: block; margin-bottom: 20px; padding-left: 5px; }
        .mb-spacer { margin-bottom: 25px; } /* 用于没报错时保持间距 */

        .btn-elite { position: relative; border: none; border-radius: 50px; padding: 18px 30px; display: flex; justify-content: center; align-items: center; gap: 12px; font-family: 'Montserrat', sans-serif; font-weight: 900; font-style: italic; font-size: 1.15rem; text-transform: uppercase; letter-spacing: 2px; cursor: pointer; overflow: hidden; z-index: 1; transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1); }
        .btn-purple { background: linear-gradient(45deg, #8e44ad, #b829e3); color: #ffffff !important; box-shadow: 0 8px 15px rgba(142, 68, 173, 0.2); width: 100%; margin-top: 15px; }
        .btn-elite .icon i { font-size: 1.3rem; color: #ffffff; transition: transform 0.3s ease; }
        .btn-elite:hover { transform: translateY(-5px); background: linear-gradient(45deg, #9b20c2, #8e44ad); box-shadow: 0 15px 30px rgba(142, 68, 173, 0.6); }
        @media (max-width: 768px) { .register-card { padding: 30px 20px; } .register-header h2 { font-size: 2rem; } }
    </style>
</head>
<body>

    <?php include '../includes/navbar.php'; ?>

    <div class="register-page-wrapper">
        <div class="register-card">
            
            <div class="register-header">
                <h2>YOUR <span style="color: #b829e3;">LEGACY</span> STARTS HERE.</h2>
                <p>Create your GoGym account to get started</p>
            </div>
            
            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger" style="background: rgba(220, 53, 69, 0.2); border: 1px solid #dc3545; color: #ff6b6b; border-radius: 10px; margin-bottom: 25px;">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($errors['general']) ?>
                </div>
            <?php endif; ?>
            
            <form action="../controllers/RegisterController.php" method="POST">
                
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : 'mb-spacer' ?>" placeholder="John Doe" value="<?= htmlspecialchars($formData['name'] ?? '') ?>">
                        <?php if(isset($errors['name'])): ?><div class="invalid-feedback"><?= $errors['name'] ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : 'mb-spacer' ?>" placeholder="john@example.com" value="<?= htmlspecialchars($formData['email'] ?? '') ?>">
                        <?php if(isset($errors['email'])): ?><div class="invalid-feedback"><?= $errors['email'] ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : 'mb-spacer' ?>" placeholder="0123456789" value="<?= htmlspecialchars($formData['phone'] ?? '') ?>">
                        <?php if(isset($errors['phone'])): ?><div class="invalid-feedback"><?= $errors['phone'] ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select <?= isset($errors['gender']) ? 'is-invalid' : 'mb-spacer' ?>" style="cursor: pointer;">
                            <option value="" disabled <?= empty($formData['gender']) ? 'selected' : '' ?>>Select...</option>
                            <option value="Male" <?= (isset($formData['gender']) && $formData['gender'] == 'Male') ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= (isset($formData['gender']) && $formData['gender'] == 'Female') ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= (isset($formData['gender']) && $formData['gender'] == 'Other') ? 'selected' : '' ?>>Other</option>
                        </select>
                        <?php if(isset($errors['gender'])): ?><div class="invalid-feedback"><?= $errors['gender'] ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Birthday (12+)</label>
                        <input type="date" name="birthday" class="form-control <?= isset($errors['birthday']) ? 'is-invalid' : 'mb-spacer' ?>" value="<?= htmlspecialchars($formData['birthday'] ?? '') ?>">
                        <?php if(isset($errors['birthday'])): ?><div class="invalid-feedback"><?= $errors['birthday'] ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <label class="form-label">Home Address</label>
                        <textarea name="address" class="form-control <?= isset($errors['address']) ? 'is-invalid' : 'mb-spacer' ?>" placeholder="Enter your full address" rows="2"><?= htmlspecialchars($formData['address'] ?? '') ?></textarea>
                        <?php if(isset($errors['address'])): ?><div class="invalid-feedback"><?= $errors['address'] ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : 'mb-spacer' ?>" placeholder="Min. 8 characters">
                        <?php if(isset($errors['password'])): ?><div class="invalid-feedback"><?= $errors['password'] ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="password_confirm" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : 'mb-spacer' ?>" placeholder="Retype password">
                        <?php if(isset($errors['password_confirm'])): ?><div class="invalid-feedback"><?= $errors['password_confirm'] ?></div><?php endif; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-purple btn-elite">
                    <span class="text">Create Account</span>
                    <span class="icon"><i class="bi bi-arrow-right-circle-fill"></i></span>
                </button>
                
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

</body>
</html>
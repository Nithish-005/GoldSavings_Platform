<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/lang.php'; // Include the translation file

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Check if already logged in
if (Auth::isLoggedIn()) {
    if (Auth::isAdmin()) {
        header('Location: admin/');
    } else {
        header('Location: customer/dashboard.php');
    }
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    csrf_verify();
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        if ($result['user_type'] != 'customer') {
            $error = $lang['login_customer_only'];
        } else {
            header('Location: customer/dashboard.php');
            exit();
        }
    } else {
        $error = $result['message'] ?? $result['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['login_title']; ?> | <?php echo APP_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="assets/images/logo.png?v=1.1" type="image/png">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --deep-black: #0F172A;
            --soft-white: #FDFCFB;
            --accent-gold: #D4AF37;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top left, rgba(136, 19, 55, 0.05), transparent),
                        radial-gradient(circle at bottom right, rgba(180, 148, 31, 0.05), transparent),
                        var(--soft-white);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        h1, h2, h3, .logo-text {
            font-family: 'Playfair Display', serif;
        }

        .login-container { 
            max-width: 1100px; 
            width: 100%; 
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-card { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15); 
            overflow: hidden; 
            background: white;
            border: 1px solid rgba(180, 148, 31, 0.1);
        }

        .card-left { 
            padding: 50px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
        }

        .logo-text { 
            /* Reduced font size and ensured centering */
            font-size: 1.5rem; 
            font-weight: 700; 
            color: var(--primary-red);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 40px;
            text-align: center;
        }

        .login-form { 
            max-width: 380px; 
            margin: 0 auto; 
            width: 100%; 
        }

        .form-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748B;
            margin-bottom: 8px;
        }

        .input-group-text {
            background: transparent;
            border-right: none;
            color: var(--primary-gold);
        }

        .form-control { 
            border: 1px solid #E2E8F0; 
            border-radius: 4px; 
            padding: 12px 15px; 
            font-size: 0.95rem;
            border-left: none;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: #E2E8F0;
            background-color: #F8FAFC;
        }

        .btn-gold {
            background: linear-gradient(135deg, #B4941F 0%, #E5C766 50%, #B4941F 100%);
            background-size: 200% auto;
            color: white;
            border: none;
            padding: 14px;
            font-weight: 700;
            letter-spacing: 1px;
            transition: 0.5s;
            border-radius: 4px;
            text-transform: uppercase;
            font-size: 0.9rem;
            width: 100%;
        }

        .btn-gold:hover {
            background-position: right center;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(180, 148, 31, 0.3);
        }

        .user-type-badge { 
            display: inline-block; 
            background: rgba(180, 148, 31, 0.1); 
            color: var(--primary-gold); 
            padding: 6px 18px; 
            border-radius: 50px; 
            font-weight: 700; 
            margin-bottom: 25px; 
            text-transform: uppercase; 
            font-size: 0.75rem; 
            letter-spacing: 1px;
        }

        .login-image { 
            height: 100%; 
            background: linear-gradient(rgba(15, 23, 42, 0.8), rgba(136, 19, 55, 0.6)), 
                        url('https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=800&q=80'); 
            background-size: cover; 
            background-position: center;
            display: flex; 
            align-items: flex-end; 
            padding: 50px; 
            color: white; 
        }

        .promo-content h2 {
            font-size: 2.2rem;
            margin-bottom: 20px;
        }

        .promo-content p {
            opacity: 0.9;
            font-weight: 300;
            line-height: 1.6;
        }

        .back-link {
            color: #64748B;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: 0.3s;
        }

        .back-link:hover {
            color: var(--primary-red);
        }

        @media (max-width: 992px) { 
            .login-image { display: none; } 
            .card-left { padding: 40px 20px; }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Top Actions -->
        <div class="d-flex justify-content-between align-items-center mb-4 px-2">
            <a href="index.php" class="back-link">
                <i class="fas fa-chevron-left me-2"></i><?php echo $lang['back_home']; ?>
            </a>
            <div class="dropdown">
                <button class="btn btn-white btn-sm border shadow-sm dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-language text-warning me-2"></i> <?php echo ($current_lang == 'en' ? 'English' : 'தமிழ்'); ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><a class="dropdown-item py-2" href="?lang=en">English</a></li>
                    <li><a class="dropdown-item py-2" href="?lang=ta">தமிழ்</a></li>
                </ul>
            </div>
        </div>
        
        <div class="row g-0 login-card">
            <!-- Form Section -->
            <div class="col-lg-7 col-xl-7">
                <div class="card-left">
                    <a href="index.php" class="logo-text">
                        <!-- Updated Logo Icon with adjusted height -->
                        <img src="assets/images/logo.png" alt="Thanga Roja Logo" height="40" class="me-2">
                        Clienta Digigold
                    </a>
                    
                    <div class="text-center">
                        <div class="user-type-badge">
                            <i class="fas fa-user-shield me-2"></i><?php echo $lang['customer_portal']; ?>
                        </div>
                        <h1 class="h2 fw-bold mb-2"><?php echo $lang['customer_login']; ?></h1>
                        <p class="text-muted mb-5"><?php echo $lang['login_subtitle']; ?></p>
                    </div>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show mb-4" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form id="loginForm" class="login-form" method="POST">
                        <?php echo csrf_input(); ?>
                        <div class="mb-4">
                            <label for="username" class="form-label fw-bold"><?php echo $lang['username_email']; ?></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user-circle"></i></span>
                                <input type="text" class="form-control" id="username" name="username" placeholder="<?php echo $lang['placeholder_user']; ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label fw-bold"><?php echo $lang['password']; ?></label>
                                <a href="forgot_password.php" class="small text-gold text-decoration-none fw-bold mb-2" style="color: var(--primary-gold)"><?php echo $lang['forgot_pass']; ?></a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="<?php echo $lang['placeholder_pass']; ?>" required>
                                <button class="btn btn-outline-light border text-muted px-3" type="button" id="togglePassword" style="border-left: none !important;">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-check custom-check">
                                <input class="form-check-input" type="checkbox" id="rememberMe" name="remember_me">
                                <label class="form-check-label text-muted small" for="rememberMe"><?php echo $lang['remember_me']; ?></label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-gold mb-4">
                            <?php echo $lang['btn_signin']; ?><i class="fas fa-arrow-right ms-2"></i>
                        </button>
                        
                        <div class="text-center">
                            <p class="text-muted small"><?php echo $lang['no_account']; ?> <a href="register.php" class="text-danger fw-bold text-decoration-none"><?php echo $lang['register_here']; ?></a></p>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Image Section -->
            <div class="col-lg-5 col-xl-5 d-none d-lg-block">
                <div class="login-image">
                    <div class="promo-content">
                        <span class="badge bg-warning text-dark mb-3 px-3 py-2 rounded-pill fw-bold">Purity Guaranteed</span>
                        <h2><?php echo $lang['promo_title']; ?></h2>
                        <p class="mb-4"><?php echo $lang['promo_desc']; ?></p>
                        <ul class="list-unstyled">
                            <li class="mb-3 d-flex align-items-center"><i class="fas fa-check-circle me-3 text-warning"></i> <?php echo $lang['feat_1']; ?></li>
                            <li class="mb-3 d-flex align-items-center"><i class="fas fa-check-circle me-3 text-warning"></i> <?php echo $lang['feat_2']; ?></li>
                            <li class="mb-3 d-flex align-items-center"><i class="fas fa-check-circle me-3 text-warning"></i> <?php echo $lang['feat_3']; ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password Visibility Toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>
</body>
</html>
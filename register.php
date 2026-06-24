<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Ensure the $auth object exists if your auth.php doesn't automatically instantiate it.
// Many scripts use static calls like Auth::isLoggedIn() but instance calls like $auth->register().
if (!isset($auth) && class_exists('Auth')) {
    $auth = new Auth($conn);
}

// Check if already logged in
if (Auth::isLoggedIn()) {
    if (Auth::isAdmin()) {
        header('Location: admin/');
    } else {
        header('Location: customer/dashboard.php');
    }
    exit();
}

// Handle registration form submission
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    // Safely capture all form inputs (including the optional ones you missed)
    // Using ?? '' prevents "Undefined array key" warnings in PHP 8+
    $data = [
        'username'  => trim($_POST['username'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'password'  => $_POST['password'] ?? '',
        'full_name' => trim($_POST['full_name'] ?? ''),
        'phone'     => trim($_POST['phone'] ?? ''),
        'aadhar'    => trim($_POST['aadhar'] ?? ''),
        'pan'       => trim($_POST['pan'] ?? '')
    ];
    
    // Check if $auth variable is valid before proceeding
    if (isset($auth)) {
        $result = $auth->register($data);
        
        if ($result['success']) {
            // Auto login after registration
            $login_result = $auth->login($data['username'], $_POST['password']);
            if ($login_result['success']) {
                header('Location: customer/dashboard.php');
                exit();
            } else {
                $error = 'Registration successful but auto-login failed. Please login manually.';
                $success = true; // Still mark as success so the UI shows the success message
            }
        } else {
            $error = $result['message'] ?? $result['error'] ?? 'Registration failed. Please try again.';
        }
    } else {
        $error = 'System error: Authentication service unavailable.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Clienta Digigold</title>
    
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
            padding: 40px 20px;
        }

        h1, h2, h3, .logo-text {
            font-family: 'Playfair Display', serif;
        }

        .register-container { 
            max-width: 1200px; 
            width: 100%; 
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .register-card { 
            border: none; 
            border-radius: 12px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15); 
            overflow: hidden; 
            background: white;
            border: 1px solid rgba(180, 148, 31, 0.1);
        }

        .card-left { 
            padding: 50px; 
        }

        .logo-text { 
            font-size: 1.5rem; 
            font-weight: 700; 
            color: var(--primary-red);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748B;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .input-group-text {
            background: transparent;
            border-right: none;
            color: var(--primary-gold);
            border-color: #E2E8F0;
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
            padding: 16px;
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

        .register-image { 
            height: 100%; 
            background: linear-gradient(rgba(15, 23, 42, 0.85), rgba(136, 19, 55, 0.7)), 
                        url('https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=800&q=80'); 
            background-size: cover; 
            background-position: center;
            display: flex; 
            align-items: center; 
            padding: 60px; 
            color: white; 
        }

        .promo-content h2 {
            font-size: 2.8rem;
            margin-bottom: 25px;
            line-height: 1.2;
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

        .custom-check .form-check-input:checked {
            background-color: var(--primary-gold);
            border-color: var(--primary-gold);
        }

        @media (max-width: 992px) { 
            .register-image { display: none; } 
            .card-left { padding: 40px 25px; }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <!-- Top Actions -->
        <div class="mb-4 px-2">
            <a href="index.php" class="back-link">
                <i class="fas fa-chevron-left me-2"></i>Back to Home
            </a>
        </div>
        
        <div class="row g-0 register-card">
            <!-- Image Section -->
            <div class="col-lg-5 col-xl-5 d-none d-lg-block">
                <div class="register-image">
                    <div class="promo-content">
                        <span class="badge bg-warning text-dark mb-4 px-3 py-2 rounded-pill fw-bold">Exclusive Savings Community</span>
                        <h2>Start Your <br><span style="color: var(--accent-gold)">Legacy</span> Today</h2>
                        <p class="mb-5 opacity-75 fs-5">Join Madurai's most trusted gold savings circle. Experience transparency, security, and the pure joy of growing your wealth in gold.</p>
                        <ul class="list-unstyled">
                            <li class="mb-4 d-flex align-items-start">
                                <i class="fas fa-check-circle mt-1 me-3 text-warning"></i> 
                                <div>
                                    <h6 class="fw-bold m-0">Zero Making Charges</h6>
                                    <small class="opacity-75">On maturity of your savings plan.</small>
                                </div>
                            </li>
                            <li class="mb-4 d-flex align-items-start">
                                <i class="fas fa-check-circle mt-1 me-3 text-warning"></i> 
                                <div>
                                    <h6 class="fw-bold m-0">Live Rate Tracking</h6>
                                    <small class="opacity-75">Your savings grow with current market rates.</small>
                                </div>
                            </li>
                            <li class="mb-4 d-flex align-items-start">
                                <i class="fas fa-check-circle mt-1 me-3 text-warning"></i> 
                                <div>
                                    <h6 class="fw-bold m-0">BIS Hallmark Purity</h6>
                                    <small class="opacity-75">Guaranteed 22K gold for every gram saved.</small>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Form Section -->
            <div class="col-lg-7 col-xl-7">
                <div class="card-left">
                    <a href="index.php" class="logo-text">
                        <img src="assets/images/logo.png" alt="Thanga Roja Logo" height="40" class="me-2">
                        Clienta Digigold
                    </a>
                    
                    <h1 class="h2 fw-bold mb-2">Create Account</h1>
                    <p class="text-muted mb-4">Complete your details to begin your gold savings journey.</p>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger border-0 shadow-sm mb-4">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success border-0 shadow-sm mb-4">
                            <i class="fas fa-check-circle me-2"></i>Registration successful! <a href="login.php" class="fw-bold">Login here</a>.
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="registerForm">
                        <?php echo csrf_input(); ?>
                        <div class="row g-3">
                            <div class="col-md-6 mb-2">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                    <input type="text" class="form-control" id="full_name" name="full_name" placeholder="John Doe" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="username" class="form-label">Username *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-at"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" placeholder="johndoe24" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="email" class="form-label">Email Address *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="john@example.com" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="phone" class="form-label">Phone Number *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="+91 98765 43210" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="password" class="form-label">Create Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-check-double"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="••••••••" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="aadhar" class="form-label">Aadhar Number <span class="text-lowercase fw-normal">(Optional)</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-address-card"></i></span>
                                    <input type="text" class="form-control" id="aadhar" name="aadhar" placeholder="XXXX XXXX XXXX" value="<?php echo isset($_POST['aadhar']) ? htmlspecialchars($_POST['aadhar']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="pan" class="form-label">PAN Number <span class="text-lowercase fw-normal">(Optional)</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-credit-card"></i></span>
                                    <input type="text" class="form-control" id="pan" name="pan" placeholder="ABCDE1234F" value="<?php echo isset($_POST['pan']) ? htmlspecialchars($_POST['pan']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-12 mt-4">
                                <div class="form-check custom-check mb-4">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label text-muted small" for="terms">
                                        I agree to the <a href="term.php" class="text-danger fw-bold text-decoration-none">Terms and Conditions</a> and <a href="privacy.php" class="text-danger fw-bold text-decoration-none">Privacy Policy</a>
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-gold">
                                    Create My Account <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                                <p class="text-center mt-4 text-muted small">
                                    Already have an account? <a href="login.php" class="text-danger fw-bold text-decoration-none">Login here</a>
                                </p>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
    </script>
</body>
</html>
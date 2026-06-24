<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/session.php';

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$error = '';
$success = '';
$validToken = false;
$token = $_GET['token'] ?? '';

// Verify token
if ($token) {
    try {
        $stmt = $conn->prepare("SELECT id, reset_token_expires FROM users WHERE reset_token = ? AND user_type = 'customer' AND status = 'active'");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Check if token is expired
            $expires = strtotime($user['reset_token_expires']);
            $now = time();
            
            if ($expires > $now) {
                $validToken = true;
                $user_id = $user['id'];
            } else {
                $error = "Password reset link has expired. Please request a new one.";
            }
        } else {
            $error = "Invalid password reset link. Please request a new one.";
        }
    } catch (PDOException $e) {
        $error = "An error occurred. Please try again.";
        error_log("Reset password token check error: " . $e->getMessage());
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $validToken) {
    csrf_verify();
    
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate passwords
    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        try {
            // Hash the new password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update password and clear reset token
            $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            $success = "Password reset successfully! You can now login with your new password.";
            $validToken = false; // Token used, invalidate it
        } catch (PDOException $e) {
            $error = "Failed to reset password. Please try again.";
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | THANGA ROJA JEWELLERS</title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --bg-light: #F8FAFC;
        }
        
        body {
            background-color: var(--bg-light);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Inter', sans-serif;
            color: #1E293B;
        }
        
        .auth-container {
            max-width: 480px;
            width: 100%;
        }
        
        .auth-card {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 24px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
            padding: 40px;
        }
        
        .brand-logo {
            height: 60px;
            margin-bottom: 15px;
            object-fit: contain;
        }

        .brand-title {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: #111827;
            font-size: 1.8rem;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .brand-title span { color: var(--primary-gold); }
        
        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            border: 2px solid #F1F5F9;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s;
            background-color: #F8FAFC;
        }
        .form-control:focus {
            box-shadow: none;
            background-color: white;
            border-color: var(--primary-gold);
        }
        
        .input-group-text {
            background-color: #F8FAFC;
            border: 2px solid #F1F5F9;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: #94A3B8;
        }
        .form-control.with-icon { border-left: none; border-right: none; }
        
        .toggle-eye {
            background-color: #F8FAFC;
            border: 2px solid #F1F5F9;
            border-left: none;
            border-radius: 0 10px 10px 0;
            color: #94A3B8;
            padding: 0 15px;
            transition: all 0.3s;
        }
        .toggle-eye:hover { color: var(--primary-gold); background-color: white; }
        
        /* Magic border color matching for focus state */
        .form-control:focus + .toggle-eye,
        .input-group-text:has(+ .form-control:focus) {
            border-color: var(--primary-gold);
            background-color: white;
        }
        .input-group-text:has(+ .form-control:focus) {
            color: var(--primary-gold);
        }
        
        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 14px 20px;
            width: 100%;
            border: none;
            transition: 0.3s;
            font-size: 1rem;
            letter-spacing: 0.5px;
        }
        .btn-gold:hover {
            background: #9a7d1a;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(180, 148, 31, 0.2);
        }
        
        .password-strength {
            height: 6px;
            width: 0;
            background: #E2E8F0;
            transition: all 0.3s ease;
            margin-top: 8px;
            border-radius: 10px;
        }
        
        .strength-weak { width: 25%; background: #EF4444; }
        .strength-fair { width: 50%; background: #F59E0B; }
        .strength-good { width: 75%; background: #10B981; }
        .strength-strong { width: 100%; background: #059669; }
        
        .instruction-box {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 12px;
            font-size: 0.9rem;
            color: #475569;
            line-height: 1.5;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            color: #64748B;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: color 0.2s;
        }
        .back-link:hover { color: #0F172A; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="assets/images/logo.png" alt="TRJ Logo" class="brand-logo">
                <h3 class="brand-title">THANGA <span>ROJA</span> JEWELLERS</span></h3>
                <p class="text-muted small text-uppercase fw-bold" style="letter-spacing: 2px;">Reset Password</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger border-0 rounded-4 shadow-sm d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success border-0 rounded-4 shadow-sm d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <div><?php echo $success; ?></div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="login.php" class="btn btn-gold">
                        <i class="fas fa-sign-in-alt me-2"></i>Return to Login
                    </a>
                </div>
            <?php elseif ($validToken): ?>
                <div class="instruction-box">
                    <i class="fas fa-shield-alt me-2 text-primary" style="color: var(--primary-gold) !important;"></i>
                    Please establish a new, secure password for your account.
                </div>
                
                <form method="POST" action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" autocomplete="off">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label for="password" class="form-label">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control with-icon" id="password" name="password" 
                                   placeholder="Enter new password" required autocomplete="new-password">
                            <button class="btn toggle-eye" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength" id="passwordStrength"></div>
                        <div class="form-text mt-2">
                            <small id="passwordHelp" class="text-muted fw-medium">Password must be at least 8 characters long</small>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control with-icon" id="confirm_password" name="confirm_password" 
                                   placeholder="Re-enter new password" required autocomplete="new-password">
                            <button class="btn toggle-eye" type="button" id="toggleConfirmPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="form-text mt-2">
                            <small id="confirmPasswordHelp" class="fw-medium"></small>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-gold" id="submitBtn">
                        <i class="fas fa-key me-2"></i>Update Password
                    </button>
                </form>
            <?php else: ?>
                <div class="instruction-box border-warning bg-warning bg-opacity-10 text-dark">
                    <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
                    Unable to reset password. The link may be invalid or has expired. Please request a new recovery link.
                </div>
                
                <div class="d-grid gap-2 mt-4">
                    <a href="forgot_password.php" class="btn btn-gold">
                        <i class="fas fa-redo me-2"></i>Request New Link
                    </a>
                    <a href="login.php" class="btn btn-light border text-dark mt-2 fw-bold rounded-3 py-2">
                        <i class="fas fa-sign-in-alt me-2 text-muted"></i>Back to Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (togglePassword) {
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.querySelector('i').className = type === 'password' ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        }
        
        if (toggleConfirmPassword) {
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                this.querySelector('i').className = type === 'password' ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        }
        
        // Password strength meter
        if (password) {
            password.addEventListener('input', function() {
                const strengthBar = document.getElementById('passwordStrength');
                const helpText = document.getElementById('passwordHelp');
                const submitBtn = document.getElementById('submitBtn');
                const value = this.value;
                
                let strength = 0;
                let tips = [];
                
                // Check length
                if (value.length >= 8) {
                    strength += 1;
                } else {
                    tips.push("At least 8 characters");
                }
                
                // Check for mixed case
                if (value.match(/[a-z]/) && value.match(/[A-Z]/)) {
                    strength += 1;
                } else {
                    tips.push("Mix of uppercase and lowercase");
                }
                
                // Check for numbers
                if (value.match(/\d/)) {
                    strength += 1;
                } else {
                    tips.push("At least one number");
                }
                
                // Check for special characters
                if (value.match(/[^a-zA-Z\d]/)) {
                    strength += 1;
                } else {
                    tips.push("At least one special character");
                }
                
                // Update strength bar
                strengthBar.className = 'password-strength';
                if (value.length === 0) {
                    strengthBar.style.width = '0%';
                    helpText.textContent = "Password must be at least 8 characters long";
                    helpText.className = "text-muted fw-medium";
                } else if (value.length < 8) {
                    strengthBar.className += ' strength-weak';
                    helpText.textContent = "Too short - need at least 8 characters";
                    helpText.className = "text-danger fw-medium";
                } else if (strength <= 1) {
                    strengthBar.className += ' strength-weak';
                    helpText.textContent = "Weak password";
                    helpText.className = "text-danger fw-medium";
                } else if (strength === 2) {
                    strengthBar.className += ' strength-fair';
                    helpText.textContent = "Fair password";
                    helpText.className = "text-warning fw-medium text-dark";
                } else if (strength === 3) {
                    strengthBar.className += ' strength-good';
                    helpText.textContent = "Good password";
                    helpText.className = "text-success fw-medium";
                } else {
                    strengthBar.className += ' strength-strong';
                    helpText.textContent = "Strong password";
                    helpText.className = "text-success fw-medium";
                }
                
                // Update confirm password validation
                if (confirmPassword.value) {
                    validatePasswordMatch();
                }
            });
        }
        
        // Validate password match
        if (confirmPassword) {
            confirmPassword.addEventListener('input', validatePasswordMatch);
        }
        
        function validatePasswordMatch() {
            const helpText = document.getElementById('confirmPasswordHelp');
            const submitBtn = document.getElementById('submitBtn');
            
            if (confirmPassword.value.length === 0) {
                helpText.innerHTML = '';
                if (submitBtn) submitBtn.disabled = false;
            } else if (password.value !== confirmPassword.value) {
                helpText.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle me-1"></i> Passwords do not match</span>';
                if (submitBtn) submitBtn.disabled = true;
            } else {
                helpText.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i> Passwords match</span>';
                if (submitBtn) submitBtn.disabled = false;
            }
        }
    </script>
</body>
</html>
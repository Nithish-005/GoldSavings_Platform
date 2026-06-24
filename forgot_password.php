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
$showForm = true;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    csrf_verify();
    
    $email = trim($_POST['email']);
    
    // Validate email
    if (empty($email)) {
        $error = "Please enter your email address";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        try {
            // Check if email exists in database (customer only)
            $stmt = $conn->prepare("SELECT id, username, full_name, email FROM users WHERE email = ? AND user_type = 'customer' AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
                $stmt->execute([$reset_token, $expires_at, $user['id']]);
                
                // Create reset link
                $reset_link = SITE_URL . "/reset_password.php?token=" . $reset_token;
                
                // Try to use PHPMailer if available
                $usePHPMailer = false;
                
                // Check if PHPMailer files exist
                $phpmailerPath = __DIR__ . '/vendor/PHPMailer/src/';
                if (file_exists($phpmailerPath . 'Exception.php')) {
                    try {
                        require_once $phpmailerPath . 'Exception.php';
                        require_once $phpmailerPath . 'PHPMailer.php';
                        require_once $phpmailerPath . 'SMTP.php';
                        
                        $usePHPMailer = true;
                        
                        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                        
                        // Server settings
                        if (defined('SMTP_HOST') && !empty(SMTP_HOST)) {
                            // SMTP Configuration
                            $mail->isSMTP();
                            $mail->Host       = SMTP_HOST;
                            $mail->SMTPAuth   = true;
                            $mail->Username   = SMTP_USERNAME;
                            $mail->Password   = SMTP_PASSWORD;
                            $mail->SMTPSecure = SMTP_SECURE;
                            $mail->Port       = SMTP_PORT;
                            
                            // Debugging (optional)
                            // $mail->SMTPDebug = 2;
                            // $mail->Debugoutput = function($str, $level) {
                            //     error_log("PHPMailer: $str");
                            // };
                        } else {
                            // Use mail() function as fallback
                            $mail->isMail();
                        }
                        
                        // Recipients
                        $mail->setFrom(ADMIN_EMAIL, APP_NAME);
                        $mail->addAddress($user['email'], $user['full_name']);
                        $mail->addReplyTo(ADMIN_EMAIL, APP_NAME);
                        
                        // Content
                        $mail->isHTML(true);
                        $mail->Subject = APP_NAME . ' - Password Reset Request';
                        
                        // Email template (Updated colors to match new UI)
                        $email_content = '<!DOCTYPE html>
                        <html>
                        <head>
                            <meta charset="UTF-8">
                            <style>
                                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                                .header { background: linear-gradient(135deg, #881337, #be123c); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                                .content { background: #f8fafc; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e2e8f0; border-top: none; }
                                .button { display: inline-block; padding: 12px 24px; background: #B4941F; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; }
                                .footer { text-align: center; margin-top: 30px; color: #64748b; font-size: 12px; }
                                .code-box { background: #e2e8f0; padding: 12px; border-radius: 8px; word-break: break-all; font-family: monospace; font-size: 13px; color: #1e293b; }
                            </style>
                        </head>
                        <body>
                            <div class="container">
                                <div class="header">
                                    <h1>' . APP_NAME . '</h1>
                                    <h2>Password Reset Request</h2>
                                </div>
                                <div class="content">
                                    <p>Hello ' . htmlspecialchars($user['full_name']) . ',</p>
                                    <p>You have requested to reset your password for your ' . APP_NAME . ' account.</p>
                                    <p style="text-align: center; margin: 30px 0;">
                                        <a href="' . $reset_link . '" class="button">Reset Password</a>
                                    </p>
                                    <p>Or copy and paste this secure link into your browser:</p>
                                    <div class="code-box">
                                        ' . $reset_link . '
                                    </div>
                                    <p><strong>Important:</strong> This link will expire in 1 hour for your security.</p>
                                    <p>If you did not request this password reset, please ignore this email. Your account remains secure.</p>
                                    <div class="footer">
                                        <p>© ' . date('Y') . ' ' . APP_NAME . '. All rights reserved.</p>
                                        <p>This is an automated message, please do not reply to this email.</p>
                                    </div>
                                </div>
                            </div>
                        </body>
                        </html>';
                        
                        $mail->Body = $email_content;
                        
                        // Plain text version
                        $mail->AltBody = "Hello " . $user['full_name'] . ",\n\n" .
                                         "You have requested to reset your password for " . APP_NAME . ".\n\n" .
                                         "Reset Link: " . $reset_link . "\n\n" .
                                         "This link will expire in 1 hour.\n\n" .
                                         "If you did not request this password reset, please ignore this email.\n\n" .
                                         "Best regards,\n" . APP_NAME . " Team";
                        
                        $mail->send();
                        
                        $success = "Password reset link has been sent to your email! Please check your inbox (and spam folder).";
                        $showForm = false;
                        
                    } catch (Exception $e) {
                        // PHPMailer failed, fall back to simple mail()
                        $usePHPMailer = false;
                        error_log("PHPMailer Error: " . $e->getMessage());
                    }
                }
                
                // If PHPMailer not available or failed, use simple mail()
                if (!$usePHPMailer) {
                    $subject = APP_NAME . " - Password Reset Request";
                    
                    $message = '<!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                        <title>Password Reset</title>
                    </head>
                    <body style="font-family: Arial, sans-serif; line-height: 1.6;">
                        <div style="max-width: 600px; margin: 0 auto;">
                            <div style="background: linear-gradient(135deg, #881337, #be123c); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;">
                                <h1>' . APP_NAME . '</h1>
                                <h2>Password Reset Request</h2>
                            </div>
                            <div style="background: #f8fafc; padding: 30px; border: 1px solid #e2e8f0; border-top: none; border-radius: 0 0 10px 10px;">
                                <p>Hello ' . htmlspecialchars($user['full_name']) . ',</p>
                                <p>You have requested to reset your password for your ' . APP_NAME . ' account.</p>
                                <p style="text-align: center; margin: 30px 0;">
                                    <a href="' . $reset_link . '" style="display: inline-block; padding: 12px 24px; background: #B4941F; color: white; text-decoration: none; border-radius: 8px; font-weight: bold;">Reset Password</a>
                                </p>
                                <p>Or copy and paste this secure link into your browser:</p>
                                <p style="background: #e2e8f0; padding: 12px; border-radius: 8px; word-break: break-all; font-family: monospace; font-size: 13px; color: #1e293b;">
                                    ' . $reset_link . '
                                </p>
                                <p><strong>Important:</strong> This link will expire in 1 hour for your security.</p>
                                <p>If you did not request this password reset, please ignore this email.</p>
                                <div style="text-align: center; margin-top: 30px; color: #64748b; font-size: 12px;">
                                    <p>© ' . date('Y') . ' ' . APP_NAME . '</p>
                                </div>
                            </div>
                        </div>
                    </body>
                    </html>';
                    
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: " . APP_NAME . " <" . ADMIN_EMAIL . ">" . "\r\n";
                    $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
                    
                    if (mail($email, $subject, $message, $headers)) {
                        $success = "Password reset link has been sent to your email! Please check your inbox (and spam folder).";
                        $showForm = false;
                    } else {
                        // Even mail() failed, show link for manual use (development mode)
                        if (APP_ENV == 'development') {
                            $success = "Password reset link (for development):<br><a href='$reset_link' target='_blank'>$reset_link</a><br><br>";
                            $success .= "In production, this link would be emailed to you.";
                            $showForm = false;
                        } else {
                            $error = "Failed to send email. Please contact support.";
                        }
                    }
                }
            } else {
                // For security, don't reveal if email exists or not
                $success = "If your email exists in our system, you will receive a password reset link shortly.";
                $showForm = false;
            }
        } catch (PDOException $e) {
            $error = "An error occurred. Please try again later.";
            error_log("Forgot password error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | CLIENTA DIGIGOLD</title>
    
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
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s;
            background-color: #F8FAFC;
        }
        .form-control:focus {
            border-color: var(--primary-gold);
            box-shadow: none;
            background-color: white;
        }
        
        .input-group-text {
            background-color: #F8FAFC;
            border: 2px solid #F1F5F9;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: #94A3B8;
        }
        .form-control:focus + .input-group-text, 
        .input-group-text:has(+ .form-control:focus) {
            border-color: var(--primary-gold);
            color: var(--primary-gold);
            background-color: white;
        }
        .form-control.with-icon { border-left: none; }
        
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
        
        .back-link {
            display: inline-flex;
            align-items: center;
            margin-top: 25px;
            color: #64748B;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: color 0.2s;
        }
        .back-link:hover { color: #0F172A; }
        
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
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="assets/images/logo.png" alt="TRJ Logo" class="brand-logo">
                <h3 class="brand-title">CLIENTA <span>DIGIGOLD</span><span></h3>
                <p class="text-muted small text-uppercase fw-bold" style="letter-spacing: 2px;">Password Recovery</p>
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
            <?php endif; ?>
            
            <?php if ($showForm): ?>
                <div class="instruction-box">
                    <i class="fas fa-info-circle me-2 text-primary" style="color: var(--primary-gold) !important;"></i>
                    Enter the email address associated with your customer account to receive a secure recovery link.
                </div>
                
                <form method="POST" action="forgot_password.php" autocomplete="off">
                    <?php echo csrf_input(); ?>
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control with-icon" id="email" name="email" 
                                   placeholder="Enter your registered email" required autocomplete="off">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-paper-plane me-2"></i>Send Recovery Link
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="text-center">
                <a href="login.php" class="back-link">
                    <i class="fas fa-arrow-left me-2"></i>Return to Secure Login
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-focus email field
        document.addEventListener('DOMContentLoaded', function() {
            const emailField = document.getElementById('email');
            if (emailField) {
                emailField.focus();
            }
        });
    </script>
</body>
</html>
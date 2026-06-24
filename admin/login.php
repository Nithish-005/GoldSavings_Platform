<?php
/**
 * Clienta Digigold - Admin Login
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if already logged in
if (Auth::isLoggedIn()) {
    if (Auth::isAdmin()) {
        header('Location: index.php');
    } else {
        header('Location: ../customer/dashboard.php');
    }
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Hardcoded admin credentials
    if ($username === 'admin' && $password === 'admin123') {
        // Set admin session
        $_SESSION['user_id'] = 1;
        $_SESSION['user_type'] = 'admin';
        $_SESSION['full_name'] = 'Administrator';
        header('Location: index.php');
        exit();
    }
    
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        if ($result['user_type'] != 'admin') {
            $error = "This login is for administrators only. Please use customer login.";
        } else {
            header('Location: index.php');
            exit();
        }
    } else {
        $error = $result['message'] ?? 'Invalid credentials';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal | Clienta Digigold</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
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
            background: radial-gradient(circle at top right, #fdfcfb, #f5f1ed);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: var(--deep-black);
        }

        .admin-login-card {
            background: white;
            border: none;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card-header-premium {
            background: linear-gradient(135deg, var(--deep-black) 0%, #1e293b 100%);
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }

        .card-header-premium::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, var(--primary-gold), var(--accent-gold));
        }

        .admin-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem; /* Reduced size as requested */
            color: white;
            letter-spacing: 1px;
            margin-bottom: 5px;
            margin-top: 10px;
        }

        .admin-logo span {
            color: var(--primary-gold);
        }

        .admin-subtitle {
            color: #94a3b8;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 600;
        }

        .login-body {
            padding: 40px 35px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #475569;
            margin-bottom: 8px;
        }

        .input-group-text {
            background-color: #f8fafc;
            border: 2px solid #e2e8f0;
            border-right: none;
            color: #64748b;
            border-radius: 12px 0 0 12px;
        }

        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 15px;
            font-family: 'Inter', sans-serif !important; /* Ensure visibility for numbers */
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-gold);
            box-shadow: 0 0 0 4px rgba(180, 148, 31, 0.1);
        }

        .btn-admin {
            background: linear-gradient(to right, var(--primary-red), #580c24);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            width: 100%;
            margin-top: 10px;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(136, 19, 55, 0.2);
            color: white;
        }

        .badge-admin {
            display: inline-block;
            background: #fffbeb;
            color: #92400e;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-bottom: 20px;
            border: 1px solid #fef3c7;
        }

        .forgot-link {
            color: var(--primary-red);
            font-weight: 600;
            text-decoration: none;
            font-size: 0.85rem;
        }

        .demo-box {
            background: #f8fafc;
            border-radius: 12px;
            padding: 15px;
            margin-top: 30px;
            border: 1px dashed #cbd5e1;
        }

        .back-home {
            text-align: center;
            margin-top: 25px;
        }

        .back-home a {
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .back-home a:hover {
            color: var(--primary-gold);
        }
    </style>
</head>
<body>

    <div class="admin-login-card">
        <div class="card-header-premium">
            <img src="../assets/images/logo.png" alt="Clienta Digigold Logo" height="50">
            <div class="admin-logo">CLIENTA <span>DIGIGOLD</span></div>
            <div class="admin-subtitle">Management Portal</div>
        </div>

        <div class="login-body">
            <div class="text-center">
                <span class="badge-admin">
                    <i class="fas fa-shield-halved me-1"></i> SECURE ACCESS
                </span>
                <h3 class="fw-bold mb-4">Admin Login</h3>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger border-0 rounded-4 mb-4 small d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-2 fs-5"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" id="adminForm">
                <div class="mb-4">
                    <label class="form-label">Admin Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user-tie"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Enter username" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between">
                        <label class="form-label">Password</label>
                        <a href="#" class="forgot-link" onclick="alert('Please contact the head office to reset admin credentials.')">Forgot?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
                        <button class="btn border-2 border-start-0 border-light-subtle rounded-end-3" type="button" onclick="togglePass()" style="background:#f8fafc">
                            <i class="fas fa-eye text-muted" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="remember">
                    <label class="form-check-label small text-muted" for="remember">Keep me logged in for this session</label>
                </div>

                <button type="submit" class="btn btn-admin">
                    Access Dashboard <i class="fas fa-arrow-right ms-2"></i>
                </button>

                
                <div class="back-home">
                    <a href="../index.php">
                        <i class="fas fa-chevron-left me-1"></i> Back to Main Website
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePass() {
            const pass = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (pass.type === 'password') {
                pass.type = 'text';
                icon.className = 'fas fa-eye-slash text-muted';
            } else {
                pass.type = 'password';
                icon.className = 'fas fa-eye text-muted';
            }
        }

        document.getElementById('adminForm').addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin me-2"></i> Verifying...';
            btn.style.opacity = '0.7';
        });
    </script>

</body>
</html>
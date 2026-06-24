<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/lang.php'; // Multi-language support

// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    csrf_verify();
    
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $pincode = $_POST['pincode'];
    $aadhar_number = $_POST['aadhar_number'];
    $pan_number = $_POST['pan_number'];
    $date_of_birth = $_POST['date_of_birth'];
    
    try {
        $stmt = $conn->prepare("
            UPDATE users 
            SET full_name = ?, email = ?, phone = ?, address = ?, city = ?, pincode = ?, 
                aadhar_number = ?, pan_number = ?, date_of_birth = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $full_name, $email, $phone, $address, $city, $pincode, 
            $aadhar_number, $pan_number, $date_of_birth, $customer_id
        ]);
        
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        
        Session::setFlash('success', $lang['profile_updated'] ?? 'Profile updated successfully!');
        header('Location: profile.php');
        exit();
        
    } catch(PDOException $e) {
        $error = 'Update failed: ' . $e->getMessage();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $password_error = $lang['pass_mismatch'] ?? 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $password_error = $lang['pass_min_error'] ?? 'Password must be at least 6 characters';
    } else {
        if (password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $customer_id]);
            Session::setFlash('success', $lang['pass_success'] ?? 'Password changed successfully!');
            header('Location: profile.php');
            exit();
        } else {
            $password_error = $lang['current_pass_error'] ?? 'Current password is incorrect';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['my_profile']; ?> | <?php echo APP_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
            color: #1E293B;
            background-color: var(--soft-white);
            padding-bottom: 90px;
        }

        h1, h2, h3, h4, h5, .premium-font {
            font-family: 'Playfair Display', serif;
        }

        /* Clarity for Numbers and Data */
        .num-value, .form-control-premium {
            font-family: 'Inter', sans-serif !important;
        }

        /* --- Header / Top Bar --- */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-gold));
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            opacity: 0.9;
        }
        .back-btn:hover { opacity: 1; color: white; transform: translateX(-3px); transition: 0.3s; }

        .avatar-circle-lg {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: white;
            color: var(--primary-red);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 2rem;
            border: 4px solid rgba(180, 148, 31, 0.2);
            margin: 0 auto 15px;
            font-family: 'Playfair Display', serif;
        }

        /* --- Tabs --- */
        .nav-pills-premium {
            background: #f1f5f9;
            padding: 5px;
            border-radius: 50px;
            margin-bottom: 25px;
        }
        .nav-pills-premium .nav-link {
            border-radius: 50px;
            color: #64748B;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 10px 20px;
        }
        .nav-pills-premium .nav-link.active {
            background-color: white;
            color: var(--primary-red);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        /* --- Cards --- */
        .premium-card {
            background: white;
            border-radius: 15px;
            border: 1px solid rgba(180, 148, 31, 0.1);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            overflow: hidden;
        }

        /* --- Form Styling --- */
        .form-label-premium {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
            color: #64748B;
            margin-bottom: 6px;
        }
        .form-control-premium {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
            font-weight: 500;
            font-size: 0.95rem;
        }
        .form-control-premium:focus {
            background-color: white;
            border-color: var(--primary-gold);
            box-shadow: 0 0 0 3px rgba(180, 148, 31, 0.1);
        }

        .btn-gold {
            background: linear-gradient(135deg, #B4941F 0%, #E5C766 50%, #B4941F 100%);
            background-size: 200% auto;
            color: white;
            border: none;
            padding: 12px 25px;
            font-weight: 700;
            border-radius: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.5s;
        }
        .btn-gold:hover { background-position: right center; color: white; transform: translateY(-2px); }

        /* --- PWA Nav --- */
        .pwa-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(180, 148, 31, 0.15);
            display: flex; padding: 12px 0; z-index: 2000;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.05);
        }
        .pwa-nav-item { flex: 1; text-align: center; color: #94A3B8; text-decoration: none; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; }
        .pwa-nav-item i { display: block; font-size: 1.3rem; margin-bottom: 4px; }
        .pwa-nav-item.active { color: var(--primary-red); }

        .lang-switch {
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            border: 1px solid white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-chevron-left me-2"></i> Dashboard
                </a>
                
                <!-- Added Logo & Title -->
                <div class="d-flex align-items-center">
                    <img src="../assets/images/logo.png" alt="Logo" height="30" class="me-2">
                    <h5 class="mb-0 fw-bold d-none d-sm-block text-white"><?php echo $lang['my_profile']; ?></h5>
                </div>

                <div class="d-flex align-items-center">
                    <a href="?lang=<?php echo $current_lang == 'en' ? 'ta' : 'en'; ?>" class="lang-switch me-3">
                        <?php echo $current_lang == 'en' ? 'தமிழ்' : 'English'; ?>
                    </a>
                    
                    <!-- Added Logout Icon -->
                    <a href="../logout.php" class="text-white me-3 d-none d-md-block" title="<?php echo $lang['logout'] ?? 'Logout'; ?>">
                        <i class="fas fa-power-off"></i>
                    </a>

                    <div class="avatar-circle-sm bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; color: var(--primary-red); font-weight: 700; font-size: 0.8rem;">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php Session::displayFlash(); ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Profile Summary Sidebar -->
            <div class="col-lg-4 mb-4">
                <div class="premium-card p-4 text-center">
                    <div class="avatar-circle-lg">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <h4 class="premium-font text-dark mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                    <p class="text-muted small mb-4"><?php echo htmlspecialchars($user['email']); ?></p>
                    
                    <div class="list-group list-group-flush text-start border-top pt-2">
                        <div class="list-group-item border-0 px-0 py-3">
                            <label class="form-label-premium d-block"><?php echo $lang['customer_id']; ?></label>
                            <span class="fw-bold text-dark num-value">TRJ-<?php echo str_pad($user['id'], 5, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="list-group-item border-0 px-0 py-3">
                            <label class="form-label-premium d-block"><?php echo $lang['phone']; ?></label>
                            <span class="fw-bold text-dark num-value"><?php echo htmlspecialchars($user['phone'] ?? $lang['not_provided']); ?></span>
                        </div>
                        <div class="list-group-item border-0 px-0 py-3">
                            <label class="form-label-premium d-block"><?php echo $lang['member_since']; ?></label>
                            <span class="fw-bold text-dark num-value"><?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div class="list-group-item border-0 px-0 py-3">
                            <label class="form-label-premium d-block"><?php echo $lang['status']; ?></label>
                            <span class="badge bg-success-subtle text-success px-3 rounded-pill">BIS Hallmark Verified</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 pt-3 border-top d-grid">
                        <a href="../logout.php" class="btn btn-outline-danger rounded-pill">
                            <i class="fas fa-sign-out-alt me-2"></i><?php echo $lang['logout']; ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tabbed Forms -->
            <div class="col-lg-8">
                <ul class="nav nav-pills nav-pills-premium nav-fill" id="profileTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="edit-profile-tab" data-bs-toggle="tab" data-bs-target="#edit-profile" type="button">
                            <i class="fas fa-user-edit me-2"></i><?php echo $lang['edit_profile']; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="change-password-tab" data-bs-toggle="tab" data-bs-target="#change-password" type="button">
                            <i class="fas fa-lock me-2"></i><?php echo $lang['change_password']; ?>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="profileTabContent">
                    <!-- Personal Info Tab -->
                    <div class="tab-pane fade show active" id="edit-profile">
                        <div class="premium-card p-4">
                            <h5 class="premium-font border-bottom pb-3 mb-4 text-dark"><?php echo $lang['personal_info']; ?></h5>
                            <form method="POST">
                                <?php echo csrf_input(); ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['full_name']; ?> *</label>
                                        <input type="text" class="form-control form-control-premium" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['email']; ?> *</label>
                                        <input type="email" class="form-control form-control-premium" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['phone']; ?> *</label>
                                        <input type="tel" class="form-control form-control-premium" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['dob']; ?></label>
                                        <input type="date" class="form-control form-control-premium" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label-premium"><?php echo $lang['address']; ?></label>
                                        <textarea class="form-control form-control-premium" name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['city']; ?></label>
                                        <input type="text" class="form-control form-control-premium" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['pincode']; ?></label>
                                        <input type="text" class="form-control form-control-premium" name="pincode" value="<?php echo htmlspecialchars($user['pincode'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['aadhar']; ?></label>
                                        <input type="text" class="form-control form-control-premium" name="aadhar_number" value="<?php echo htmlspecialchars($user['aadhar_number'] ?? ''); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium"><?php echo $lang['pan']; ?></label>
                                        <input type="text" class="form-control form-control-premium" name="pan_number" value="<?php echo htmlspecialchars($user['pan_number'] ?? ''); ?>">
                                    </div>
                                    <div class="col-12 mt-4 pt-2 border-top text-end">
                                        <button type="submit" name="update_profile" class="btn btn-gold px-5 shadow-sm">
                                            <i class="fas fa-save me-2"></i><?php echo $lang['update_btn']; ?>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="change-password">
                        <div class="premium-card p-4">
                            <h5 class="premium-font border-bottom pb-3 mb-4 text-dark"><?php echo $lang['change_password']; ?></h5>
                            
                            <?php if (isset($password_error)): ?>
                                <div class="alert alert-danger border-0 small mb-4">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $password_error; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST">
                                <div class="mb-4">
                                    <label class="form-label-premium"><?php echo $lang['current_pass']; ?> *</label>
                                    <input type="password" class="form-control form-control-premium" name="current_password" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label-premium"><?php echo $lang['new_pass']; ?> *</label>
                                    <input type="password" class="form-control form-control-premium" name="new_password" required>
                                    <small class="text-muted d-block mt-1" style="font-size: 0.65rem;"><?php echo $lang['pass_min']; ?></small>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label-premium"><?php echo $lang['confirm_pass']; ?> *</label>
                                    <input type="password" class="form-control form-control-premium" name="confirm_password" required>
                                </div>
                                
                                <div class="bg-light p-3 rounded-3 mb-4">
                                    <h6 class="small fw-bold text-dark mb-2"><i class="fas fa-shield-alt text-warning me-2"></i>Security Tips:</h6>
                                    <ul class="mb-0 small text-muted">
                                        <li>Must be at least 6 characters long</li>
                                        <li>Use combinations of letters and numbers for safety</li>
                                    </ul>
                                </div>
                                
                                <div class="text-end border-top pt-4">
                                    <button type="submit" name="change_password" class="btn btn-gold px-5 shadow-sm">
                                        <i class="fas fa-key me-2"></i>Update Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
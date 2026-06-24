<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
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
            $full_name,
            $email,
            $phone,
            $address,
            $city,
            $pincode,
            $aadhar_number,
            $pan_number,
            $date_of_birth,
            $customer_id
        ]);
        
        // Update session
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        
        Session::setFlash('success', 'Profile updated successfully!');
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
        $password_error = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $password_error = 'Password must be at least 6 characters';
    } else {
        // Verify current password
        if (password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $customer_id]);
            
            Session::setFlash('success', 'Password changed successfully!');
            header('Location: profile.php');
            exit();
        } else {
            $password_error = 'Current password is incorrect';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-red: #DC2626;
            --primary-amber: #F59E0B;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 70px;
            background-color: #f8f9fa;
        }
        
        .profile-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #b91c1c, #d97706);
        }
        
        .nav-tabs .nav-link.active {
            border-bottom: 3px solid var(--primary-red);
            color: var(--primary-red);
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            margin: 0 auto;
        }
        
         .pwa-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: white;
            box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
        }
        
        .pwa-nav-item {
            text-align: center;
            color: var(--text-gray);
            text-decoration: none;
            flex: 1;
            padding: 8px 0;
            transition: all 0.3s ease;
        }

        .pwa-nav-item.active {
            color: var(--primary-red);
        }

        .pwa-nav-item i {
            font-size: 1.2rem;
            display: block;
            margin-bottom: 4px;
        }

        .pwa-nav-item span {
            font-size: 0.8rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <nav class="navbar navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
            <h4 class="mb-0">My Profile</h4>
        </div>
    </nav>

    <div class="container mt-4">
        <?php Session::displayFlash(); ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="profile-card">
                    <div class="card-body text-center">
                        <div class="profile-avatar mb-3">
                            <?php 
                            $initials = strtoupper(substr($user['full_name'], 0, 2));
                            echo $initials;
                            ?>
                        </div>
                        <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        
                        <div class="list-group list-group-flush text-start">
                            <div class="list-group-item border-0">
                                <small class="text-muted">Customer ID</small>
                                <div class="fw-bold"><?php echo strtoupper(substr($user['username'], 0, 5)) . $user['id']; ?></div>
                            </div>
                            <div class="list-group-item border-0">
                                <small class="text-muted">Phone</small>
                                <div class="fw-bold"><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></div>
                            </div>
                            <div class="list-group-item border-0">
                                <small class="text-muted">Member Since</small>
                                <div class="fw-bold"><?php echo Functions::formatDate($user['created_at']); ?></div>
                            </div>
                            <div class="list-group-item border-0">
                                <small class="text-muted">Status</small>
                                <div>
                                    <span class="badge bg-success">Active</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8 mb-4">
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="profileTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="edit-profile-tab" data-bs-toggle="tab" data-bs-target="#edit-profile" type="button">
                            Edit Profile
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="change-password-tab" data-bs-toggle="tab" data-bs-target="#change-password" type="button">
                            Change Password
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="profileTabContent">
                    <!-- Edit Profile Tab -->
                    <div class="tab-pane fade show active" id="edit-profile">
                        <div class="profile-card">
                            <div class="card-body">
                                <h5 class="card-title mb-4">Personal Information</h5>
                                
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Full Name *</label>
                                            <input type="text" class="form-control" name="full_name" 
                                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email *</label>
                                            <input type="email" class="form-control" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone *</label>
                                            <input type="tel" class="form-control" name="phone" 
                                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" class="form-control" name="date_of_birth" 
                                                   value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-12 mb-3">
                                            <label class="form-label">Address</label>
                                            <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">City</label>
                                            <input type="text" class="form-control" name="city" 
                                                   value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Pincode</label>
                                            <input type="text" class="form-control" name="pincode" 
                                                   value="<?php echo htmlspecialchars($user['pincode'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Aadhar Number</label>
                                            <input type="text" class="form-control" name="aadhar_number" 
                                                   value="<?php echo htmlspecialchars($user['aadhar_number'] ?? ''); ?>">
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">PAN Number</label>
                                            <input type="text" class="form-control" name="pan_number" 
                                                   value="<?php echo htmlspecialchars($user['pan_number'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="update_profile" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password Tab -->
                    <div class="tab-pane fade" id="change-password">
                        <div class="profile-card">
                            <div class="card-body">
                                <h5 class="card-title mb-4">Change Password</h5>
                                
                                <?php if (isset($password_error)): ?>
                                    <div class="alert alert-danger"><?php echo $password_error; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Current Password *</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">New Password *</label>
                                        <input type="password" class="form-control" name="new_password" required>
                                        <small class="text-muted">Minimum 6 characters</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password *</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <h6><i class="fas fa-info-circle me-2"></i>Password Requirements:</h6>
                                        <ul class="mb-0 small">
                                            <li>Minimum 6 characters</li>
                                            <li>Use a combination of letters and numbers</li>
                                            <li>Avoid common passwords</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="change_password" class="btn btn-primary">
                                            <i class="fas fa-key me-2"></i>Change Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="pwa-nav">
        <a href="dashboard.php" class="pwa-nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="schemes.php" class="pwa-nav-item">
            <i class="fas fa-gem"></i>
            <span>Schemes</span>
        </a>
        <a href="payments.php" class="pwa-nav-item">
            <i class="fas fa-rupee-sign"></i>
            <span>Pay</span>
        </a>
        <a href="profile.php" class="pwa-nav-item active">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
        <a href="../logout.php" class="pwa-nav-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
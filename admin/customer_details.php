<?php
/**
 * Clienta Digigold - Customer Detailed Analysis (Premium UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Suppress warnings in case email config constants are already defined in config.php
@require_once '../includes/email.php'; 

// Initialize functions
$functions = new Functions($conn);

// Check admin access
Session::requireAdmin();

// Check if customer ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: customers.php');
    exit();
}

$customer_id = $_GET['id'];

// Get customer details with comprehensive stats
$stmt = $conn->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.customer_id = u.id AND cs.status = 'active') as active_schemes,
           (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.customer_id = u.id AND cs.status = 'completed') as completed_schemes,
           (SELECT SUM(p.amount) FROM payments p WHERE p.customer_id = u.id AND p.status = 'completed') as total_investment,
           (SELECT SUM(p.amount) FROM payments p WHERE p.customer_id = u.id AND p.status = 'pending') as pending_amount,
           (SELECT MAX(p.payment_date) FROM payments p WHERE p.customer_id = u.id AND p.status = 'completed') as last_payment
    FROM users u 
    WHERE u.id = ? AND u.user_type = 'customer'
");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: customers.php');
    exit();
}

// Get customer's schemes
$schemes_stmt = $conn->prepare("
    SELECT cs.*, s.scheme_name, s.scheme_code, s.scheme_type, s.tenure_months, s.gold_per_month
    FROM customer_schemes cs
    JOIN schemes s ON cs.scheme_id = s.id
    WHERE cs.customer_id = ?
    ORDER BY cs.enrollment_date DESC
");
$schemes_stmt->execute([$customer_id]);
$customer_schemes = $schemes_stmt->fetchAll();

// Get customer's recent payments
$payments_stmt = $conn->prepare("
    SELECT p.*, s.scheme_name, s.scheme_code
    FROM payments p
    JOIN schemes s ON p.scheme_id = s.id
    WHERE p.customer_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 10
");
$payments_stmt->execute([$customer_id]);
$payments = $payments_stmt->fetchAll();

// Handle Actions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_scheme'])) {
        $scheme_id = $_POST['scheme_id'];
        $check_stmt = $conn->prepare("SELECT id FROM customer_schemes WHERE customer_id = ? AND scheme_id = ? AND status = 'active'");
        $check_stmt->execute([$customer_id, $scheme_id]);
        
        if ($check_stmt->rowCount() == 0) {
            $scheme_query = $conn->prepare("SELECT * FROM schemes WHERE id = ?");
            $scheme_query->execute([$scheme_id]);
            $scheme_data = $scheme_query->fetch();
            
            if ($scheme_data) {
                try {
                    $enroll_stmt = $conn->prepare("INSERT INTO customer_schemes (customer_id, scheme_id, enrollment_date, start_date, monthly_amount, tenure_months, next_payment_date, status) VALUES (?, ?, CURDATE(), CURDATE(), ?, ?, DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'active')");
                    $enroll_stmt->execute([$customer_id, $scheme_id, $scheme_data['monthly_amount'], $scheme_data['tenure_months']]);
                    $success_message = 'Customer enrolled in new scheme successfully!';
                    header("Refresh:1");
                } catch(Exception $e) { 
                    $error_message = 'Enrollment failed.'; 
                }
            }
        } else { 
            $error_message = 'Customer already active in this scheme.'; 
        }
    } elseif (isset($_POST['send_welcome_email'])) {
        // --- Manual Trigger for Welcome Email ---
        try {
            $placeholder_password = '******** (Stored Securely)'; 
            
            // 1. If you defined a function in email.php, it will use that.
            if (function_exists('sendWelcomeEmail')) {
                sendWelcomeEmail($customer['email'], $customer['full_name'], $placeholder_password);
                $success_message = 'Welcome email sent successfully to ' . htmlspecialchars($customer['email']) . '!';
            } 
            // 2. Otherwise, it uses this inline fallback using your defined constants.
            else {
                // Try to load PHPMailer
                if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                    if (file_exists('../vendor/autoload.php')) {
                        require_once '../vendor/autoload.php';
                    } elseif (file_exists('../includes/PHPMailer/src/PHPMailer.php')) {
                        require_once '../includes/PHPMailer/src/Exception.php';
                        require_once '../includes/PHPMailer/src/PHPMailer.php';
                        require_once '../includes/PHPMailer/src/SMTP.php';
                    }
                }

                if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    
                    $mail->isSMTP();
                    $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : '';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
                    $mail->Password   = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
                    $mail->SMTPSecure = defined('SMTP_SECURE') ? SMTP_SECURE : 'tls';
                    $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
                    
                    $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'noreply@clientadigigold.com';
                    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Clienta Digigold';
                    
                    $mail->setFrom($fromEmail, $fromName);
                    $mail->addAddress($customer['email'], $customer['full_name']);
                    
                    $mail->isHTML(true);
                    $mail->Subject = 'Welcome to Clienta Digigold!';
                    $currentYear = date('Y');
                    $mail->Body    = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; color: #333; background-color: #ffffff;'>
                            <div style='background-color: #881337; padding: 30px 20px; text-align: center; color: white;'>
                                <h1 style='margin: 0; font-size: 22px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;'>CLIENTA DIGIGOLD</h1>
                                <p style='margin: 10px 0 0 0; font-size: 16px;'>Welcome to Our Family</p>
                            </div>
                            
                            <div style='padding: 30px 30px;'>
                                <p style='margin-top: 0; font-size: 14px;'>Hello {$customer['full_name']} ,</p>
                                <p style='font-size: 14px; line-height: 1.5;'>Your customer account has been successfully created at CLIENTA DIGIGOLD.</p>
                                
                                <div style='text-align: center; margin: 35px 0;'>
                                    <a href='#' style='background-color: #B4941F; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; display: inline-block;'>Login to Account</a>
                                </div>
                                
                                <p style='font-size: 14px;'>Here are your secure credentials:</p>
                                <div style='background-color: #f0f7ff; border: 1px solid #cce3fd; padding: 15px; border-radius: 5px; margin-bottom: 25px; color: #0056b3; font-size: 14px;'>
                                    <p style='margin: 0 0 8px 0;'><strong>Email:</strong> {$customer['email']}</p>
                                    <p style='margin: 0;'><strong>Password:</strong> {$placeholder_password}</p>
                                </div>
                                
                                <p style='font-size: 13px; font-weight: bold; color: #333;'>Important: Please log in and change your password as soon as possible for your security.</p>
                                <p style='font-size: 13px; color: #333;'>If you did not request this account, please ignore this email. Your information remains secure.</p>
                            </div>
                            
                            <div style='padding: 20px; text-align: center; font-size: 11px; color: #666; border-top: 1px solid #eee;'>
                                <p style='margin: 0 0 5px 0;'>&copy; {$currentYear} CLIENTA DIGIGOLD. All rights reserved.</p>
                                <p style='margin: 0;'>This is an automated message, please do not reply to this email.</p>
                            </div>
                        </div>
                    ";
                    
                    $mail->send();
                    $success_message = 'Welcome email sent successfully to ' . htmlspecialchars($customer['email']) . '!';
                } else {
                    $error_message = 'Failed to load PHPMailer. Cannot send email.';
                }
            }
        } catch (Exception $e) {
            $error_message = 'Failed to send email. Please check server configurations. Error: ' . $e->getMessage();
            error_log("Manual welcome email trigger failed: " . $e->getMessage());
        }
    }
}

// Get available schemes
$available_schemes = $conn->query("SELECT id, scheme_name FROM schemes WHERE status = 'active'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Intelligence | CLIENTA DIGIGOLD</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --sidebar-bg: #1F2937;
            --sidebar-active: #374151;
            --accent-orange: #F59E0B;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1E293B;
            overflow-x: hidden;
        }

        .currency, .number-display, .table td, .stat-value, .quick-stat-val {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

        /* Sidebar Styling */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 25px 20px;
            background: #111827;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-brand {
            font-size: 1rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            white-space: nowrap;
        }
        .sidebar-brand span { color: var(--primary-gold); }

        .nav-link {
            color: #D1D5DB !important;
            padding: 15px 25px;
            font-weight: 500;
            transition: 0.2s;
            display: flex;
            align-items: center;
            border-left: 5px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: var(--sidebar-active);
            border-left-color: var(--accent-orange);
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1.1rem; }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
        }

        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Stat Cards Redesign */
        .stat-card {
            border-radius: 20px;
            padding: 25px;
            color: white;
            border: none;
            transition: 0.3s;
            height: 100%;
            position: relative;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .card-red { background: linear-gradient(135deg, #881337 0%, #be123c 100%); }
        .card-gold { background: linear-gradient(135deg, #B4941F 0%, #d4af37 100%); }
        .card-purple { background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%); }
        .card-blue { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); }

        .stat-value { font-size: 1.8rem; font-weight: 700; margin-bottom: 2px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.85; }

        /* Detail Cards */
        .card-premium {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            margin-bottom: 25px;
        }
        .card-header-premium {
            background-color: #F8FAFC;
            padding: 18px 25px;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Info Display */
        .info-label { color: #64748B; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; margin-bottom: 4px; letter-spacing: 0.5px; }
        .info-value { color: #1E293B; font-weight: 700; font-size: 0.95rem; margin-bottom: 20px; }

        /* Action Buttons Styling */
        .action-btn-group {
            display: flex;
            gap: 0;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            overflow: hidden;
            width: fit-content;
        }
        .action-btn {
            background: white;
            border: none;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            border-right: 1px solid #E2E8F0;
            text-decoration: none;
        }
        .action-btn:last-child { border-right: none; }
        .action-btn:hover { background-color: #F8FAFC; }
        .btn-edit { color: #2563EB; }
        .btn-archive { color: #DC2626; }
        .btn-view { color: #0891B2; }

        /* Quick Action Buttons Redesign */
        .btn-quick-action {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            text-decoration: none;
            transition: 0.3s;
            font-size: 0.9rem;
        }
        .btn-history { background: linear-gradient(to right, #ea4335, #fbbc05); color: white; border: none; }
        .btn-history:hover { opacity: 0.9; transform: translateY(-2px); color: white; box-shadow: 0 4px 12px rgba(234, 67, 53, 0.2); }
        
        .btn-outline-blue { background: white; color: #3b82f6; border: 2px solid #3b82f6; }
        .btn-outline-blue:hover { background: #EFF6FF; transform: translateY(-2px); }

        /* Table Styling */
        .table thead th {
            background-color: #F8FAFC;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            color: #64748B;
            border-bottom: 2px solid #E2E8F0;
            padding: 15px;
        }
        .table tbody td { padding: 15px; vertical-align: middle; }

        /* Progress Bar */
        .progress { height: 8px; background-color: #F1F5F9; border-radius: 10px; }
        .progress-bar { background: linear-gradient(to right, var(--primary-gold), var(--accent-orange)); border-radius: 10px; }

        .badge-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.65rem;
            text-transform: uppercase;
            display: inline-block;
        }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 20px;
            border: none;
            transition: 0.3s;
        }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: translateY(-1px); }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <a href="customers.php" class="btn btn-light border btn-sm me-3 px-3 rounded-pill"><i class="fas fa-arrow-left me-2"></i>Back</a>
                <h4 class="fw-bold m-0 text-dark">Customer Intelligence</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-dark btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#editCustomerModal">
                    <i class="fas fa-user-edit me-1"></i> Update Profile
                </button>
                <span class="badge bg-light text-dark border px-3 py-2 number-display d-none d-md-block"><?php echo date('l, F j, Y'); ?></span>
            </div>
        </div>

        <?php if ($success_message): ?><div class="alert alert-success border-0 rounded-4 shadow-sm"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert alert-danger border-0 rounded-4 shadow-sm"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-red">
                    <div class="stat-value"><?php echo $customer['active_schemes']; ?></div>
                    <div class="stat-label">Active Schemes</div>
                    <i class="fas fa-gem position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-gold">
                    <div class="stat-value currency">₹<?php echo number_format($customer['total_investment'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Invested</div>
                    <i class="fas fa-coins position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-purple">
                    <div class="stat-value currency">₹<?php echo number_format($customer['pending_amount'] ?? 0, 0); ?></div>
                    <div class="stat-label">Pending Dues</div>
                    <i class="fas fa-clock position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue">
                    <div class="stat-value"><?php echo $customer['completed_schemes']; ?></div>
                    <div class="stat-label">Plans Completed</div>
                    <i class="fas fa-check-double position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-premium shadow-sm">
                    <div class="card-header-premium">
                        <span>Enrolled Savings Plans</span>
                    </div>
                    <div class="p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Scheme Name</th>
                                        <th>Installment</th>
                                        <th>Progress</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($customer_schemes as $cs): 
                                        $progress = ($cs['paid_months'] / $cs['tenure_months']) * 100;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark small"><?php echo htmlspecialchars($cs['scheme_name']); ?></div>
                                            <div class="text-muted extra-small number-display" style="font-size: 0.7rem"><?php echo htmlspecialchars($cs['scheme_code']); ?></div>
                                        </td>
                                        <td class="fw-bold currency">₹<?php echo number_format($cs['monthly_amount'], 0); ?></td>
                                        <td>
                                            <div class="progress mb-1"><div class="progress-bar" style="width: <?php echo $progress; ?>%"></div></div>
                                            <div class="small text-muted number-display" style="font-size: 0.75rem"><?php echo $cs['paid_months']; ?> / <?php echo $cs['tenure_months']; ?> Mos</div>
                                        </td>
                                        <td class="text-end">
                                            <div class="action-btn-group">
                                                <a href="#" class="action-btn btn-edit" title="Edit Enrollment"><i class="fas fa-edit"></i></a>
                                                <a href="scheme_details.php?id=<?php echo $cs['scheme_id']; ?>" class="action-btn btn-view" title="View Passbook"><i class="fas fa-eye"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-premium shadow-sm">
                    <div class="card-header-premium">
                        <span>Personal & KYC Profile</span>
                    </div>
                    <div class="p-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Full Legal Name</div>
                                <div class="info-value"><?php echo htmlspecialchars($customer['full_name']); ?></div>
                                <div class="info-label">Mobile Number</div>
                                <div class="info-value number-display"><?php echo htmlspecialchars($customer['phone']); ?></div>
                                <div class="info-label">Email Identity</div>
                                <div class="info-value small"><?php echo htmlspecialchars($customer['email']); ?></div>
                            </div>
                            <div class="col-md-6 border-start ps-md-4">
                                <div class="info-label">Aadhar Document</div>
                                <div class="info-value number-display"><?php echo htmlspecialchars($customer['aadhar_number'] ?: 'Unverified'); ?></div>
                                <div class="info-label">Permanent PAN</div>
                                <div class="info-value number-display"><?php echo htmlspecialchars($customer['pan_number'] ?: 'Unverified'); ?></div>
                                <div class="info-label">Primary Address</div>
                                <div class="info-value small text-muted"><?php echo nl2br(htmlspecialchars($customer['address'] ?? 'N/A')); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-premium shadow-sm">
                    <div class="card-header-premium">
                        <span>Performance Stats</span>
                    </div>
                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                            <div>
                                <div class="info-label m-0">Active Plans</div>
                                <div class="text-muted extra-small">Currently contributing</div>
                            </div>
                            <div class="stat-value text-dark" style="font-size: 1.5rem"><?php echo $customer['active_schemes']; ?></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                            <div>
                                <div class="info-label m-0">Success Rate</div>
                                <div class="text-muted extra-small">Completed schemes</div>
                            </div>
                            <div class="stat-value text-success" style="font-size: 1.5rem"><?php echo $customer['completed_schemes']; ?></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="info-label m-0">Payment History</div>
                                <div class="text-muted extra-small">Lifetime entries</div>
                            </div>
                            <div class="stat-value text-primary" style="font-size: 1.5rem">
                                <?php 
                                    $tp_stmt = $conn->prepare("SELECT COUNT(*) FROM payments WHERE customer_id = ?");
                                    $tp_stmt->execute([$customer_id]);
                                    echo $tp_stmt->fetchColumn(); 
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-premium shadow-sm">
                    <div class="card-header-premium">
                        <span>Management Actions</span>
                    </div>
                    <div class="p-4">
                        <a href="customer_payments.php?id=<?php echo $customer_id; ?>" class="btn-quick-action btn-history">
                            <i class="fas fa-indian-rupee-sign me-2"></i> Payment History
                        </a>
                        <a href="payments.php?action=add_payment&customer_id=<?php echo $customer_id; ?>" class="btn-quick-action btn-outline-blue">
                            <i class="fas fa-plus-circle me-2"></i> Manual Entry
                        </a>
                        <button class="btn-quick-action btn-outline-blue" data-bs-toggle="modal" data-bs-target="#addSchemeModal">
                            <i class="fas fa-gem me-2"></i> Enroll New Scheme
                        </button>
                        
                        <form method="POST" class="w-100 m-0 p-0">
                            <button type="submit" name="send_welcome_email" class="btn-quick-action btn-outline-blue" onclick="return confirm('Send welcome email to this customer?');">
                                <i class="fas fa-envelope me-2"></i> Send Welcome Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-premium shadow-sm mt-4">
            <div class="card-header-premium">
                <span>Recent Transaction Ledger</span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Txn ID</th>
                                <th>Savings Plan</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="fw-bold text-primary small number-display"><?php echo htmlspecialchars($p['transaction_id']); ?></td>
                                <td class="small fw-bold text-dark"><?php echo htmlspecialchars($p['scheme_name']); ?></td>
                                <td class="fw-bold currency">₹<?php echo number_format($p['total_amount'], 2); ?></td>
                                <td class="small text-muted"><?php echo date('d M, Y', strtotime($p['payment_date'])); ?></td>
                                <td>
                                    <?php if($p['status'] == 'completed'): ?>
                                        <span class="badge-status bg-success-subtle text-success border border-success">Verified</span>
                                    <?php else: ?>
                                        <span class="badge-status bg-warning-subtle text-warning border border-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addSchemeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Scheme Enrollment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <label class="form-label fw-bold small text-muted">Select Target Savings Plan</label>
                        <select class="form-select border-2 p-3 fw-bold rounded-3 mb-3" name="scheme_id" required>
                            <option value="">Choose Plan...</option>
                            <?php foreach ($available_schemes as $as): ?>
                                <option value="<?php echo $as['id']; ?>"><?php echo htmlspecialchars($as['scheme_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="p-3 bg-light rounded-3 small text-muted">
                            <i class="fas fa-info-circle me-2"></i>New enrollment establishes a fresh passbook and installment cycle for this profile.
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_scheme" class="btn btn-gold px-4">Confirm Enrollment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" action="customers.php?action=edit&id=<?php echo $customer_id; ?>">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Update Profile Profile</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Full Name</label><input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($customer['full_name']); ?>" required></div>
                            <div class="col-md-6"><label class="form-label">Email Address</label><input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required></div>
                            <div class="col-md-6"><label class="form-label">Mobile Number</label><input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" required></div>
                            <div class="col-md-6">
                                <label class="form-label">Account Status</label>
                                <select class="form-select" name="status">
                                    <option value="active" <?php echo $customer['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $customer['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="suspended" <?php echo $customer['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label">Residential Address</label><textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold px-4">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() { 
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('active'); 
        }
    </script>
</body>
</html>
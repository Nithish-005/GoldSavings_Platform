<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$schemes = get_active_schemes($conn);
$gold_rate = get_scheme_gold_rate($conn);

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gold Schemes | <?php echo APP_NAME; ?></title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .top-bar { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 15px 0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.1); color: white; }
        .top-bar h5, .top-bar h6 { color: white !important; }
        .avatar-circle { width: 45px; height: 45px; border-radius: 50%; background: white; color: var(--primary-red); display: flex; align-items: center; justify-content: center; font-weight: 700; border: 2px solid rgba(255,255,255,0.5); }
        .rate-box { border-radius: 12px; padding: 18px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08); height: 100%; border: 1px solid rgba(0,0,0,0.05); }
        .rate-box.gold { background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-left: 5px solid var(--primary-gold); color: #92400E; }
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .premium-header { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 20px 25px; color: white; }
        .premium-body { padding: 25px; }
        .benefit-badge { background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white; padding: 8px 15px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 10px; padding: 12px 30px; border: none; transition: 0.3s; }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: translateY(-2px); }
        .btn-outline-gold { border: 2px solid var(--primary-gold); color: var(--primary-gold); background: transparent; font-weight: 600; border-radius: 10px; padding: 12px 30px; }
        .btn-outline-gold:hover { background: var(--primary-gold); color: white; }
        .sidebar { background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000; }
        .sidebar-brand { font-size: 1.3rem; font-weight: 700; color: white; }
        .sidebar-brand span { color: var(--primary-gold); }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); padding: 12px 20px; border-radius: 8px; margin: 2px 8px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(180, 148, 31, 0.2); color: white; }
        .main-content { margin-left: 260px; padding: 25px; padding-bottom: 100px; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .sidebar { transform: translateX(-100%); } .sidebar.active { transform: translateX(0); } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="premium-font mb-1">DigiGold Schemes</h2>
                <p class="text-muted mb-0">Save gold with exclusive benefit rates</p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="rate-box gold text-center" style="min-width: 120px;">
                    <small class="d-block text-muted">Gold Rate</small>
                    <strong>₹<?php echo number_format($gold_rate, 0); ?>/g</strong>
                </div>
            </div>
        </div>

        <?php if (empty($schemes)): ?>
        <div class="premium-card">
            <div class="premium-body text-center py-5">
                <i class="fas fa-gem fa-3x text-muted mb-3"></i>
                <h5>No schemes available</h5>
                <p class="text-muted">Please check back later for new schemes.</p>
            </div>
        </div>
        <?php else: ?>
        
        <div class="row">
            <?php foreach ($schemes as $scheme): 
                $existingEnrollment = get_user_scheme_enrollment($conn, $customer_id, $scheme['id']);
            ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="premium-card">
                    <div class="premium-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="premium-font mb-1"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                                <small class="opacity-75"><?php echo $scheme['total_days']; ?> Days Scheme</small>
                            </div>
                            <span class="badge bg-success">Active</span>
                        </div>
                    </div>
                    <div class="premium-body">
                        <div class="mb-3">
                            <small class="text-muted d-block">Monthly Investment</small>
                            <strong class="h4">₹<?php echo number_format($scheme['min_monthly_amount']); ?> - ₹<?php echo number_format($scheme['max_monthly_amount']); ?></strong>
                        </div>
                        
                        <div class="mb-3">
                            <small class="text-muted d-block mb-2">Benefit Structure</small>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="benefit-badge">Days 1-75: +<?php echo $scheme['benefit_tier_1_pct']; ?>%</span>
                                <span class="benefit-badge">Days 76-150: +<?php echo $scheme['benefit_tier_2_pct']; ?>%</span>
                                <span class="benefit-badge">Days 151-225: +<?php echo $scheme['benefit_tier_3_pct']; ?>%</span>
                                <span class="benefit-badge" style="background: #6b7280;">Days 226-330: +<?php echo $scheme['benefit_tier_4_pct']; ?>%</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
<small class="text-muted d-block">Example: ₹10,000 × 12 months</small>
                            <?php 
                                $exampleAmount = 120000;
                                $exampleGrams = ($exampleAmount / $gold_rate);
                                $avgBenefit = ($scheme['benefit_tier_1_pct'] + $scheme['benefit_tier_2_pct'] + $scheme['benefit_tier_3_pct'] + $scheme['benefit_tier_4_pct']) / 400;
                                $exampleBenefit = $exampleGrams * $avgBenefit;
                            ?>
                            <strong class="text-success"><?php echo format_grams($exampleGrams); ?> + <?php echo format_grams($exampleBenefit); ?> bonus</strong>
                        </div>
                        
                        <?php if ($existingEnrollment): ?>
                            <a href="scheme_detail.php?id=<?php echo $existingEnrollment['id']; ?>" class="btn btn-outline-gold w-100">
                                <i class="fas fa-eye me-2"></i>View My Scheme
                            </a>
                        <?php else: ?>
                            <a href="scheme_enroll.php?id=<?php echo $scheme['id']; ?>" class="btn btn-gold w-100">
                                <i class="fas fa-gem me-2"></i>Enroll Now
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <div class="premium-card mt-4">
            <div class="premium-header" style="background: #059669;">
                <h5 class="premium-font mb-0"><i class="fas fa-info-circle me-2"></i>How It Works</h5>
            </div>
            <div class="premium-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div class="avatar-circle mx-auto mb-2" style="width: 60px; height: 60px; font-size: 1.5rem;">1</div>
                        <h6>Enroll</h6>
                        <small class="text-muted">Choose your monthly amount</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="avatar-circle mx-auto mb-2" style="width: 60px; height: 60px; font-size: 1.5rem;">2</div>
                        <h6>Pay Monthly</h6>
                        <small class="text-muted">Make regular payments</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="avatar-circle mx-auto mb-2" style="width: 60px; height: 60px; font-size: 1.5rem;">3</div>
                        <h6>Earn Benefits</h6>
                        <small class="text-muted">Get extra gold as benefit</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <div class="avatar-circle mx-auto mb-2" style="width: 60px; height: 60px; font-size: 1.5rem;">4</div>
                        <h6>Redeem</h6>
                        <small class="text-muted">Get gold or cash after 330 days</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$schemes = dg_get_active_schemes($conn);
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) $gold_rate = 5000;

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();

$enrollments = dg_get_user_enrollments($conn, $customer_id);
$total_invested = array_sum(array_column($enrollments, 'total_invested_inr'));
$total_gold = array_sum(array_column($enrollments, 'total_gold_grams'));
$estimated_value = $total_gold * $gold_rate;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold | <?php echo APP_NAME; ?></title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .num-value { font-family: 'Inter', sans-serif !important; }
        
        .top-bar { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 15px 0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.1); color: white; }
        .top-bar h5, .top-bar h6 { color: white !important; }
        .avatar-circle { width: 40px; height: 40px; border-radius: 50%; background: white; color: var(--primary-red); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; }
        
        .rate-box { border-radius: 12px; padding: 15px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08); border: 1px solid rgba(0,0,0,0.05); }
        .rate-box.gold { background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-left: 5px solid var(--primary-gold); color: #92400E; }
        
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 20px; overflow: hidden; }
        .card-header-premium { background: #fff; padding: 15px 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .card-title-premium { font-size: 1rem; font-weight: 700; margin: 0; color: var(--deep-black); }
        
        .balance-card { background: linear-gradient(135deg, #f6d365 0%, #fda085 100%); border-radius: 16px; padding: 20px; color: white; box-shadow: 0 10px 30px rgba(246, 211, 101, 0.4); }
        .balance-card .currency-symbol { font-weight: 600; margin-right: 2px; }
        
        .scheme-card { background: white; border-radius: 12px; border: 1px solid #e5e7eb; margin-bottom: 12px; overflow: hidden; transition: all 0.3s; }
        .scheme-card:hover { border-color: var(--primary-gold); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(180,148,31,0.15); }
        .scheme-card.active-scheme { border-left: 4px solid #10B981; }
        
        .benefit-tier { display: flex; border-radius: 8px; overflow: hidden; height: 32px; }
        .benefit-tier .tier { flex: 1; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.65rem; font-weight: 600; }
        .tier-1 { background: #10B981; }
        .tier-2 { background: #F59E0B; }
        .tier-3 { background: #F97316; }
        .tier-4 { background: #EF4444; }
        
        .quick-stat { background: white; border-radius: 12px; padding: 15px; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .quick-stat-icon { width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-size: 1.3rem; }
        
        .btn-gold { background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold)); color: white; border: none; font-weight: 600; padding: 10px 20px; border-radius: 8px; }
        .btn-gold:hover { background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold)); color: white; }
        
        .step-box { text-align: center; padding: 15px; }
        .step-icon { width: 50px; height: 50px; border-radius: 50%; background: var(--primary-gold); color: white; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: 700; font-size: 1.2rem; }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <a href="dashboard.php" class="btn btn-sm btn-outline-light me-2"><i class="fas fa-arrow-left"></i></a>
                    <div>
                        <h5 class="mb-0 fw-bold text-white">DigiGold</h5>
                    </div>
                </div>
                <div class="avatar-circle"><?php echo strtoupper(substr($user['full_name'], 0, 2)); ?></div>
            </div>
        </div>
    </div>

    <div class="container mt-3">
        <!-- Gold Rate Bar -->
        <div class="rate-box gold mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="fw-bold text-uppercase" style="font-size: 0.6rem; opacity: 0.8;">Gold Rate 22K</small>
                    <h4 class="fw-bold mb-0 num-value"><span class="currency-symbol">₹</span><?php echo number_format($gold_rate, 2); ?>/g</h4>
                </div>
                <span class="badge bg-success-subtle text-success-emphasis px-2 py-1 rounded-pill">
                    <span class="spinner-grow spinner-grow-sm" role="status" style="width: 6px; height: 6px;"></span> Live
                </span>
            </div>
        </div>

        <!-- My Savings Summary -->
        <div class="balance-card mb-3">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <p class="mb-1 small fw-semibold opacity-75">My DigiGold Savings</p>
                    <h3 class="fw-bold mb-0"><?php echo number_format($total_gold, 4); ?> <small>g</small></h3>
                </div>
                <i class="fas fa-coins fa-2x opacity-50"></i>
            </div>
            <div class="row text-center">
                <div class="col-6 border-end border-white">
                    <small class="opacity-75 d-block">Invested</small>
                    <strong class="num-value"><span class="currency-symbol">₹</span><?php echo number_format($total_invested, 0); ?></strong>
                </div>
                <div class="col-6">
                    <small class="opacity-75 d-block">Est. Value</small>
                    <strong class="num-value"><span class="currency-symbol">₹</span><?php echo number_format($estimated_value, 0); ?></strong>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <?php if (!empty($enrollments)): ?>
        <div class="row g-2 mb-3">
            <?php foreach (array_slice($enrollments, 0, 2) as $enroll): ?>
            <div class="col-6">
                <a href="dg_scheme_detail.php?id=<?php echo $enroll['id']; ?>" class="quick-stat text-decoration-none">
                    <div class="quick-stat-icon bg-warning-subtle text-warning">
                        <i class="fas fa-coins"></i>
                    </div>
                    <h6 class="mb-1 text-dark"><?php echo htmlspecialchars($enroll['scheme_name']); ?></h6>
                    <small class="text-muted">₹<?php echo number_format($enroll['total_invested_inr']); ?></small>
                </a>
            </div>
            <?php endforeach; ?>
            <div class="col-6">
                <a href="dg_my_schemes.php" class="quick-stat text-decoration-none">
                    <div class="quick-stat-icon bg-primary-subtle text-primary">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <h6 class="mb-1 text-dark">All Schemes</h6>
                    <small class="text-muted"><?php echo count($enrollments); ?> enrolled</small>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Available Schemes -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium"><i class="fas fa-gem me-2 text-warning"></i>Available Schemes</h5>
            </div>
            <div class="card-body p-3">
                <?php if (empty($schemes)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-gem fa-3x text-muted mb-3 opacity-25"></i>
                    <p class="text-muted">No schemes available</p>
                </div>
                <?php else: ?>
                <?php foreach ($schemes as $scheme): 
                    $existing = dg_get_enrollment($conn, $customer_id, $scheme['id']);
                ?>
                <div class="scheme-card <?php echo $existing ? 'active-scheme' : ''; ?>">
                    <div class="p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h6>
                                <span class="badge bg-light text-muted"><?php echo htmlspecialchars($scheme['scheme_code']); ?></span>
                                <?php if ($existing): ?>
                                <span class="badge bg-success-subtle text-success-emphasis ms-1">Enrolled</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="row text-center small mb-3">
                            <div class="col-4">
                                <small class="text-muted d-block">Duration</small>
                                <strong class="num-value"><?php echo $scheme['total_days']; ?> days</strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Min</small>
                                <strong class="num-value">₹<?php echo number_format($scheme['min_amount']); ?></strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Max</small>
                                <strong class="num-value">₹<?php echo number_format($scheme['max_amount']); ?></strong>
                            </div>
                        </div>
                        
                        <?php if (!$existing): ?>
                        <a href="dg_scheme_enroll.php?scheme_id=<?php echo $scheme['id']; ?>" class="btn btn-gold w-100 btn-sm">
                            <i class="fas fa-plus me-1"></i>Start Saving
                        </a>
                        <?php else: ?>
                        <a href="dg_scheme_detail.php?id=<?php echo $existing['id']; ?>" class="btn btn-outline-primary w-100 btn-sm">
                            <i class="fas fa-eye me-1"></i>View Scheme
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- How It Works -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium">How It Works</h5>
            </div>
            <div class="card-body p-3">
                <div class="benefit-tier mb-3">
                    <div class="tier tier-1">5%</div>
                    <div class="tier tier-2">3.75%</div>
                    <div class="tier tier-3">2%</div>
                    <div class="tier tier-4">0.75%</div>
                </div>
                <div class="row text-center g-2 mb-3">
                    <div class="col-3">
                        <div class="step-box">
                            <div class="step-icon">1</div>
                            <small>Days 1-75</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="step-box">
                            <div class="step-icon">2</div>
                            <small>Days 76-150</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="step-box">
                            <div class="step-icon">3</div>
                            <small>Days 151-225</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="step-box">
                            <div class="step-icon">4</div>
                            <small>Days 226-330</small>
                        </div>
                    </div>
                </div>
                <p class="text-muted small text-center mb-0">Invest any amount. Earn bonus gold. Redeem after 330 days.</p>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
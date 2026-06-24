<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/lang.php'; // Multi-language support

// Check customer access
Session::requireCustomer();

// Auto-cleanup expired items
cleanupExpiredNewArrivals();

// Get all active new arrivals
$stmt = $conn->prepare("
    SELECT * FROM new_arrivals 
    WHERE status = 'active' AND expires_at > NOW()
    ORDER BY created_at DESC
");
$stmt->execute();
$new_arrivals = $stmt->fetchAll();

// Auto-cleanup function
function cleanupExpiredNewArrivals() {
    global $conn;
    
    // Delete expired items older than 1 day
    $stmt = $conn->prepare("
        SELECT id, image_paths 
        FROM new_arrivals 
        WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY) AND status = 'expired'
    ");
    $stmt->execute();
    $expired_items = $stmt->fetchAll();
    
    foreach ($expired_items as $item) {
        // Delete files
        $image_paths = explode(',', $item['image_paths']);
        foreach ($image_paths as $path) {
            $full_path = '../' . $path;
            if (file_exists($full_path)) {
                unlink($full_path);
            }
        }
        
        // Delete from database
        $del_stmt = $conn->prepare("DELETE FROM new_arrivals WHERE id = ?");
        $del_stmt->execute([$item['id']]);
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Arrivals | <?php echo APP_NAME; ?></title>
    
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

        h1, h2, h3, h4, h5, .premium-font, .modal-title {
            font-family: 'Playfair Display', serif;
        }

        /* --- Header --- */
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
            transition: 0.3s;
        }
        .back-btn:hover { opacity: 1; transform: translateX(-3px); color: white; }

        /* --- Item Cards --- */
        .item-card {
            background: white;
            border: 1px solid rgba(180, 148, 31, 0.1);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px -5px rgba(0,0,0,0.1);
        }
        
        .item-image-wrapper {
            position: relative;
            padding-top: 100%; /* 1:1 Aspect Ratio */
            overflow: hidden;
            background: #f8fafc;
        }
        
        .item-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            cursor: pointer;
            transition: transform 0.5s ease;
        }
        
        .item-card:hover .item-image {
            transform: scale(1.05);
        }
        
        .badge-amber {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fcd34d;
        }

        .image-gallery {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 10px 0;
            scrollbar-width: none;
        }
        
        .gallery-thumb {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            opacity: 0.7;
            transition: 0.2s;
        }
        
        .gallery-thumb.active {
            border-color: var(--primary-red);
            opacity: 1;
        }
        
        .whatsapp-btn {
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
            color: white;
            border: none;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.3s;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .whatsapp-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 211, 102, 0.3);
            color: white;
        }
        
        /* --- PWA Nav --- */
        .pwa-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(180, 148, 31, 0.15);
            display: flex;
            padding: 12px 0;
            z-index: 2000;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.05);
        }
        
        .pwa-nav-item {
            flex: 1;
            text-align: center;
            color: #94A3B8;
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .pwa-nav-item i {
            display: block;
            font-size: 1.3rem;
            margin-bottom: 4px;
        }
        
        .pwa-nav-item.active {
            color: var(--primary-red);
        }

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
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-chevron-left me-2"></i> Dashboard
                </a>
                
                <!-- Added Logo & Title -->
                <div class="d-flex align-items-center">
                    <img src="../assets/images/logo.png" alt="Logo" height="30" class="me-2">
                    <h5 class="mb-0 fw-bold d-none d-sm-block">New Arrivals</h5>
                </div>

                <div class="d-flex align-items-center">
                    <a href="?lang=<?php echo $current_lang == 'en' ? 'ta' : 'en'; ?>" class="lang-switch me-3 d-none d-md-block">
                        <?php echo $current_lang == 'en' ? 'தமிழ்' : 'English'; ?>
                    </a>
                    
                    <!-- Added Logout Icon -->
                    <a href="../logout.php" class="text-white me-3" title="<?php echo $lang['logout'] ?? 'Logout'; ?>">
                        <i class="fas fa-power-off"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1 text-dark">Latest Collections</h2>
                <p class="text-muted small mb-0">Exclusive designs available for a limited time</p>
            </div>
        </div>

        <?php if (empty($new_arrivals)): ?>
            <div class="text-center py-5">
                <div class="bg-light d-inline-flex p-4 rounded-circle mb-3">
                    <i class="fas fa-gem fa-3x text-muted opacity-25"></i>
                </div>
                <h4 class="premium-font">No New Arrivals</h4>
                <p class="text-muted small">Check back later for exclusive gold items.</p>
                <a href="dashboard.php" class="btn btn-outline-danger rounded-pill px-4 mt-2">Back to Home</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($new_arrivals as $item): 
                    $images = explode(',', $item['image_paths']);
                    $expiry_date = date('M d, Y', strtotime($item['expires_at']));
                    $time_left = strtotime($item['expires_at']) - time();
                    $days_left = floor($time_left / (60 * 60 * 24));
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="item-card">
                        <!-- Main Image -->
                        <div class="item-image-wrapper">
                            <img src="<?php echo '../' . $images[0]; ?>" 
                                 class="item-image" 
                                 alt="<?php echo htmlspecialchars($item['gold_item_name']); ?>"
                                 data-bs-toggle="modal" 
                                 data-bs-target="#itemModal<?php echo $item['id']; ?>">
                        </div>
                        
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold mb-0 premium-font text-dark text-truncate" style="max-width: 70%;"><?php echo htmlspecialchars($item['gold_item_name']); ?></h5>
                                <span class="badge badge-amber rounded-pill">
                                    <?php echo $item['weight_grams']; ?>g
                                </span>
                            </div>
                            
                            <?php if ($item['description']): ?>
                            <p class="small text-muted mb-3 flex-grow-1 text-truncate-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?php echo htmlspecialchars($item['description']); ?>
                            </p>
                            <?php endif; ?>
                            
                            <div class="mt-auto">
                                <div class="d-flex align-items-center mb-3 small text-danger fw-bold">
                                    <i class="fas fa-clock me-2"></i>
                                    <?php echo $days_left > 0 ? "$days_left days left" : "Expiring soon"; ?>
                                </div>
                                
                                <button class="whatsapp-btn" onclick="enquireOnWhatsApp(
                                    '<?php echo $item['whatsapp_number']; ?>',
                                    '<?php echo htmlspecialchars($item['gold_item_name']); ?>',
                                    '<?php echo $item['weight_grams']; ?>'
                                )">
                                    <i class="fab fa-whatsapp fa-lg"></i>
                                    Enquire Price
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Modal for this item -->
                <div class="modal fade" id="itemModal<?php echo $item['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content border-0 rounded-4 overflow-hidden">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold"><?php echo htmlspecialchars($item['gold_item_name']); ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row">
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <div class="rounded-3 overflow-hidden mb-3 bg-light" style="height: 300px;">
                                            <img id="mainImage<?php echo $item['id']; ?>" 
                                                 src="<?php echo '../' . $images[0]; ?>" 
                                                 class="img-fluid w-100 h-100" 
                                                 style="object-fit: contain;">
                                        </div>
                                        
                                        <?php if (count($images) > 1): ?>
                                        <div class="image-gallery">
                                            <?php foreach ($images as $index => $image): ?>
                                            <img src="<?php echo '../' . $image; ?>" 
                                                 class="gallery-thumb <?php echo $index === 0 ? 'active' : ''; ?>"
                                                 onclick="changeMainImage(<?php echo $item['id']; ?>, this, '<?php echo '../' . $image; ?>')">
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6 d-flex flex-column">
                                        <div class="mb-4">
                                            <h6 class="text-uppercase text-muted small fw-bold mb-2 ls-1">Product Details</h6>
                                            <div class="d-flex justify-content-between py-2 border-bottom">
                                                <span class="text-muted">Weight</span>
                                                <span class="fw-bold text-dark"><?php echo $item['weight_grams']; ?> Grams</span>
                                            </div>
                                            <div class="d-flex justify-content-between py-2 border-bottom">
                                                <span class="text-muted">Availability</span>
                                                <span class="fw-bold text-success">In Stock</span>
                                            </div>
                                            <div class="d-flex justify-content-between py-2 border-bottom">
                                                <span class="text-muted">Valid Until</span>
                                                <span class="fw-bold text-danger"><?php echo $expiry_date; ?></span>
                                            </div>
                                        </div>
                                        
                                        <?php if ($item['description']): ?>
                                        <div class="mb-4 flex-grow-1">
                                            <h6 class="text-uppercase text-muted small fw-bold mb-2 ls-1">Description</h6>
                                            <p class="text-muted small"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="mt-auto">
                                            <button class="whatsapp-btn" onclick="enquireOnWhatsApp(
                                                '<?php echo $item['whatsapp_number']; ?>',
                                                '<?php echo htmlspecialchars($item['gold_item_name']); ?>',
                                                '<?php echo $item['weight_grams']; ?>'
                                            )">
                                                <i class="fab fa-whatsapp fa-lg"></i>
                                                Get Best Price
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'footer.php'; ?>
    <script>
        // Change main image in modal
        function changeMainImage(itemId, thumbElement, newSrc) {
            // Update main image
            document.getElementById('mainImage' + itemId).src = newSrc;
            
            // Update active thumb
            const thumbs = thumbElement.parentElement.children;
            for (let thumb of thumbs) {
                thumb.classList.remove('active');
            }
            thumbElement.classList.add('active');
        }
        
        // WhatsApp enquiry function
        function enquireOnWhatsApp(phone, itemName, weight) {
            // Clean phone number
            phone = phone.replace(/\s+/g, '').replace('+', '');
            
            // Create message
            const message = `Hello, I'm interested in this gold item:\nModel: ${itemName}\nWeight: ${weight} grams`;
            
            // Encode message for URL
            const encodedMessage = encodeURIComponent(message);
            
            // Open WhatsApp
            window.open(`https://wa.me/${phone}?text=${encodedMessage}`, '_blank');
        }
    </script>
</body>
</html>
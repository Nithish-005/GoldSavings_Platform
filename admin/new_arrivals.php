<?php
/**
 * Clienta Digigold - New Arrivals Management Redesign
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Auto-cleanup of expired items (Logic preserved)
cleanupExpiredNewArrivals();

$action = $_GET['action'] ?? '';
$message = '';

// Handle POST actions (Preserved logic)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'add') {
        $gold_item_name = $_POST['gold_item_name'];
        $weight_grams = $_POST['weight_grams'];
        $description = $_POST['description'] ?? '';
        $whatsapp_number = $_POST['whatsapp_number'];
        $expiry_days = $_POST['expiry_days'] ?? 2;
        
        $uploaded_images = [];
        $max_images = 10;
        
        if (!empty($_FILES['images']['name'][0])) {
            $total_images = count($_FILES['images']['name']);
            $total_images = min($total_images, $max_images);
            
            for ($i = 0; $i < $total_images; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['images']['tmp_name'][$i];
                    $file_name = time() . '_' . uniqid() . '_' . basename($_FILES['images']['name'][$i]);
                    $upload_dir = '../uploads/new_arrivals/';
                    if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
                    $upload_path = $upload_dir . $file_name;
                    
                    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                    $file_type = mime_content_type($file_tmp);
                    
                    if (in_array($file_type, $allowed_types) && move_uploaded_file($file_tmp, $upload_path)) {
                        $uploaded_images[] = 'uploads/new_arrivals/' . $file_name;
                    }
                }
            }
        }
        
        if (empty($uploaded_images)) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i>At least one image is required!</div>';
        } else {
            try {
                $image_paths = implode(',', $uploaded_images);
                $expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));
                $stmt = $conn->prepare("INSERT INTO new_arrivals (gold_item_name, weight_grams, description, whatsapp_number, image_paths, expiry_days, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$gold_item_name, $weight_grams, $description, $whatsapp_number, $image_paths, $expiry_days, $expires_at]);
                $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>New item showcased successfully!</div>';
            } catch(PDOException $e) { $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>'; }
        }
    } elseif ($action == 'delete' && isset($_POST['id'])) {
        $id = $_POST['id'];
        try {
            $stmt = $conn->prepare("SELECT image_paths FROM new_arrivals WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch();
            if ($item) {
                $image_paths = explode(',', $item['image_paths']);
                foreach ($image_paths as $path) {
                    $full_path = '../' . $path;
                    if (file_exists($full_path)) { unlink($full_path); }
                }
                $stmt = $conn->prepare("DELETE FROM new_arrivals WHERE id = ?");
                $stmt->execute([$id]);
                $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Item removed from showroom.</div>';
            }
        } catch(PDOException $e) { $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error deleting item.</div>'; }
    }
}

function cleanupExpiredNewArrivals() {
    global $conn;
    $stmt = $conn->prepare("UPDATE new_arrivals SET status = 'expired' WHERE expires_at < NOW() AND status = 'active'");
    $stmt->execute();
    $stmt = $conn->prepare("SELECT id, image_paths FROM new_arrivals WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY) AND status = 'expired'");
    $stmt->execute();
    $expired_items = $stmt->fetchAll();
    foreach ($expired_items as $item) {
        $image_paths = explode(',', $item['image_paths']);
        foreach ($image_paths as $path) {
            $full_path = '../' . $path;
            if (file_exists($full_path)) { unlink($full_path); }
        }
        $del_stmt = $conn->prepare("DELETE FROM new_arrivals WHERE id = ?");
        $del_stmt->execute([$item['id']]);
    }
}

$stmt = $conn->prepare("SELECT * FROM new_arrivals WHERE status = 'active' AND expires_at > NOW() ORDER BY created_at DESC");
$stmt->execute();
$new_arrivals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Arrivals Management | CLIENTA DIGIGOLD</title>
    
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

        /* Number High Visibility */
        .currency, .number-display, .weight-val, .expiry-val {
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
            transition: 0.3s;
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
            font-size: 1rem; /* Smaller font as requested */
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

        /* Content Area */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
            transition: 0.3s;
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

        /* Showroom Card Grid */
        .item-card {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            overflow: hidden;
            transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            height: 100%;
        }
        .item-card:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }

        .image-container {
            height: 240px;
            background-color: #F8FAFC;
            position: relative;
            overflow: hidden;
        }
        .item-image {
            width: 100%; height: 100%; object-fit: cover;
            transition: 0.5s ease;
        }
        .item-card:hover .item-image { transform: scale(1.08); }

        .badge-premium { padding: 6px 14px; border-radius: 10px; font-weight: 700; font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .expiry-badge { position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); color: white; border: 1px solid rgba(255,255,255,0.2); }
        
        .card-body { padding: 20px; }
        .item-title { font-weight: 700; color: #0F172A; font-size: 1rem; margin-bottom: 8px; }
        .item-weight { color: var(--primary-gold); font-size: 0.9rem; font-weight: 700; }
        
        .delete-btn-overlay {
            position: absolute;
            top: 15px; left: 15px;
            width: 35px; height: 35px;
            background: white;
            color: var(--primary-red);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            opacity: 0; transition: 0.3s;
            border: none;
        }
        .item-card:hover .delete-btn-overlay { opacity: 1; }
        .delete-btn-overlay:hover { background: var(--primary-red); color: white; }

        /* Form UI */
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 8px; padding: 10px 20px; border: none; }
        .btn-gold:hover { background: #9a7d1a; color: white; }
        
        .form-control, .form-select { border: 2px solid #F1F5F9; border-radius: 10px; padding: 12px 15px; font-size: 0.9rem; }
        .form-control:focus { border-color: var(--primary-gold); box-shadow: none; background: #fff; }

        .image-preview-container { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 15px; }
        .image-preview-item { width: 70px; height: 70px; border-radius: 8px; object-fit: cover; border: 2px solid var(--primary-gold); }

        .modal-content { border-radius: 20px; border: none; overflow: hidden; }
        .modal-header { background: #111827; color: white; border: none; padding: 20px 30px; }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-light d-lg-none me-3" onclick="document.getElementById('sidebar').classList.toggle('active')">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="fw-bold m-0 text-dark">Showroom Inventory</h4>
            </div>
            <button class="btn btn-gold shadow-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="fas fa-plus me-2"></i>Add New Item
            </button>
        </div>

        <?php echo $message; ?>

        <div class="row g-4">
            <?php if (empty($new_arrivals)): ?>
                <div class="col-12">
                    <div class="card-premium p-5 text-center border-0 shadow-sm">
                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-gem fa-2x text-muted"></i>
                        </div>
                        <h5 class="fw-bold text-dark">Showroom is empty</h5>
                        <p class="text-muted small">Items showcased here will be visible to all customers on the landing page.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($new_arrivals as $item): 
                    $images = explode(',', $item['image_paths']);
                    $first_image = $images[0];
                    $expiry_date = date('M d, Y', strtotime($item['expires_at']));
                ?>
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="item-card border-0 shadow-sm">
                        <div class="image-container">
                            <img src="<?php echo '../' . $first_image; ?>" class="item-image" alt="item">
                            <span class="badge-premium expiry-badge">Ends: <?php echo $expiry_date; ?></span>
                            <button class="delete-btn-overlay" onclick="deleteItem(<?php echo $item['id']; ?>)">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="item-title text-truncate"><?php echo htmlspecialchars($item['gold_item_name']); ?></div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="item-weight weight-val"><i class="fas fa-weight-hanging me-1"></i><?php echo $item['weight_grams']; ?>g</div>
                                <span class="badge bg-light text-dark border small fw-bold"><?php echo count($images); ?> Photos</span>
                            </div>
                            <div class="mt-3 pt-3 border-top">
                                <p class="text-muted smaller mb-0 lh-sm"><?php echo htmlspecialchars(substr($item['description'], 0, 55)); ?>...</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <form method="POST" action="new_arrivals.php?action=add" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">New Arrival Configuration</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Item Title</label>
                                <input type="text" class="form-control" name="gold_item_name" placeholder="e.g., Antique Gold Haram" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Total Weight (grams)</label>
                                <input type="number" class="form-control weight-val" name="weight_grams" step="0.01" placeholder="0.00" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Showroom Description</label>
                                <textarea class="form-control" name="description" rows="2" placeholder="Describe the crafting style..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">WhatsApp Hotline</label>
                                <input type="text" class="form-control number-display" name="whatsapp_number" value="+919865842294" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Display Window</label>
                                <select class="form-select fw-bold" name="expiry_days" required>
                                    <option value="1">1 Day (Urgent)</option>
                                    <option value="2" selected>2 Days (Standard)</option>
                                    <option value="5">5 Days</option>
                                    <option value="7">1 Week</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label d-block">Gallery Upload (Max 10 Images)</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*" required>
                                <div class="image-preview-container" id="imagePreview"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold px-5">Publish to Showroom</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview logic
        document.getElementById('images').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            const files = e.target.files;
            const max = Math.min(files.length, 10);
            for (let i = 0; i < max; i++) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'image-preview-item shadow-sm';
                    preview.appendChild(img);
                }
                reader.readAsDataURL(files[i]);
            }
        });

        // Delete logic
        function deleteItem(id) {
            if (confirm('Permanently remove this item from the showroom?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'new_arrivals.php?action=delete';
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'id';
                input.value = id;
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
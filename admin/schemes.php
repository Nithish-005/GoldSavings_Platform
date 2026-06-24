<?php
/**
 * Clienta Digigold - Scheme Management (Premium UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';

// Handle GET actions (archive/delete)
if ($action == 'delete' && isset($_GET['id'])) {
    // Archive scheme - GET request from link
    $scheme_id = $_GET['id'];
    
    try {
        // Check if scheme has active customers
        $stmt = $conn->prepare("
            SELECT COUNT(*) as active_count 
            FROM customer_schemes 
            WHERE scheme_id = ? AND status IN ('active', 'pending')
        ");
        $stmt->execute([$scheme_id]);
        $result = $stmt->fetch();
        
        if ($result['active_count'] > 0) {
            $message = '<div class="alert alert-warning border-0 rounded-4 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i>Cannot archive scheme with active customers. Please move customers to another scheme first.</div>';
        } else {
            $stmt = $conn->prepare("UPDATE schemes SET status = 'archived', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$scheme_id]);
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Scheme archived successfully!</div>';
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'add') {
        // Add new scheme
        $scheme_code = 'SCHEME-' . strtoupper(Functions::generateRandomString(6));
        $scheme_name = $_POST['scheme_name'];
        $scheme_type = $_POST['scheme_type'];
        $monthly_amount = $_POST['monthly_amount'];
        $tenure_months = $_POST['tenure_months'];
        $gold_per_month = $_POST['gold_per_month'] ?? 0;
        $interest_rate = $_POST['interest_rate'] ?? 0;
        $max_customers = $_POST['max_customers'] ?? 100;
        $description = $_POST['description'] ?? '';
        $terms = $_POST['terms'] ?? '';
        $status = $_POST['status'] ?? 'active';
        
        try {
            $stmt = $conn->prepare("
                INSERT INTO schemes (scheme_code, scheme_name, scheme_type, monthly_amount, tenure_months, 
                                    gold_per_month, interest_rate, max_customers, description, terms, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $scheme_code, $scheme_name, $scheme_type, $monthly_amount, $tenure_months,
                $gold_per_month, $interest_rate, $max_customers, $description, $terms, $status, $_SESSION['user_id']
            ]);
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Scheme added successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif ($action == 'edit' && isset($_GET['id'])) {
        // Update scheme
        $scheme_id = $_GET['id'];
        $scheme_name = $_POST['scheme_name'];
        $scheme_type = $_POST['scheme_type'];
        $monthly_amount = $_POST['monthly_amount'];
        $tenure_months = $_POST['tenure_months'];
        $gold_per_month = $_POST['gold_per_month'] ?? 0;
        $interest_rate = $_POST['interest_rate'] ?? 0;
        $max_customers = $_POST['max_customers'] ?? 100;
        $description = $_POST['description'] ?? '';
        $terms = $_POST['terms'] ?? '';
        $status = $_POST['status'] ?? 'active';
        
        try {
            $stmt = $conn->prepare("
                UPDATE schemes SET 
                    scheme_name = ?, scheme_type = ?, monthly_amount = ?, tenure_months = ?, 
                    gold_per_month = ?, interest_rate = ?, max_customers = ?, 
                    description = ?, terms = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $scheme_name, $scheme_type, $monthly_amount, $tenure_months,
                $gold_per_month, $interest_rate, $max_customers,
                $description, $terms, $status, $scheme_id
            ]);
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Scheme updated successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get all schemes
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT s.*, 
               (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.scheme_id = s.id AND cs.status = 'active') as active_customers,
               (SELECT SUM(cs.monthly_amount) FROM customer_schemes cs WHERE cs.scheme_id = s.id AND cs.status = 'active') as monthly_revenue
        FROM schemes s 
        WHERE 1=1";

$params = [];

if ($search) {
    $sql .= " AND (s.scheme_name LIKE ? OR s.scheme_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $sql .= " AND s.status = ?";
    $params[] = $status_filter;
} else {
    // By default, don't show archived schemes
    $sql .= " AND s.status != 'archived'";
}

$sql .= " ORDER BY s.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$schemes = $stmt->fetchAll();

// Get scheme for editing
$edit_scheme = null;
if ($action == 'edit' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] != 'POST') {
    $stmt = $conn->prepare("SELECT * FROM schemes WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_scheme = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheme Management | Clienta Digigold</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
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

        .currency, .number-display, .table td, .stat-value {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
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
            font-size: 1rem; /* Smaller font size as requested */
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

        .form-label { font-weight: 600; font-size: 0.85rem; color: #475569; }
        .form-control, .form-select { border: 2px solid #F1F5F9; border-radius: 10px; padding: 12px 15px; font-size: 0.9rem; }
        .form-control:focus { border-color: var(--primary-gold); box-shadow: none; }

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

        .btn-outline-gold {
            background: transparent;
            color: var(--primary-gold);
            border: 2px solid var(--primary-gold);
            border-radius: 10px;
            font-weight: 700;
            padding: 8px 16px;
            transition: 0.3s;
        }
        .btn-outline-gold:hover { background: var(--primary-gold); color: white; }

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
                <button class="btn btn-link text-dark me-3 d-lg-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <h4 class="fw-bold m-0 text-dark">Scheme Management</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addSchemeModal">
                    <i class="fas fa-plus me-2"></i>Create New Scheme
                </button>
                <span class="badge bg-light text-dark border px-3 py-2 number-display d-none d-md-block"><?php echo date('l, F j, Y'); ?></span>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card card-premium shadow-sm">
            <div class="card-header-premium">
                <span>Filter & Search</span>
                <a href="schemes.php?status=archived" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-archive me-1"></i>View Archived
                </a>
            </div>
            <div class="p-4">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Search Keyword</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Search by scheme name or code..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-muted small">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All Active Schemes</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="archived" <?php echo $status_filter == 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-dark w-100 fw-bold">Apply Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card card-premium shadow-sm">
            <div class="card-header-premium">
                <span>Active Schemes Portfolio</span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="schemesTable">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Scheme Name</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Tenure</th>
                                <th>Gold/Mo</th>
                                <th>Subscribers</th>
                                <th>Monthly Rev</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($schemes)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                                        <p>No schemes found matching your criteria.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schemes as $scheme): ?>
                                <tr>
                                    <td class="fw-bold text-muted small"><?php echo htmlspecialchars($scheme['scheme_code']); ?></td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($scheme['scheme_name']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo ucfirst($scheme['scheme_type']); ?>
                                        </span>
                                    </td>
                                    <td class="currency text-dark">₹<?php echo number_format($scheme['monthly_amount'], 2); ?></td>
                                    <td class="small"><?php echo $scheme['tenure_months']; ?> mo</td>
                                    <td class="small"><?php echo number_format($scheme['gold_per_month'], 3); ?>g</td>
                                    <td class="text-center fw-bold text-primary"><?php echo $scheme['active_customers']; ?></td>
                                    <td class="currency text-success">₹<?php echo number_format($scheme['monthly_revenue'] ?? 0, 2); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $scheme['status'] == 'active' ? 'bg-success-subtle text-success border border-success' : 
                                                ($scheme['status'] == 'inactive' ? 'bg-warning-subtle text-warning border border-warning' : 
                                                ($scheme['status'] == 'archived' ? 'bg-secondary-subtle text-secondary' : 'bg-info-subtle')); 
                                            ?> rounded-pill px-3">
                                            <?php echo ucfirst($scheme['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group" role="group">
                                            <?php if ($scheme['status'] != 'archived'): ?>
                                            <button type="button" class="btn btn-sm btn-light border" 
                                                    data-bs-toggle="modal" data-bs-target="#editSchemeModal"
                                                    onclick="editScheme(<?php echo htmlspecialchars(json_encode($scheme)); ?>)" title="Edit">
                                                <i class="fas fa-edit text-primary"></i>
                                            </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($scheme['status'] == 'archived'): ?>
                                                <a href="schemes.php?action=activate&id=<?php echo $scheme['id']; ?>" 
                                                   class="btn btn-sm btn-light border"
                                                   onclick="return confirm('Activate this scheme?')" title="Activate">
                                                    <i class="fas fa-undo text-success"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="schemes.php?action=delete&id=<?php echo $scheme['id']; ?>" 
                                                   class="btn btn-sm btn-light border"
                                                   onclick="return confirm('Are you sure you want to archive this scheme?')" title="Archive">
                                                    <i class="fas fa-archive text-danger"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="scheme_details.php?id=<?php echo $scheme['id']; ?>" 
                                               class="btn btn-sm btn-light border" title="View Details">
                                                <i class="fas fa-eye text-dark"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="addSchemeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" action="schemes.php?action=add">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Add New Scheme</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="scheme_name" class="form-label">Scheme Name *</label>
                                <input type="text" class="form-control" id="scheme_name" name="scheme_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="scheme_type" class="form-label">Scheme Type *</label>
                                <select class="form-select" id="scheme_type" name="scheme_type" required>
                                    <option value="monthly">Monthly Gold</option>
                                    <option value="quarterly">Quarterly Gold</option>
                                    <option value="custom">Custom Plan</option>
                                    <option value="silver">Silver Scheme</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="monthly_amount" class="form-label">Monthly Amount (₹) *</label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" class="form-control" id="monthly_amount" name="monthly_amount" min="5" step="1" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="tenure_months" class="form-label">Tenure (Months) *</label>
                                <input type="number" class="form-control" id="tenure_months" name="tenure_months" min="1" max="60" required>
                            </div>
                            <div class="col-md-6">
                                <label for="gold_per_month" class="form-label">Gold per Month (grams)</label>
                                <input type="number" class="form-control" id="gold_per_month" name="gold_per_month" step="0.001" min="0.001" placeholder="e.g., 0.500">
                            </div>
                            <div class="col-md-6">
                                <label for="interest_rate" class="form-label">Interest Rate (%)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="interest_rate" name="interest_rate" step="0.01" min="0" value="2.5">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="max_customers" class="form-label">Maximum Customers</label>
                                <input type="number" class="form-control" id="max_customers" name="max_customers" min="1" value="100">
                            </div>
                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label for="terms" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms" name="terms" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold px-4">Create Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="editSchemeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" id="editSchemeForm">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Edit Scheme Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_scheme_name" class="form-label">Scheme Name *</label>
                                <input type="text" class="form-control" id="edit_scheme_name" name="scheme_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_scheme_type" class="form-label">Scheme Type *</label>
                                <select class="form-select" id="edit_scheme_type" name="scheme_type" required>
                                    <option value="monthly">Monthly Gold</option>
                                    <option value="quarterly">Quarterly Gold</option>
                                    <option value="custom">Custom Plan</option>
                                    <option value="silver">Silver Scheme</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_monthly_amount" class="form-label">Monthly Amount (₹) *</label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" class="form-control" id="edit_monthly_amount" name="monthly_amount" min="500" step="100" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_tenure_months" class="form-label">Tenure (Months) *</label>
                                <input type="number" class="form-control" id="edit_tenure_months" name="tenure_months" min="6" max="60" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_gold_per_month" class="form-label">Gold per Month (grams)</label>
                                <input type="number" class="form-control" id="edit_gold_per_month" name="gold_per_month" step="0.001" min="0.001">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_interest_rate" class="form-label">Interest Rate (%)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="edit_interest_rate" name="interest_rate" step="0.01" min="0">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_max_customers" class="form-label">Maximum Customers</label>
                                <input type="number" class="form-control" id="edit_max_customers" name="max_customers" min="1">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label for="edit_terms" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="edit_terms" name="terms" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold px-4">Update Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        function toggleSidebar() { 
            document.getElementById('sidebar').classList.toggle('active'); 
        }

        // Edit scheme function
        function editScheme(scheme) {
            document.getElementById('edit_scheme_name').value = scheme.scheme_name;
            document.getElementById('edit_scheme_type').value = scheme.scheme_type;
            document.getElementById('edit_monthly_amount').value = scheme.monthly_amount;
            document.getElementById('edit_tenure_months').value = scheme.tenure_months;
            document.getElementById('edit_gold_per_month').value = scheme.gold_per_month || '';
            document.getElementById('edit_interest_rate').value = scheme.interest_rate || '';
            document.getElementById('edit_max_customers').value = scheme.max_customers || '';
            document.getElementById('edit_status').value = scheme.status;
            document.getElementById('edit_description').value = scheme.description || '';
            document.getElementById('edit_terms').value = scheme.terms || '';
            
            // Set form action
            document.getElementById('editSchemeForm').action = `schemes.php?action=edit&id=${scheme.id}`;
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('editSchemeModal'));
            modal.show();
        }

        // Initialize DataTable
        $(document).ready(function() {
            $('#schemesTable').DataTable({
                "pageLength": 10,
                "ordering": true,
                "searching": false, // Handled by custom search
                "info": true,
                "autoWidth": false,
                "language": {
                    "emptyTable": "No active schemes found",
                    "info": "Showing _START_ to _END_ of _TOTAL_ schemes"
                }
            });
        });
    </script>
</body>
</html>
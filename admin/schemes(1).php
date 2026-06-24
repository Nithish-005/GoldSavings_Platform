<?php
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
            $message = '<div class="alert alert-warning">Cannot archive scheme with active customers. Please move customers to another scheme first.</div>';
        } else {
            $stmt = $conn->prepare("UPDATE schemes SET status = 'archived', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$scheme_id]);
            
            $message = '<div class="alert alert-success">Scheme archived successfully!</div>';
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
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
            
            $message = '<div class="alert alert-success">Scheme added successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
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
            
            $message = '<div class="alert alert-success">Scheme updated successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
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
    <title>Scheme Management | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary-red: #DC2626;
            --primary-amber: #F59E0B;
            --primary-yellow: #FCD34D;
            --light-gray: #F9FAFB;
            --medium-gray: #E5E7EB;
            --text-gray: #4B5563;
            --sidebar-width: 250px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-gray);
            background-color: #ffffff;
            overflow-x: hidden;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1f2937, #111827);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            transition: transform 0.3s ease;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }

        .top-bar {
            background-color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-red);
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #b91c1c, #d97706);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.2);
        }

        .table thead th {
            border-top: none;
            background-color: var(--light-gray);
            color: var(--text-gray);
            font-weight: 600;
            padding: 12px 16px;
            border-bottom: 2px solid var(--medium-gray);
        }

        .badge {
            padding: 6px 12px;
            font-weight: 500;
            border-radius: 20px;
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1f2937, #111827);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            transition: transform 0.3s ease;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .sidebar-brand span {
            color: var(--primary-amber);
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: var(--primary-amber);
        }

        .nav-link i {
            width: 24px;
            margin-right: 10px;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'?>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Bar -->
        <div class="top-bar">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1>Scheme Management</h1>
            <div class="d-flex align-items-center">
                <span class="me-3 d-none d-md-block"><?php echo date('l, F j, Y'); ?></span>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSchemeModal">
                    <i class="fas fa-plus me-2"></i>Add New Scheme
                </button>
                <a href="schemes.php?status=archived" class="btn btn-outline-secondary ms-2">
                    <i class="fas fa-archive me-2"></i>View Archived
                </a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="search" placeholder="Search by name or code" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" name="status">
                            <option value="">All Active Schemes</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="archived" <?php echo $status_filter == 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Schemes Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="schemesTable">
                        <thead>
                            <tr>
                                <th>Scheme Code</th>
                                <th>Scheme Name</th>
                                <th>Type</th>
                                <th>Monthly Amount</th>
                                <th>Tenure</th>
                                <th>Gold/Month</th>
                                <th>Active Customers</th>
                                <th>Monthly Revenue</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($schemes)): ?>
                                <tr>
                                    <td colspan="10" class="text-center">No schemes found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($schemes as $scheme): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($scheme['scheme_code']); ?></td>
                                    <td><?php echo htmlspecialchars($scheme['scheme_name']); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst($scheme['scheme_type']); ?>
                                        </span>
                                    </td>
                                    <td>₹<?php echo number_format($scheme['monthly_amount'], 2); ?></td>
                                    <td><?php echo $scheme['tenure_months']; ?> months</td>
                                    <td><?php echo number_format($scheme['gold_per_month'], 3); ?>g</td>
                                    <td><?php echo $scheme['active_customers']; ?></td>
                                    <td>₹<?php echo number_format($scheme['monthly_revenue'] ?? 0, 2); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $scheme['status'] == 'active' ? 'bg-success' : 
                                                   ($scheme['status'] == 'inactive' ? 'bg-warning' : 
                                                   ($scheme['status'] == 'archived' ? 'bg-secondary' : 'bg-info')); 
                                        ?>">
                                            <?php echo ucfirst($scheme['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <?php if ($scheme['status'] != 'archived'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" data-bs-target="#editSchemeModal"
                                                    onclick="editScheme(<?php echo htmlspecialchars(json_encode($scheme)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($scheme['status'] == 'archived'): ?>
                                                <a href="schemes.php?action=activate&id=<?php echo $scheme['id']; ?>" 
                                                   class="btn btn-sm btn-outline-success"
                                                   onclick="return confirm('Activate this scheme?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="schemes.php?action=delete&id=<?php echo $scheme['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Are you sure you want to archive this scheme?')">
                                                    <i class="fas fa-archive"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="scheme_details.php?id=<?php echo $scheme['id']; ?>" 
                                               class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-eye"></i>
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
    
    <!-- Add Scheme Modal -->
    <div class="modal fade" id="addSchemeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="schemes.php?action=add">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Scheme</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="scheme_name" class="form-label">Scheme Name *</label>
                                <input type="text" class="form-control" id="scheme_name" name="scheme_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="scheme_type" class="form-label">Scheme Type *</label>
                                <select class="form-select" id="scheme_type" name="scheme_type" required>
                                    <option value="monthly">Monthly Gold</option>
                                    <option value="quarterly">Quarterly Gold</option>
                                    <option value="custom">Custom Plan</option>
                                    <option value="silver">Silver Scheme</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="monthly_amount" class="form-label">Monthly Amount (₹) *</label>
                                <input type="number" class="form-control" id="monthly_amount" name="monthly_amount" min="500" step="100" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tenure_months" class="form-label">Tenure (Months) *</label>
                                <input type="number" class="form-control" id="tenure_months" name="tenure_months" min="6" max="60" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gold_per_month" class="form-label">Gold per Month (grams)</label>
                                <input type="number" class="form-control" id="gold_per_month" name="gold_per_month" step="0.001" min="0.001" placeholder="e.g., 0.500">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="interest_rate" class="form-label">Interest Rate (%)</label>
                                <input type="number" class="form-control" id="interest_rate" name="interest_rate" step="0.01" min="0" value="2.5">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="max_customers" class="form-label">Maximum Customers</label>
                                <input type="number" class="form-control" id="max_customers" name="max_customers" min="1" value="100">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="terms" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms" name="terms" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Scheme Modal -->
    <div class="modal fade" id="editSchemeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="editSchemeForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Scheme</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_scheme_name" class="form-label">Scheme Name *</label>
                                <input type="text" class="form-control" id="edit_scheme_name" name="scheme_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_scheme_type" class="form-label">Scheme Type *</label>
                                <select class="form-select" id="edit_scheme_type" name="scheme_type" required>
                                    <option value="monthly">Monthly Gold</option>
                                    <option value="quarterly">Quarterly Gold</option>
                                    <option value="custom">Custom Plan</option>
                                    <option value="silver">Silver Scheme</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_monthly_amount" class="form-label">Monthly Amount (₹) *</label>
                                <input type="number" class="form-control" id="edit_monthly_amount" name="monthly_amount" min="500" step="100" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_tenure_months" class="form-label">Tenure (Months) *</label>
                                <input type="number" class="form-control" id="edit_tenure_months" name="tenure_months" min="6" max="60" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_gold_per_month" class="form-label">Gold per Month (grams)</label>
                                <input type="number" class="form-control" id="edit_gold_per_month" name="gold_per_month" step="0.001" min="0.001">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_interest_rate" class="form-label">Interest Rate (%)</label>
                                <input type="number" class="form-control" id="edit_interest_rate" name="interest_rate" step="0.01" min="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_max_customers" class="form-label">Maximum Customers</label>
                                <input type="number" class="form-control" id="edit_max_customers" name="max_customers" min="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="edit_terms" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="edit_terms" name="terms" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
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
                "searching": true,
                "info": true,
                "autoWidth": false
            });
        });
    </script>
</body>
</html>
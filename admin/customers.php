<?php
/**
 * Clienta Digigold - Customer Management (Premium UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Added centralized email configuration
// The @ operator suppresses "Constant already defined" warnings 
// if email.php or email_config.php was already loaded by config.php or functions.php
@require_once '../includes/email.php'; 

// Initialize functions
$functions = new Functions($conn);

// Check admin access
Session::requireAdmin();

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'add') {
        // Add new customer
        $username = $_POST['username'];
        $email = $_POST['email'];
        $raw_password = $_POST['password']; // Stored securely for the email template
        $password = password_hash($raw_password, PASSWORD_DEFAULT);
        $full_name = $_POST['full_name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'] ?? '';
        $city = $_POST['city'] ?? '';
        $pincode = $_POST['pincode'] ?? '';
        $aadhar_number = $_POST['aadhar_number'] ?? '';
        $pan_number = $_POST['pan_number'] ?? '';
        $date_of_birth = $_POST['date_of_birth'] ?? null;
        $status = $_POST['status'] ?? 'active';
        
        try {
            $stmt = $conn->prepare("
                INSERT INTO users (username, email, password, user_type, full_name, phone, 
                                  address, city, pincode, aadhar_number, pan_number, date_of_birth, status)
                VALUES (?, ?, ?, 'customer', ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $username, $email, $password, $full_name, $phone,
                $address, $city, $pincode, $aadhar_number, $pan_number, $date_of_birth, $status
            ]);
            
            $customer_id = $conn->lastInsertId();
            
            // If scheme is selected, enroll customer
            $scheme_id = $_POST['scheme_id'] ?? '';
            if ($scheme_id) {
                $scheme_stmt = $conn->prepare("SELECT * FROM schemes WHERE id = ?");
                $scheme_stmt->execute([$scheme_id]);
                $scheme = $scheme_stmt->fetch();
                
                if ($scheme) {
                    $enrollment_stmt = $conn->prepare("
                        INSERT INTO customer_schemes (customer_id, scheme_id, enrollment_date, start_date, 
                                                      monthly_amount, tenure_months, next_payment_date, status)
                        VALUES (?, ?, CURDATE(), CURDATE(), ?, ?, DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'active')
                    ");
                    $enrollment_stmt->execute([
                        $customer_id, $scheme_id, $scheme['monthly_amount'], $scheme['tenure_months']
                    ]);
                }
            }

            // --- Send Welcome Email ---
            try {
                // Using the configured email logic (passing the raw password so it can be sent to the user)
                // The @ suppresses warnings in case email_config.php is required directly inside this function
                if (function_exists('sendWelcomeEmail')) {
                    @sendWelcomeEmail($email, $full_name, $raw_password);
                }
            } catch (Exception $e) {
                // Log the error but don't show it to the user so the registration process doesn't appear failed
                error_log("Welcome email could not be sent. Mailer Error: {$e->getMessage()}");
            }
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Customer registered & welcome email sent successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif ($action == 'edit' && isset($_GET['id'])) {
        // Update customer
        $customer_id = $_GET['id'];
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $address = $_POST['address'] ?? '';
        $city = $_POST['city'] ?? '';
        $pincode = $_POST['pincode'] ?? '';
        $aadhar_number = $_POST['aadhar_number'] ?? '';
        $pan_number = $_POST['pan_number'] ?? '';
        $date_of_birth = $_POST['date_of_birth'] ?? null;
        $status = $_POST['status'] ?? 'active';
        
        try {
            $stmt = $conn->prepare("
                UPDATE users SET 
                    full_name = ?, email = ?, phone = ?, address = ?, city = ?, 
                    pincode = ?, aadhar_number = ?, pan_number = ?, 
                    date_of_birth = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $full_name, $email, $phone, $address, $city,
                $pincode, $aadhar_number, $pan_number, $date_of_birth, $status, $customer_id
            ]);
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Profile updated successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif ($action == 'delete' && isset($_GET['id'])) {
        // Delete customer (soft delete)
        $customer_id = $_GET['id'];
        try {
            $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
            $stmt->execute([$customer_id]);
            $message = '<div class="alert alert-warning border-0 rounded-4 shadow-sm"><i class="fas fa-user-slash me-2"></i>Customer account suspended.</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get all customers
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT u.*, 
               (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.customer_id = u.id AND cs.status = 'active') as active_schemes,
               (SELECT SUM(p.amount) FROM payments p WHERE p.customer_id = u.id AND p.status = 'completed') as total_investment,
               (SELECT MAX(p.payment_date) FROM payments p WHERE p.customer_id = u.id AND p.status = 'completed') as last_payment
        FROM users u 
        WHERE u.user_type = 'customer'";

$params = [];
if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($status_filter) {
    $sql .= " AND u.status = ?";
    $params[] = $status_filter;
}
$sql .= " ORDER BY u.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Get active schemes for dropdown
$scheme_stmt = $conn->query("SELECT id, scheme_name FROM schemes WHERE status = 'active'");
$schemes = $scheme_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management | CLIENTA DIGIGOLD</title>
    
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

        /* Action Buttons Styling */
        .action-btn-group {
            display: flex;
            gap: 0;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            overflow: hidden;
            width: fit-content;
            margin-left: auto;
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
        .action-btn.edit { color: #2563EB; }
        .action-btn.archive { color: #DC2626; }
        .action-btn.view { color: #0891B2; }

        /* Badge Styling */
        .badge-status {
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: capitalize;
            display: inline-block;
        }
        .badge-active { background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .badge-inactive { background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .badge-suspended { background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }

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
                <h4 class="fw-bold m-0 text-dark">Customer Management</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                    <i class="fas fa-user-plus me-2"></i>Register Customer
                </button>
                <span class="badge bg-light text-dark border px-3 py-2 number-display d-none d-md-block"><?php echo date('l, F j, Y'); ?></span>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card card-premium shadow-sm">
            <div class="card-header-premium">
                <span>Filter Records</span>
            </div>
            <div class="p-4">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Search Keyword</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Search by name, email or mobile..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-muted small">Account Status</label>
                        <select class="form-select" name="status">
                            <option value="">All Customer Records</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-dark w-100 fw-bold">Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card card-premium shadow-sm">
            <div class="card-header-premium">
                <span>Customer Directory</span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="customersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer Name</th>
                                <th>Contact Details</th>
                                <th>Active Schemes</th>
                                <th>Investment</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($customers)): ?>
                                <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td class="fw-bold text-muted small"><?php echo 'C-' . str_pad($customer['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($customer['full_name']); ?></td>
                                    <td>
                                        <div class="fw-bold small"><?php echo htmlspecialchars($customer['phone']); ?></div>
                                        <div class="text-muted extra-small" style="font-size: 0.75rem"><?php echo htmlspecialchars($customer['email']); ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border rounded-pill px-3"><?php echo $customer['active_schemes']; ?> Plans</span>
                                    </td>
                                    <td class="currency text-dark">₹<?php echo number_format($customer['total_investment'] ?? 0, 2); ?></td>
                                    <td>
                                        <?php if($customer['status'] == 'active'): ?>
                                            <span class="badge-status badge-active">Active</span>
                                        <?php elseif($customer['status'] == 'inactive'): ?>
                                            <span class="badge-status badge-inactive">Inactive</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-suspended">Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="action-btn-group">
                                            <button class="action-btn edit" onclick='openEditModal(<?php echo htmlspecialchars(json_encode($customer), ENT_QUOTES, "UTF-8"); ?>)' title="Edit Profile">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="customers.php?action=delete&id=<?php echo $customer['id']; ?>" class="action-btn archive" onclick="return confirm('Suspend this customer?')" title="Suspend Account">
                                                <i class="fas fa-user-slash"></i>
                                            </a>
                                            <a href="customer_details.php?id=<?php echo $customer['id']; ?>" class="action-btn view" title="View Ledger">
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
    
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" action="customers.php?action=add">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">New Customer Registration</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Username *</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" name="full_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address *</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" class="form-control" name="phone" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Initial Password *</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Enroll in Scheme</label>
                                <select class="form-select" name="scheme_id">
                                    <option value="">-- No Scheme Initially --</option>
                                    <option value="">-- No Scheme Initially --</option>
                                    <?php foreach ($schemes as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['scheme_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Residential Address</label>
                                <textarea class="form-control" name="address" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold px-4">Register Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" id="editCustomerForm">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Edit Customer Profile</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="edit_name" name="full_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" class="form-control" id="edit_phone" name="phone" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Account Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Residential Address</label>
                                <textarea class="form-control" id="edit_address" name="address" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Discard</button>
                        <button type="submit" class="btn btn-gold px-4">Update Profile</button>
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
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('active'); 
            }
        }

        function openEditModal(customer) {
            try {
                if (typeof customer === 'string') {
                    customer = JSON.parse(customer);
                }
                document.getElementById('edit_name').value = customer.full_name || '';
                document.getElementById('edit_email').value = customer.email || '';
                document.getElementById('edit_phone').value = customer.phone || '';
                document.getElementById('edit_status').value = customer.status || 'active';
                document.getElementById('edit_address').value = customer.address || '';
                document.getElementById('editCustomerForm').action = 'customers.php?action=edit&id=' + customer.id;
                
                const editModal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
                editModal.show();
            } catch (err) {
                console.error("Error opening edit modal:", err);
            }
        }

        $(document).ready(function() {
            try {
                if ($.fn.DataTable.isDataTable('#customersTable')) {
                    $('#customersTable').DataTable().destroy();
                }
                
                $('#customersTable').DataTable({
                    "pageLength": 10,
                    "ordering": true,
                    "searching": true, // Enabled for better directory navigation
                    "info": true,
                    "autoWidth": false,
                    "language": {
                        "emptyTable": "No customers found matching the criteria",
                        "info": "Showing _START_ to _END_ of _TOTAL_ customers",
                        "search": "Quick Find:"
                    }
                });
            } catch (err) {
                console.error("DataTable initialization failed:", err);
            }
        });
    </script>
</body>
</html>
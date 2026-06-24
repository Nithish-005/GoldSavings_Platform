<?php
/**
 * Clienta Digigold - Support Management (Clean UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['full_name'];
$functions = new Functions($conn);

// Get support ticket count for sidebar badge
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM support_tickets WHERE status IN ('open', 'in_progress')");
    $stmt->execute();
    $result = $stmt->fetch();
    $support_count = $result['count'] ?? 0;
} catch (PDOException $e) {
    $support_count = 0;
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Update ticket status
    if (isset($_POST['update_status'])) {
        $ticket_id = $_POST['ticket_id'];
        $status = $_POST['status'];
        
        try {
            $stmt = $conn->prepare("UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $ticket_id]);
            
            Session::setFlash('success', 'Ticket status updated successfully!');
            header('Location: support_man.php?view=' . $ticket_id);
            exit();
            
        } catch (PDOException $e) {
            $error = 'Failed to update status: ' . $e->getMessage();
        }
    }
    
    // Admin reply to ticket
    if (isset($_POST['admin_reply'])) {
        $ticket_id = $_POST['ticket_id'];
        $message = trim($_POST['message']);
        
        try {
            $stmt = $conn->prepare("INSERT INTO ticket_replies (ticket_id, user_id, user_type, message) VALUES (?, ?, 'admin', ?)");
            $stmt->execute([$ticket_id, $admin_id, $message]);
            
            $stmt = $conn->prepare("UPDATE support_tickets SET updated_at = NOW() WHERE id = ?");
            $stmt->execute([$ticket_id]);
            
            Session::setFlash('success', 'Reply sent successfully!');
            header('Location: support_man.php?view=' . $ticket_id);
            exit();
            
        } catch (PDOException $e) {
            $error = 'Failed to send reply: ' . $e->getMessage();
        }
    }
    
    // Delete ticket
    if (isset($_POST['delete_ticket'])) {
        $ticket_id = $_POST['ticket_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM ticket_replies WHERE ticket_id = ?");
            $stmt->execute([$ticket_id]);
            $stmt = $conn->prepare("DELETE FROM support_tickets WHERE id = ?");
            $stmt->execute([$ticket_id]);
            
            Session::setFlash('success', 'Ticket deleted successfully!');
            header('Location: support_man.php');
            exit();
        } catch (PDOException $e) { $error = 'Deletion failed.'; }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Build query for tickets
$query = "SELECT st.*, u.full_name as customer_name, u.email as customer_email, (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id = st.id) as reply_count FROM support_tickets st JOIN users u ON st.customer_id = u.id WHERE 1=1";
$params = [];

if ($status_filter) { $query .= " AND st.status = ?"; $params[] = $status_filter; }
if ($priority_filter) { $query .= " AND st.priority = ?"; $params[] = $priority_filter; }
if ($category_filter) { $query .= " AND st.category = ?"; $params[] = $category_filter; }
if ($search) {
    $query .= " AND (st.ticket_number LIKE ? OR st.subject LIKE ? OR u.full_name LIKE ?)";
    $s_p = "%$search%"; $params[] = $s_p; $params[] = $s_p; $params[] = $s_p;
}

$query .= " ORDER BY CASE st.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 END, st.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Statistics
$stats = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open, SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress, SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved, SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed, SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent FROM support_tickets")->fetch();

// Single Ticket View Logic
$current_ticket = null;
$ticket_replies = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $stmt = $conn->prepare("SELECT st.*, u.full_name as customer_name, u.email as customer_email, u.phone as customer_phone FROM support_tickets st JOIN users u ON st.customer_id = u.id WHERE st.id = ?");
    $stmt->execute([$_GET['view']]);
    $current_ticket = $stmt->fetch();
    if ($current_ticket) {
        $stmt = $conn->prepare("SELECT tr.*, u.full_name, u.user_type FROM ticket_replies tr LEFT JOIN users u ON tr.user_id = u.id WHERE tr.ticket_id = ? ORDER BY tr.created_at ASC");
        $stmt->execute([$_GET['view']]);
        $ticket_replies = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Management | CLIENTA DIGIGOLD</title>
    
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

        .currency, .number-display, .table td, .stat-value, .ticket-id {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
        }

        h1, h2, h3, h4, .page-title { font-family: 'Inter', sans-serif; }
        .sidebar-brand { font-family: 'Playfair Display', serif; }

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

        /* Top Bar Clean Design */
        .top-bar-clean {
            background: white;
            padding: 25px 35px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #E2E8F0;
        }
        
        .page-title {
            color: #4b5563;
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }

        /* Clean Card Design */
        .card-clean {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            margin-bottom: 25px;
        }

        .btn-orange-gradient {
            background: linear-gradient(to right, #ea4335, #f97316);
            color: white;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            transition: 0.3s;
        }
        .btn-orange-gradient:hover {
            background: linear-gradient(to right, #d33c2f, #ea580c);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(234, 67, 53, 0.2);
        }

        /* Table Design */
        .table-clean thead th {
            background-color: #f8f9fa;
            color: #4b5563;
            font-weight: 600;
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        .table-clean tbody td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
        }

        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-block;
        }

        .form-control, .form-select { 
            border: 1px solid #e5e7eb; 
            border-radius: 8px; 
            padding: 10px 15px; 
            font-size: 0.95rem; 
            color: #4b5563;
        }
        .form-control:focus, .form-select:focus { 
            border-color: #ea4335; 
            box-shadow: 0 0 0 0.2rem rgba(234, 67, 53, 0.1); 
        }

        /* Status & Priority UI */
        .bg-open { background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
        .bg-progress { background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .bg-resolved { background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .bg-closed { background-color: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; }

        .priority-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 8px; }
        .dot-urgent { background: var(--primary-red); box-shadow: 0 0 5px rgba(136,19,55,0.4); }
        .dot-high { background: #F59E0B; }
        .dot-medium { background: #3B82F6; }
        .dot-low { background: #10B981; }

        /* Action Buttons Group */
        .action-btn-group {
            display: flex;
            gap: 5px;
            justify-content: flex-end;
        }

        /* Conversation UI for Single Ticket View */
        .chat-container { max-height: 500px; overflow-y: auto; padding-right: 10px; }
        .chat-bubble { padding: 15px 20px; border-radius: 16px; margin-bottom: 15px; position: relative; max-width: 85%; }
        .admin-bubble { background: #1F2937; color: white; margin-left: auto; border-bottom-right-radius: 4px; }
        .customer-bubble { background: white; color: #334155; border: 1px solid #E2E8F0; border-bottom-left-radius: 4px; }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .top-bar-clean { flex-direction: column; align-items: flex-start; gap: 10px; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        
        <div class="top-bar-clean">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none p-0" onclick="toggleSidebar()">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <?php if ($current_ticket): ?>
                    <a href="support_man.php" class="btn btn-light border btn-sm me-3 px-3 rounded-pill"><i class="fas fa-arrow-left me-2"></i>Back</a>
                <?php endif; ?>
                <h2 class="page-title">Support Management</h2>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted" style="font-size: 0.95rem;">
                    <?php echo date('l, F j, Y'); ?>
                </span>
                <?php if (!$current_ticket): ?>
                <button class="btn btn-dark btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                    <i class="fas fa-plus me-1"></i> New Ticket
                </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($_SESSION['flash_messages'])): ?>
            <?php foreach ($_SESSION['flash_messages'] as $type => $msg): ?>
                <div class="alert alert-<?php echo $type == 'error' ? 'danger' : 'success'; ?> border-0 rounded-4 shadow-sm">
                    <?php echo $msg; ?>
                </div>
            <?php endforeach; ?>
            <?php unset($_SESSION['flash_messages']); ?>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger border-0 rounded-4 shadow-sm"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($current_ticket): ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card-clean h-100 d-flex flex-column border-0">
                        <div class="p-4 border-bottom bg-light bg-opacity-50" style="border-radius: 12px 12px 0 0;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1" style="font-family: 'Inter', sans-serif;"><?php echo htmlspecialchars($current_ticket['subject']); ?></h5>
                                    <div class="small text-muted ticket-id">Ref: #<?php echo $current_ticket['ticket_number']; ?></div>
                                </div>
                                <div class="text-end">
                                    <form method="POST" id="statusForm">
                                        <input type="hidden" name="ticket_id" value="<?php echo $current_ticket['id']; ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <select name="status" class="form-select form-select-sm fw-bold border-1 rounded-3" onchange="this.form.submit()">
                                            <option value="open" <?php echo $current_ticket['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                                            <option value="in_progress" <?php echo $current_ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                            <option value="resolved" <?php echo $current_ticket['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                            <option value="closed" <?php echo $current_ticket['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                        </select>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 flex-grow-1 bg-white">
                            <div class="chat-container">
                                <div class="chat-bubble customer-bubble shadow-sm">
                                    <div class="small fw-bold mb-1 text-primary">Initial Inquiry</div>
                                    <p class="mb-0 small lh-base"><?php echo nl2br(htmlspecialchars($current_ticket['message'])); ?></p>
                                    <div class="text-end mt-2 smaller text-muted opacity-75"><?php echo date('d M, h:i A', strtotime($current_ticket['created_at'])); ?></div>
                                </div>

                                <?php foreach ($ticket_replies as $reply): ?>
                                    <div class="chat-bubble shadow-sm <?php echo $reply['user_type'] == 'admin' ? 'admin-bubble' : 'customer-bubble'; ?>">
                                        <div class="small fw-bold mb-1 <?php echo $reply['user_type'] == 'admin' ? 'text-warning' : 'text-dark'; ?> opacity-75"><?php echo htmlspecialchars($reply['full_name']); ?></div>
                                        <p class="mb-0 small lh-base"><?php echo nl2br(htmlspecialchars($reply['message'])); ?></p>
                                        <div class="text-end mt-2 smaller opacity-50"><?php echo date('d M, h:i A', strtotime($reply['created_at'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="p-4 bg-light border-top" style="border-radius: 0 0 12px 12px;">
                            <form method="POST">
                                <input type="hidden" name="ticket_id" value="<?php echo $current_ticket['id']; ?>">
                                <div class="input-group">
                                    <textarea class="form-control" name="message" rows="2" placeholder="Draft your response here..." required></textarea>
                                    <button class="btn btn-dark px-4" name="admin_reply" type="submit" style="border-radius: 0 8px 8px 0;"><i class="fas fa-paper-plane"></i></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card-clean mb-4 border-0">
                        <div class="p-4 border-bottom bg-light bg-opacity-50" style="border-radius: 12px 12px 0 0;"><h6 class="fw-bold m-0 small text-uppercase text-muted">Ticket Context</h6></div>
                        <div class="p-4">
                            <div class="d-flex align-items-center mb-4">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3"><i class="fas fa-user-tie fa-lg"></i></div>
                                <div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($current_ticket['customer_name']); ?></div>
                                    <div class="small text-muted number-display"><?php echo htmlspecialchars($current_ticket['customer_phone']); ?></div>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-6 small text-muted">Priority Level</div>
                                <div class="col-6 text-end fw-bold small"><span class="priority-dot dot-<?php echo $current_ticket['priority']; ?>"></span><?php echo ucfirst($current_ticket['priority']); ?></div>
                                <div class="col-6 small text-muted">Category</div>
                                <div class="col-6 text-end fw-bold small"><?php echo ucfirst($current_ticket['category'] ?: 'General'); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="mailto:<?php echo $current_ticket['customer_email']; ?>" class="btn btn-outline-dark rounded-3"><i class="fas fa-envelope me-2"></i>Email Customer</a>
                        <button class="btn btn-outline-danger rounded-3 border-opacity-25" data-bs-toggle="modal" data-bs-target="#deleteConfirm"><i class="fas fa-trash-alt me-2"></i>Delete Ticket</button>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="card-clean">
                <div class="p-3">
                    <form method="GET" class="row g-3 align-items-center">
                        <div class="col-md-2">
                            <select class="form-select" name="category">
                                <option value="">All Categories</option>
                                <option value="general" <?php echo $category_filter == 'general' ? 'selected' : ''; ?>>General</option>
                                <option value="payment" <?php echo $category_filter == 'payment' ? 'selected' : ''; ?>>Payment</option>
                                <option value="scheme" <?php echo $category_filter == 'scheme' ? 'selected' : ''; ?>>Scheme</option>
                                <option value="technical" <?php echo $category_filter == 'technical' ? 'selected' : ''; ?>>Technical</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="priority">
                                <option value="">All Priorities</option>
                                <option value="low" <?php echo $priority_filter == 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo $priority_filter == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo $priority_filter == 'high' ? 'selected' : ''; ?>>High</option>
                                <option value="urgent" <?php echo $priority_filter == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="search" placeholder="Search ID, subject, or member..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="">All Status</option>
                                <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
                                <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn-orange-gradient w-100">Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card-clean">
                <div class="table-responsive">
                    <table class="table table-clean mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="ps-4">Ref #</th>
                                <th>Inquiry Subject</th>
                                <th>Member Profile</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tickets)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">No support tickets found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($tickets as $t): ?>
                                    <tr>
                                        <td class="ps-4 ticket-id small text-muted">#<?php echo $t['ticket_number']; ?></td>
                                        <td>
                                            <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo htmlspecialchars($t['subject']); ?></div>
                                            <div class="text-muted" style="font-size: 0.8rem;"><i class="fas fa-comment-dots me-1"></i> <?php echo $t['reply_count']; ?> Responses</div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo htmlspecialchars($t['customer_name']); ?></div>
                                            <div class="text-muted number-display" style="font-size: 0.8rem;"><?php echo date('d M, Y', strtotime($t['created_at'])); ?></div>
                                        </td>
                                        <td>
                                            <div class="text-muted" style="font-size: 0.9rem;"><?php echo ucfirst($t['category'] ?: 'General'); ?></div>
                                        </td>
                                        <td>
                                            <?php 
                                            $bgClass = '';
                                            $statusText = '';
                                            switch($t['status']) {
                                                case 'open': $bgClass = 'bg-open'; $statusText = 'Open'; break;
                                                case 'in_progress': $bgClass = 'bg-progress'; $statusText = 'In Progress'; break;
                                                case 'resolved': $bgClass = 'bg-resolved'; $statusText = 'Resolved'; break;
                                                default: $bgClass = 'bg-closed'; $statusText = 'Closed'; break;
                                            }
                                            ?>
                                            <span class="badge-status <?php echo $bgClass; ?>">
                                                <?php echo $statusText; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="priority-dot dot-<?php echo $t['priority']; ?>"></span>
                                            <span class="small fw-bold text-muted"><?php echo ucfirst($t['priority']); ?></span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="action-btn-group">
                                                <a href="support_man.php?view=<?php echo $t['id']; ?>" class="btn btn-sm btn-light border" title="View & Respond">
                                                    <i class="fas fa-reply text-secondary"></i>
                                                </a>
                                                <button class="btn btn-sm btn-light border" onclick="document.getElementById('del_ticket_id').value='<?php echo $t['id']; ?>'; new bootstrap.Modal(document.getElementById('deleteConfirm')).show();" title="Delete">
                                                    <i class="fas fa-trash-alt text-danger"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="deleteConfirm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <form method="POST">
                    <input type="hidden" name="ticket_id" id="del_ticket_id" value="<?php echo $current_ticket['id'] ?? ''; ?>">
                    <div class="modal-body p-4 text-center">
                        <i class="fas fa-exclamation-triangle text-danger display-4 mb-3"></i>
                        <h5 class="fw-bold" style="color: #4b5563;">Confirm Deletion</h5>
                        <p class="text-muted small">Are you sure? This will permanently remove all conversation logs for this ticket.</p>
                        <div class="d-flex gap-2 mt-4">
                            <button type="button" class="btn btn-light flex-grow-1 border" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="delete_ticket" class="btn btn-danger flex-grow-1">Delete</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="newTicketModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header bg-light border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" style="color: #4b5563;">Create Support Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert bg-primary-subtle text-primary border-0 rounded-3 small mb-4">
                        <i class="fas fa-info-circle me-2"></i> Use this form to open a ticket on behalf of a customer.
                    </div>
                    <form action="../support/create_ticket.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Customer Search</label>
                            <input type="text" class="form-control" id="customer_search" placeholder="Search customer by name, email, or phone...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Category</label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="general">General</option>
                                    <option value="technical">Technical</option>
                                    <option value="billing">Billing</option>
                                    <option value="scheme">Scheme</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold text-uppercase">Priority</label>
                                <select class="form-select" id="priority" name="priority" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold text-uppercase">Message Description</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light border px-4 rounded-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-dark px-4 rounded-3">Create Ticket</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }
        
        // Auto-scroll chat to bottom if viewing a ticket
        document.addEventListener("DOMContentLoaded", function() {
            const chatContainer = document.querySelector('.chat-container');
            if (chatContainer) {
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        });
    </script>
</body>
</html>
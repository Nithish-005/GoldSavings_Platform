<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/lang.php'; // Multi-language support

// Add these headers AFTER session_start() or require_once statements
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Also add a unique version parameter to CSS/JS
$version = time(); 

// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Handle new ticket submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_ticket'])) {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $category = $_POST['category'];
    $priority = $_POST['priority'];
    
    // Generate unique ticket number
    $ticket_number = 'TICKET-' . date('Ymd') . '-' . strtoupper(Functions::generateRandomString(6));
    
    try {
        // Insert ticket
        $stmt = $conn->prepare("
            INSERT INTO support_tickets 
            (ticket_number, customer_id, subject, message, category, priority, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'open')
        ");
        $stmt->execute([$ticket_number, $customer_id, $subject, $message, $category, $priority]);
        $ticket_id = $conn->lastInsertId();
        
        // Send email notification (optional)
        // Get customer email
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch();
        
        // Include email service if available
        if (file_exists('../includes/email.php')) {
            require_once '../includes/email.php';
            $emailService->sendTicketConfirmation($customer['email'], $ticket_number, $subject, $message);
        }
        
        Session::setFlash('success', 'Support ticket created successfully! Ticket Number: ' . $ticket_number);
        header('Location: support.php?view=' . $ticket_id);
        exit();
        
    } catch (PDOException $e) {
        $error = 'Failed to create ticket: ' . $e->getMessage();
    }
}

// Handle ticket reply
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply_ticket'])) {
    $ticket_id = $_POST['ticket_id'];
    $reply_message = trim($_POST['reply_message']);
    
    // Verify ticket belongs to customer
    $stmt = $conn->prepare("SELECT * FROM support_tickets WHERE id = ? AND customer_id = ?");
    $stmt->execute([$ticket_id, $customer_id]);
    $ticket = $stmt->fetch();
    
    if ($ticket) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO ticket_replies 
                (ticket_id, user_id, user_type, message) 
                VALUES (?, ?, 'customer', ?)
            ");
            $stmt->execute([$ticket_id, $customer_id, $reply_message]);
            
            // Update ticket timestamp
            $stmt = $conn->prepare("UPDATE support_tickets SET updated_at = NOW() WHERE id = ?");
            $stmt->execute([$ticket_id]);
            
            Session::setFlash('success', 'Reply sent successfully!');
            header('Location: support.php?view=' . $ticket_id);
            exit();
            
        } catch (PDOException $e) {
            $error = 'Failed to send reply: ' . $e->getMessage();
        }
    } else {
        $error = 'Ticket not found or access denied.';
    }
}

// Get customer tickets
$stmt = $conn->prepare("
    SELECT * FROM support_tickets 
    WHERE customer_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$customer_id]);
$tickets = $stmt->fetchAll();

// Get specific ticket details if viewing
$current_ticket = null;
$ticket_replies = [];
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $ticket_id = $_GET['view'];
    
    // Get ticket
    $stmt = $conn->prepare("
        SELECT * FROM support_tickets 
        WHERE id = ? AND customer_id = ?
    ");
    $stmt->execute([$ticket_id, $customer_id]);
    $current_ticket = $stmt->fetch();
    
    if ($current_ticket) {
        // Get replies
        $stmt = $conn->prepare("
            SELECT tr.*, u.full_name, u.user_type 
            FROM ticket_replies tr 
            LEFT JOIN users u ON tr.user_id = u.id 
            WHERE tr.ticket_id = ? 
            ORDER BY tr.created_at ASC
        ");
        $stmt->execute([$ticket_id]);
        $ticket_replies = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Center | <?php echo APP_NAME; ?></title>
    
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
        
        .fs-7 { font-size: 0.8rem; }
        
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

        /* --- Cards --- */
        .premium-card {
            background: white;
            border-radius: 15px;
            border: 1px solid rgba(180, 148, 31, 0.1);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .card-header-premium {
            background: #fff;
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        /* --- Tickets List --- */
        .ticket-item {
            padding: 18px;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.3s ease;
            position: relative;
            background: white;
        }
        
        .ticket-item:last-child { border-bottom: none; }
        
        .ticket-item:hover {
            background-color: #fffcf0; /* Light gold tint */
        }
        
        .ticket-item.active {
            background-color: #fffbeb;
            border-left: 4px solid var(--primary-gold);
        }
        
        .ticket-item.active h6 { color: var(--primary-red); }

        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-open { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .status-in_progress { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-resolved { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .status-closed { background-color: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; }

        /* Priority Badges */
        .priority-badge {
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 2px 8px;
            border-radius: 4px;
        }
        
        .priority-low { color: #059669; background: #ecfdf5; }
        .priority-medium { color: #d97706; background: #fffbeb; }
        .priority-high { color: #dc2626; background: #fef2f2; }
        .priority-urgent { color: white; background: #dc2626; }

        /* --- Chat Bubbles --- */
        .chat-container {
            background-color: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            max-height: 500px;
            overflow-y: auto;
        }
        
        .reply-bubble {
            padding: 15px 20px;
            border-radius: 18px;
            margin-bottom: 20px;
            max-width: 85%;
            position: relative;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .reply-customer {
            background-color: white;
            color: #334155;
            margin-left: auto;
            border-bottom-right-radius: 4px;
            border: 1px solid #e2e8f0;
        }
        
        .reply-admin {
            background: linear-gradient(135deg, var(--primary-red), #be123c);
            color: white;
            margin-right: auto;
            border-bottom-left-radius: 4px;
        }
        
        .reply-meta {
            font-size: 0.7rem;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            opacity: 0.8;
        }
        
        .btn-gold {
            background: linear-gradient(135deg, #B4941F 0%, #E5C766 50%, #B4941F 100%);
            background-size: 200% auto;
            color: white;
            border: none;
            padding: 12px;
            font-weight: 700;
            border-radius: 8px;
            text-transform: uppercase;
            font-size: 0.8rem;
            transition: 0.5s;
        }
        .btn-gold:hover { background-position: right center; color: white; }

        .btn-red {
            background: var(--primary-red);
            color: white;
            border: none;
        }
        .btn-red:hover { background: #991b1b; color: white; }

        /* --- PWA Nav --- */
        .pwa-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(180, 148, 31, 0.15);
            display: flex; padding: 12px 0; z-index: 2000;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.05);
        }
        .pwa-nav-item { flex: 1; text-align: center; color: #94A3B8; text-decoration: none; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; }
        .pwa-nav-item i { display: block; font-size: 1.3rem; margin-bottom: 4px; }
        .pwa-nav-item.active { color: var(--primary-red); }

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

        /* Form Controls */
        .form-label-premium {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
            color: #64748B;
        }
        
        .form-control-premium {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-chevron-left me-2"></i> Dashboard
                </a>
                
                <!-- Added Logo & Title -->
                <div class="d-flex align-items-center">
                    <img src="../assets/images/logo.png" alt="Logo" height="30" class="me-2">
                    <h5 class="mb-0 fw-bold d-none d-sm-block text-white">Support Center</h5>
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

    <div class="container mt-4">
        <?php Session::displayFlash(); ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="row g-4">
            <!-- Left Column: Ticket List -->
            <div class="col-lg-4 order-2 order-lg-1">
                <div class="premium-card h-100">
                    <div class="card-header-premium d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark">My Tickets</h6>
                        <button class="btn btn-sm btn-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                            <i class="fas fa-plus me-1"></i> New
                        </button>
                    </div>
                    <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                        <?php if (empty($tickets)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-ticket-alt fa-3x text-muted mb-3 opacity-25"></i>
                                <p class="text-muted small">No support tickets found</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($tickets as $ticket): ?>
                                <a href="support.php?view=<?php echo $ticket['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <div class="ticket-item <?php echo $current_ticket && $current_ticket['id'] == $ticket['id'] ? 'active' : ''; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <h6 class="fw-bold mb-0 text-truncate" style="max-width: 70%;">
                                                <?php echo htmlspecialchars($ticket['subject']); ?>
                                            </h6>
                                            <span class="status-badge status-<?php echo $ticket['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                            </span>
                                        </div>
                                        
                                        <p class="text-muted small mb-2 text-truncate">
                                            <?php echo substr(htmlspecialchars($ticket['message']), 0, 80); ?>...
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="badge bg-light text-dark border me-1" style="font-size: 0.65rem;">
                                                    <?php echo ucfirst($ticket['category']); ?>
                                                </span>
                                                <span class="priority-badge priority-<?php echo $ticket['priority']; ?>">
                                                    <?php echo ucfirst($ticket['priority']); ?>
                                                </span>
                                            </div>
                                            <small class="text-muted fs-7">
                                                <?php echo Functions::formatDate($ticket['created_at']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Ticket Details -->
            <div class="col-lg-8 order-1 order-lg-2">
                <?php if ($current_ticket): ?>
                    <div class="premium-card">
                        <div class="card-header-premium bg-light">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h5 class="mb-0 fw-bold premium-font"><?php echo htmlspecialchars($current_ticket['subject']); ?></h5>
                                        <span class="status-badge status-<?php echo $current_ticket['status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $current_ticket['status'])); ?>
                                        </span>
                                    </div>
                                    <small class="text-muted">ID: #<?php echo $current_ticket['ticket_number']; ?> • <?php echo Functions::formatDate($current_ticket['created_at'], 'd M, Y h:i A'); ?></small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body p-4">
                            <!-- Original Message Box -->
                            <div class="bg-white border rounded-4 p-4 mb-4 shadow-sm">
                                <h6 class="text-uppercase text-muted fw-bold small mb-2 ls-1">Original Request</h6>
                                <p class="mb-0 text-dark"><?php echo nl2br(htmlspecialchars($current_ticket['message'])); ?></p>
                            </div>
                            
                            <!-- Conversation History -->
                            <h6 class="text-uppercase text-muted fw-bold small mb-3 ls-1">Conversation History</h6>
                            <div class="chat-container mb-4">
                                <?php if (empty($ticket_replies)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-comments fa-2x text-muted mb-2 opacity-25"></i>
                                        <p class="text-muted small">No replies yet. Our team will respond shortly.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($ticket_replies as $reply): ?>
                                        <div class="d-flex w-100">
                                            <?php if ($reply['user_type'] == 'customer'): ?>
                                                <div class="reply-bubble reply-customer">
                                                    <div class="reply-meta text-end">
                                                        <span class="fw-bold">You</span> • <?php echo Functions::formatDate($reply['created_at'], 'h:i A'); ?>
                                                    </div>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($reply['message'])); ?></p>
                                                </div>
                                            <?php else: ?>
                                                <div class="reply-bubble reply-admin">
                                                    <div class="reply-meta text-white-50">
                                                        <span class="fw-bold text-white"><?php echo htmlspecialchars($reply['full_name']); ?> (Support)</span> • <?php echo Functions::formatDate($reply['created_at'], 'h:i A'); ?>
                                                    </div>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($reply['message'])); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Reply Form -->
                            <?php if ($current_ticket['status'] != 'closed' && $current_ticket['status'] != 'resolved'): ?>
                            <form method="POST" class="mt-auto">
                                <input type="hidden" name="ticket_id" value="<?php echo $current_ticket['id']; ?>">
                                <div class="mb-3">
                                    <label for="reply_message" class="form-label-premium">Add a Reply</label>
                                    <textarea class="form-control form-control-premium" id="reply_message" name="reply_message" rows="3" 
                                              placeholder="Type your reply here..." required></textarea>
                                </div>
                                <div class="text-end">
                                    <button type="submit" name="reply_ticket" class="btn btn-gold px-4 shadow-sm">
                                        <i class="fas fa-paper-plane me-2"></i>Send Reply
                                    </button>
                                </div>
                            </form>
                            <?php else: ?>
                                <div class="alert alert-secondary border-0 rounded-3 d-flex align-items-center">
                                    <i class="fas fa-lock me-3 text-muted"></i>
                                    <div>
                                        <strong>This ticket is closed.</strong><br>
                                        <span class="small">If you need further assistance, please create a new ticket.</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="premium-card h-100">
                        <div class="card-body text-center py-5 d-flex flex-column align-items-center justify-content-center h-100">
                            <div class="bg-light p-4 rounded-circle mb-4">
                                <i class="fas fa-headset fa-4x text-muted opacity-25"></i>
                            </div>
                            <h4 class="premium-font mb-2">Welcome to Support Center</h4>
                            <p class="text-muted mb-4 px-5">Select an existing ticket from the left to view details or create a new request for assistance.</p>
                            <button class="btn btn-gold rounded-pill px-5 shadow-sm" data-bs-toggle="modal" data-bs-target="#newTicketModal">
                                <i class="fas fa-plus-circle me-2"></i>Create Ticket
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- New Ticket Modal -->
    <div class="modal fade" id="newTicketModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <h5 class="modal-title premium-font">New Support Request</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="subject" class="form-label-premium">Subject *</label>
                            <input type="text" class="form-control form-control-premium" id="subject" name="subject" 
                                   placeholder="Brief description of issue" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="category" class="form-label-premium">Category</label>
                                <select class="form-select form-control-premium" id="category" name="category" required>
                                    <option value="general">General Inquiry</option>
                                    <option value="technical">Technical Issue</option>
                                    <option value="billing">Billing/Payment</option>
                                    <option value="scheme">Scheme Related</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="priority" class="form-label-premium">Priority</label>
                                <select class="form-select form-control-premium" id="priority" name="priority" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-2">
                            <label for="message" class="form-label-premium">Message *</label>
                            <textarea class="form-control form-control-premium" id="message" name="message" rows="5" 
                                      placeholder="Describe your issue in detail..." required></textarea>
                            <div id="charCounter" class="text-end text-muted small mt-1">0/2000</div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_ticket" class="btn btn-gold rounded-pill px-4">Submit Ticket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script>
        // Auto-focus message field in modal
        document.getElementById('newTicketModal').addEventListener('shown.bs.modal', function () {
            document.getElementById('subject').focus();
        });
        
        // Character counter for message
        document.getElementById('message').addEventListener('input', function() {
            const maxLength = 2000;
            const currentLength = this.value.length;
            const counter = document.getElementById('charCounter');
            
            counter.textContent = `${currentLength}/${maxLength} characters`;
            
            if (currentLength > maxLength) {
                counter.style.color = '#DC2626';
            } else if (currentLength > maxLength * 0.9) {
                counter.style.color = '#F59E0B';
            } else {
                counter.style.color = '#6B7280';
            }
        });
    </script>
</body>
</html>
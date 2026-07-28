<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/db.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

// Allow access to admin users or check if user has admin-like roles
$user_role = $_SESSION['user']['role'] ?? '';
$is_admin = ($user_role === 'admin' || $user_role === 'superadmin' || has_permission('admin') || has_permission('funding.admin'));

if (!$is_admin) {
    http_response_code(403);
    die('<h2>Access Denied</h2><p>You need administrator permissions to access this page.</p>
         <p><a href="dashboard.php">Back to Dashboard</a></p>');
}

$page_title = 'Community Funding Administration';

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['approve_funding'])) {
            $fundingId = (int)$_POST['funding_id'];
            $remarks = trim($_POST['remarks'] ?? '');
            
            $stmt = $pdo->prepare("
                UPDATE general_funding 
                SET status = 'Approved', 
                    approved_by = ?, 
                    approved_at = NOW(),
                    remarks = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $remarks, $fundingId]);
            
            // Get funding details for logging
            $stmt = $pdo->prepare("
                SELECT gf.*, p.full_name, p.cnic 
                FROM general_funding gf
                INNER JOIN persons p ON gf.person_id = p.id
                WHERE gf.id = ?
            ");
            $stmt->execute([$fundingId]);
            $funding = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Log activity
            $activityDesc = "Approved funding contribution #$fundingId by " . $funding['full_name'] . 
                           " (CNIC: " . $funding['cnic'] . ") - Purpose: " . $funding['funding_purpose'] . 
                           ", Amount: Rs. " . number_format($funding['amount'], 2);
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (?, ?, 'update', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $_SESSION['user_id'],
                $_SESSION['username'],
                $activityDesc,
                'funding_admin.php',
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                session_id()
            ]);
            
            $success = "Funding contribution approved successfully!";
            
        } elseif (isset($_POST['reject_funding'])) {
            $fundingId = (int)$_POST['funding_id'];
            $remarks = trim($_POST['remarks'] ?? '');
            
            if (empty($remarks)) {
                throw new Exception('Please provide a reason for rejection.');
            }
            
            $stmt = $pdo->prepare("
                UPDATE general_funding 
                SET status = 'Rejected', 
                    approved_by = ?, 
                    approved_at = NOW(),
                    remarks = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $remarks, $fundingId]);
            
            // Get funding details for logging
            $stmt = $pdo->prepare("
                SELECT gf.*, p.full_name, p.cnic 
                FROM general_funding gf
                INNER JOIN persons p ON gf.person_id = p.id
                WHERE gf.id = ?
            ");
            $stmt->execute([$fundingId]);
            $funding = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Log activity
            $activityDesc = "Rejected funding contribution #$fundingId by " . $funding['full_name'] . 
                           " (CNIC: " . $funding['cnic'] . ") - Reason: $remarks";
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (?, ?, 'update', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $_SESSION['user_id'],
                $_SESSION['username'],
                $activityDesc,
                'funding_admin.php',
                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                session_id()
            ]);
            
            $error = "Funding contribution rejected.";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Funding Admin Error: " . $e->getMessage());
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$whereConditions = [];
$params = [];

if ($filter === 'pending') {
    $whereConditions[] = "gf.status = 'Pending'";
} elseif ($filter === 'approved') {
    $whereConditions[] = "gf.status = 'Approved'";
} elseif ($filter === 'rejected') {
    $whereConditions[] = "gf.status = 'Rejected'";
} elseif ($filter === 'outside') {
    $whereConditions[] = "gf.submission_type = 'on_behalf'";
}

if (!empty($searchQuery)) {
    $whereConditions[] = "(p.full_name LIKE ? OR p.cnic LIKE ? OR gf.transaction_reference LIKE ?)";
    $searchParam = "%$searchQuery%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

try {
    $query = "
        SELECT 
            gf.*,
            p.full_name,
            p.cnic,
            p.contact_no,
            v.name AS village_name,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
            u.username AS approved_by_username
        FROM general_funding gf
        INNER JOIN persons p ON gf.person_id = p.id
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN relatives rv ON rv.person_id = p.id
        LEFT JOIN users u ON gf.approved_by = u.id
        $whereClause
        GROUP BY gf.id
        ORDER BY gf.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $fundings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total_submissions,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
            SUM(CASE WHEN submission_type = 'on_behalf' THEN 1 ELSE 0 END) as outside_count,
            SUM(CASE WHEN status = 'Approved' THEN amount ELSE 0 END) as total_approved_amount,
            SUM(amount) as total_amount
        FROM general_funding
    ";
    $stats = $pdo->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Get funding by purpose
    $purposeQuery = "
        SELECT 
            funding_purpose,
            COUNT(*) as count,
            SUM(amount) as total_amount,
            SUM(CASE WHEN status = 'Approved' THEN amount ELSE 0 END) as approved_amount
        FROM general_funding
        GROUP BY funding_purpose
        ORDER BY total_amount DESC
    ";
    $purposeStats = $pdo->query($purposeQuery)->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $fundings = [];
    $stats = [];
    $error = 'Database error: ' . $e->getMessage();
    error_log("Funding Admin Query Error: " . $e->getMessage());
}

include 'header.php';
?>

<style>
    .admin-menu {
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        padding: 1rem;
        margin-bottom: 1.5rem;
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .admin-menu .btn {
        border-radius: 0.5rem;
        padding: 0.5rem 1rem;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .admin-menu .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    .stat-card {
        border-radius: 0.75rem;
        padding: 1.5rem;
        color: white;
        margin-bottom: 1.5rem;
        transition: transform 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .stat-card h3 {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    .stat-card p {
        margin: 0;
        font-size: 1.1rem;
    }
    .bg-gradient-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .bg-gradient-warning {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
    .bg-gradient-success {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    .bg-gradient-danger {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }
    .funding-table {
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    .table-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.5rem;
    }
    .badge-pending {
        background: #ffc107;
        color: #000;
    }
    .badge-approved {
        background: #28a745;
    }
    .badge-rejected {
        background: #dc3545;
    }
    .action-buttons .btn {
        margin: 0 0.25rem;
    }
    .proof-preview {
        max-width: 100px;
        max-height: 100px;
        cursor: pointer;
        border: 2px solid #ddd;
        border-radius: 0.25rem;
        transition: all 0.3s ease;
    }
    .proof-preview:hover {
        transform: scale(1.5);
        z-index: 1000;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    
    /* Print Styles */
    @media print {
        .admin-menu, .action-buttons, .btn, .modal {
            display: none !important;
        }
        .stat-card {
            page-break-inside: avoid;
        }
        .table {
            font-size: 11px;
        }
        .funding-table {
            box-shadow: none;
        }
    }
</style>

<div class="container-fluid mt-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-cash-stack"></i> Community Funding Administration</h2>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <!-- Admin Navigation Menu -->
    <div class="admin-menu">
        <a href="funding_admin.php" class="btn <?= empty($filter) || $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
            <span class="badge bg-light text-dark ms-1"><?= $stats['total_submissions'] ?? 0 ?></span>
        </a>
        <a href="funding_admin.php?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">
            <i class="bi bi-clock-history"></i> Pending Review
            <span class="badge bg-light text-dark ms-1"><?= $stats['pending_count'] ?? 0 ?></span>
        </a>
        <a href="funding_admin.php?filter=approved" class="btn <?= $filter === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">
            <i class="bi bi-check-circle"></i> Approved
            <span class="badge bg-light text-dark ms-1"><?= $stats['approved_count'] ?? 0 ?></span>
        </a>
        <a href="funding_admin.php?filter=rejected" class="btn <?= $filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">
            <i class="bi bi-x-circle"></i> Rejected
            <span class="badge bg-light text-dark ms-1"><?= $stats['rejected_count'] ?? 0 ?></span>
        </a>
        <a href="funding_admin.php?filter=outside" class="btn <?= $filter === 'outside' ? 'btn-info' : 'btn-outline-info' ?>">
            <i class="bi bi-person-plus"></i> Outside Nawarkhel
            <span class="badge bg-light text-dark ms-1"><?= $stats['outside_count'] ?? 0 ?></span>
        </a>
        <div class="ms-auto d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer"></i> Print
            </button>
            <button onclick="exportToCSV()" class="btn btn-outline-info">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
            </button>
            <a href="community_funding.php" class="btn btn-outline-primary" target="_blank">
                <i class="bi bi-box-arrow-up-right"></i> View Public Page
            </a>
        </div>
    </div>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-3">
            <div class="stat-card bg-gradient-primary">
                <h3><?= number_format($stats['total_submissions'] ?? 0) ?></h3>
                <p><i class="bi bi-list-ul"></i> Total Submissions</p>
                <small>Rs. <?= number_format($stats['total_amount'] ?? 0, 2) ?></small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-gradient-warning">
                <h3><?= number_format($stats['pending_count'] ?? 0) ?></h3>
                <p><i class="bi bi-clock-history"></i> Pending Review</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-gradient-success">
                <h3><?= number_format($stats['approved_count'] ?? 0) ?></h3>
                <p><i class="bi bi-check-circle"></i> Approved</p>
                <small>Rs. <?= number_format($stats['total_approved_amount'] ?? 0, 2) ?></small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-gradient-danger">
                <h3><?= number_format($stats['rejected_count'] ?? 0) ?></h3>
                <p><i class="bi bi-x-circle"></i> Rejected</p>
            </div>
        </div>
    </div>
    
    <!-- Funding by Purpose -->
    <?php if (!empty($purposeStats)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Funding by Purpose</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($purposeStats as $purpose): ?>
                                <div class="col-md-4 mb-3">
                                    <div class="border rounded p-3">
                                        <h6 class="text-primary"><?= htmlspecialchars($purpose['funding_purpose']) ?></h6>
                                        <p class="mb-1">
                                            <strong>Submissions:</strong> <?= $purpose['count'] ?><br>
                                            <strong>Total:</strong> Rs. <?= number_format($purpose['total_amount'], 2) ?><br>
                                            <strong>Approved:</strong> Rs. <?= number_format($purpose['approved_amount'], 2) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Search and Current View -->
    <div class="row mb-3">
        <div class="col-md-8">
            <form method="GET" class="d-flex">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <input type="text" 
                       name="search" 
                       class="form-control me-2" 
                       placeholder="Search by name, CNIC, or reference..."
                       value="<?= htmlspecialchars($searchQuery) ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Search
                </button>
                <?php if (!empty($searchQuery)): ?>
                    <a href="?filter=<?= htmlspecialchars($filter) ?>" class="btn btn-secondary ms-2">
                        <i class="bi bi-x"></i> Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>
        <div class="col-md-4 text-end">
            <div class="alert alert-info mb-0 py-2">
                <strong>Current View:</strong> 
                <?php 
                    if ($filter === 'pending') echo '<span class="badge bg-warning text-dark">Pending</span>';
                    elseif ($filter === 'approved') echo '<span class="badge bg-success">Approved</span>';
                    elseif ($filter === 'rejected') echo '<span class="badge bg-danger">Rejected</span>';
                    else echo '<span class="badge bg-primary">All Records</span>';
                ?>
                <?php if (!empty($searchQuery)): ?>
                    <br><small>Searching: "<?= htmlspecialchars($searchQuery) ?>"</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Funding Table -->
    <div class="funding-table">
        <div class="table-header">
            <h4 class="mb-0">
                <i class="bi bi-table"></i> 
                <?php 
                    if ($filter === 'pending') echo 'Pending Contributions';
                    elseif ($filter === 'approved') echo 'Approved Contributions';
                    elseif ($filter === 'rejected') echo 'Rejected Contributions';
                    else echo 'All Contributions';
                ?>
                (<?= count($fundings) ?> records)
            </h4>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Contributor</th>
                        <th>Purpose</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Transaction Ref</th>
                        <th>Payment Proof</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fundings)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">No funding contributions found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fundings as $funding): ?>
                            <tr>
                                <td><strong>#<?= $funding['id'] ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($funding['full_name']) ?></strong><br>
                                    <small class="text-muted">
                                        CNIC: <?= htmlspecialchars($funding['cnic']) ?><br>
                                        <?php if ($funding['village_name']): ?>
                                            Village: <?= htmlspecialchars($funding['village_name']) ?><br>
                                        <?php endif; ?>
                                        <?php if ($funding['submission_type'] === 'on_behalf'): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-person-plus"></i> Submitted On Behalf
                                            </span><br>
                                            <strong>By:</strong> <?= htmlspecialchars($funding['submitter_name']) ?><br>
                                            <strong>Contact:</strong> <?= htmlspecialchars($funding['submitter_contact']) ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?= htmlspecialchars($funding['funding_purpose']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-success">Rs. <?= number_format($funding['amount'], 2) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($funding['payment_method']) ?></td>
                                <td>
                                    <small style="font-family: monospace;">
                                        <?= htmlspecialchars($funding['transaction_reference']) ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($funding['payment_proof']): ?>
                                        <?php 
                                            $ext = strtolower(pathinfo($funding['payment_proof'], PATHINFO_EXTENSION));
                                            if (in_array($ext, ['jpg', 'jpeg', 'png'])): 
                                        ?>
                                            <img src="<?= htmlspecialchars($funding['payment_proof']) ?>" 
                                                 class="proof-preview" 
                                                 alt="Payment Proof"
                                                 onclick="window.open('<?= htmlspecialchars($funding['payment_proof']) ?>', '_blank')">
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars($funding['payment_proof']) ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-file-pdf"></i> View PDF
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">No proof</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= strtolower($funding['status']) ?>">
                                        <?= $funding['status'] ?>
                                    </span>
                                    <?php if ($funding['remarks']): ?>
                                        <br><small class="text-muted">
                                            <i class="bi bi-chat-left-quote"></i> <?= htmlspecialchars(substr($funding['remarks'], 0, 30)) ?>...
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small>
                                        <?= date('M j, Y', strtotime($funding['created_at'])) ?><br>
                                        <?= date('g:i A', strtotime($funding['created_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($funding['status'] === 'Pending'): ?>
                                        <div class="action-buttons">
                                            <button type="button" 
                                                    class="btn btn-sm btn-success" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#approveModal<?= $funding['id'] ?>">
                                                <i class="bi bi-check-circle"></i> Approve
                                            </button>
                                            <button type="button" 
                                                    class="btn btn-sm btn-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#rejectModal<?= $funding['id'] ?>">
                                                <i class="bi bi-x-circle"></i> Reject
                                            </button>
                                        </div>
                                        
                                        <!-- Approve Modal -->
                                        <div class="modal fade" id="approveModal<?= $funding['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title">
                                                            <i class="bi bi-check-circle"></i> Approve Funding
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="funding_id" value="<?= $funding['id'] ?>">
                                                            <p><strong>Contributor:</strong> <?= htmlspecialchars($funding['full_name']) ?></p>
                                                            <?php if ($funding['submission_type'] === 'on_behalf'): ?>
                                                                <p class="mb-2">
                                                                    <span class="badge bg-warning text-dark">
                                                                        <i class="bi bi-person-plus"></i> Submitted On Behalf
                                                                    </span>
                                                                </p>
                                                                <p><strong>Submitted By:</strong> <?= htmlspecialchars($funding['submitter_name']) ?></p>
                                                                <p><strong>Submitter Contact:</strong> <?= htmlspecialchars($funding['submitter_contact']) ?></p>
                                                            <?php endif; ?>
                                                            <p><strong>Purpose:</strong> <?= htmlspecialchars($funding['funding_purpose']) ?></p>
                                                            <p><strong>Amount:</strong> Rs. <?= number_format($funding['amount'], 2) ?></p>
                                                            <p><strong>Transaction Ref:</strong> <?= htmlspecialchars($funding['transaction_reference']) ?></p>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Remarks (Optional)</label>
                                                                <textarea name="remarks" class="form-control" rows="2" 
                                                                          placeholder="Add any notes..."></textarea>
                                                            </div>
                                                            
                                                            <div class="alert alert-info">
                                                                <i class="bi bi-info-circle"></i> Are you sure you want to approve this contribution?
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="approve_funding" class="btn btn-success">
                                                                <i class="bi bi-check-circle"></i> Approve
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Reject Modal -->
                                        <div class="modal fade" id="rejectModal<?= $funding['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title">
                                                            <i class="bi bi-x-circle"></i> Reject Funding
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="funding_id" value="<?= $funding['id'] ?>">
                                                            <p><strong>Contributor:</strong> <?= htmlspecialchars($funding['full_name']) ?></p>
                                                            <?php if ($funding['submission_type'] === 'on_behalf'): ?>
                                                                <p class="mb-2">
                                                                    <span class="badge bg-warning text-dark">
                                                                        <i class="bi bi-person-plus"></i> Submitted On Behalf
                                                                    </span>
                                                                </p>
                                                                <p><strong>Submitted By:</strong> <?= htmlspecialchars($funding['submitter_name']) ?></p>
                                                                <p><strong>Submitter Contact:</strong> <?= htmlspecialchars($funding['submitter_contact']) ?></p>
                                                            <?php endif; ?>
                                                            <p><strong>Purpose:</strong> <?= htmlspecialchars($funding['funding_purpose']) ?></p>
                                                            <p><strong>Amount:</strong> Rs. <?= number_format($funding['amount'], 2) ?></p>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Reason for Rejection *</label>
                                                                <textarea name="remarks" class="form-control" rows="3" 
                                                                          placeholder="Please explain why this contribution is being rejected..."
                                                                          required></textarea>
                                                            </div>
                                                            
                                                            <div class="alert alert-warning">
                                                                <i class="bi bi-exclamation-triangle"></i> Are you sure you want to reject this contribution?
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="reject_funding" class="btn btn-danger">
                                                                <i class="bi bi-x-circle"></i> Reject
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        
                                    <?php else: ?>
                                        <small class="text-muted">
                                            <?php if ($funding['approved_by_username']): ?>
                                                By: <?= htmlspecialchars($funding['approved_by_username']) ?><br>
                                            <?php endif; ?>
                                            <?php if ($funding['approved_at']): ?>
                                                <?= date('M j, Y', strtotime($funding['approved_at'])) ?>
                                            <?php endif; ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Quick Help Section -->
    <div class="card mt-4 border-info">
        <div class="card-header bg-info text-white">
            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Quick Admin Guide</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <h6 class="text-primary"><i class="bi bi-check-circle"></i> Approval Process</h6>
                    <ul class="small">
                        <li>Review transaction reference</li>
                        <li>Verify payment proof if uploaded</li>
                        <li>Check contributor details</li>
                        <li>Click "Approve" and add optional remarks</li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="text-danger"><i class="bi bi-x-circle"></i> Rejection Guidelines</h6>
                    <ul class="small">
                        <li>Always provide clear reason</li>
                        <li>Check for duplicate submissions</li>
                        <li>Verify payment proof authenticity</li>
                        <li>Document inconsistencies in remarks</li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="text-success"><i class="bi bi-download"></i> Export Options</h6>
                    <ul class="small">
                        <li><strong>CSV Export:</strong> Download filtered data</li>
                        <li><strong>Print:</strong> Generate printable report</li>
                        <li>All actions are logged automatically</li>
                        <li>View public page to test user experience</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportToCSV() {
    // Get current filter and data
    const filter = '<?= $filter ?>';
    const searchQuery = '<?= htmlspecialchars($searchQuery, ENT_QUOTES) ?>';
    
    // Prepare CSV data
    let csv = 'ID,Contributor Name,CNIC,Village,Submission Type,Submitter Name,Submitter Contact,Purpose,Amount,Payment Method,Transaction Reference,Status,Submission Date,Approved By,Approved Date,Remarks\n';
    
    <?php foreach ($fundings as $funding): ?>
    csv += '<?= $funding['id'] ?>,' +
           '"<?= addslashes($funding['full_name']) ?>",' +
           '"<?= $funding['cnic'] ?>",' +
           '"<?= addslashes($funding['village_name'] ?? 'N/A') ?>",' +
           '"<?= $funding['submission_type'] === 'on_behalf' ? 'On Behalf' : 'Self' ?>",' +
           '"<?= $funding['submission_type'] === 'on_behalf' ? addslashes($funding['submitter_name']) : 'N/A' ?>",' +
           '"<?= $funding['submission_type'] === 'on_behalf' ? addslashes($funding['submitter_contact']) : 'N/A' ?>",' +
           '"<?= $funding['funding_purpose'] ?>",' +
           '<?= $funding['amount'] ?>,' +
           '"<?= $funding['payment_method'] ?>",' +
           '"<?= addslashes($funding['transaction_reference']) ?>",' +
           '"<?= $funding['status'] ?>",' +
           '"<?= date('Y-m-d H:i:s', strtotime($funding['created_at'])) ?>",' +
           '"<?= addslashes($funding['approved_by_username'] ?? 'N/A') ?>",' +
           '"<?= $funding['approved_at'] ? date('Y-m-d H:i:s', strtotime($funding['approved_at'])) : 'N/A' ?>",' +
           '"<?= addslashes($funding['remarks'] ?? '') ?>"\n';
    <?php endforeach; ?>
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'funding_report_' + new Date().toISOString().split('T')[0] + '.csv');
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Show success message
    alert('CSV export completed successfully!');
}

// Print styles
window.addEventListener('beforeprint', function() {
    // Hide action buttons when printing
    document.querySelectorAll('.action-buttons').forEach(el => el.style.display = 'none');
    document.querySelector('.admin-menu').style.display = 'none';
});

window.addEventListener('afterprint', function() {
    // Show action buttons after printing
    document.querySelectorAll('.action-buttons').forEach(el => el.style.display = 'block');
    document.querySelector('.admin-menu').style.display = 'flex';
});
</script>

<?php include 'footer.php'; ?>

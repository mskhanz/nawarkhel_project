<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/db.php';
require_permission('youth.admin');

// Handle PDF export (must be done before any output)
if (isset($_GET['export_pdf']) && $_GET['export_pdf'] == '1') {
    $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
    $whereClause = '';
    if ($filter === 'payment_pending') {
        $whereClause = "WHERE r.status = 'Payment Pending'";
    } elseif ($filter === 'pending') {
        $whereClause = "WHERE r.status = 'Pending'";
    } elseif ($filter === 'approved') {
        $whereClause = "WHERE r.status = 'Approved'";
    } elseif ($filter === 'rejected') {
        $whereClause = "WHERE r.status = 'Rejected'";
    }

    try {
        $query = "
            SELECT 
                r.*,
                p.full_name,
                p.cnic,
                p.contact_no,
                p.photo_path,
                p.current_address,
                v.name AS village_name,
                MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
                TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age,
                u.username AS approved_by_username
            FROM youth_convention_registrations r
            INNER JOIN persons p ON r.person_id = p.id
            LEFT JOIN villages v ON p.village_id = v.id
            LEFT JOIN relatives rv ON rv.person_id = p.id
            LEFT JOIN users u ON r.approved_by = u.id
            $whereClause
            GROUP BY r.id
            ORDER BY r.created_at DESC
        ";
        $registrations = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $registrations = [];
    }

    require_once __DIR__ . '/lib/fpdf/fpdf.php';
    
    // Create PDF
    $pdf = new FPDF();
    $pdf->AddPage();
    
    // Add logo
    $logoPath = __DIR__ . '/img/nk-logo.png';
    if (file_exists($logoPath)) {
        $pdf->Image($logoPath, 10, 10, 30); // x, y, width
    }
    
    // Set font
    $pdf->SetFont('Arial', 'B', 16);
    
    // Title (moved down to make room for logo)
    $pdf->SetXY(50, 15); // Position after logo
    $title = 'Youth Convention 2025 - ';
    if ($filter === 'payment_pending') $title .= 'Payment Pending Registrations';
    elseif ($filter === 'pending') $title .= 'Pending Registrations';
    elseif ($filter === 'approved') $title .= 'Approved Registrations';
    elseif ($filter === 'rejected') $title .= 'Rejected Registrations';
    else $title .= 'All Registrations';
    
    $pdf->Cell(0, 10, $title, 0, 1, 'C');
    $pdf->Ln(10);
    
    // Generated date
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 8, 'Generated on: ' . date('F j, Y g:i A'), 0, 1, 'R');
    $pdf->Cell(0, 8, 'Total Records: ' . count($registrations), 0, 1, 'R');
    $pdf->Ln(5);
    
    // Table headers
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(15, 8, 'ID', 1, 0, 'C', true);
    $pdf->Cell(50, 8, 'Name', 1, 0, 'C', true);
    $pdf->Cell(30, 8, 'CNIC', 1, 0, 'C', true);
    $pdf->Cell(25, 8, 'Age', 1, 0, 'C', true);
    $pdf->Cell(35, 8, 'Village', 1, 0, 'C', true);
    $pdf->Cell(35, 8, 'Status', 1, 1, 'C', true);
    
    // Table data
    $pdf->SetFont('Arial', '', 9);
    $fill = false;
    foreach ($registrations as $reg) {
        $pdf->SetFillColor(245, 245, 245);
        $pdf->Cell(15, 7, 'YC-' . str_pad($reg['id'], 5, '0', STR_PAD_LEFT), 1, 0, 'C', $fill);
        $pdf->Cell(50, 7, substr($reg['full_name'], 0, 25), 1, 0, 'L', $fill);
        $pdf->Cell(30, 7, $reg['cnic'], 1, 0, 'C', $fill);
        $pdf->Cell(25, 7, $reg['age'] . ' years', 1, 0, 'C', $fill);
        $pdf->Cell(35, 7, substr($reg['village_name'] ?? 'N/A', 0, 20), 1, 0, 'L', $fill);
        
        // Status with color
        $status = $reg['status'];
        if ($status === 'Approved') {
            $pdf->SetTextColor(0, 128, 0); // Green
        } elseif ($status === 'Rejected') {
            $pdf->SetTextColor(255, 0, 0); // Red
        } elseif ($status === 'Pending') {
            $pdf->SetTextColor(255, 165, 0); // Orange
        } elseif ($status === 'Payment Pending') {
            $pdf->SetTextColor(0, 0, 255); // Blue
        } else {
            $pdf->SetTextColor(0, 0, 0); // Black
        }
        $pdf->Cell(35, 7, $status, 1, 1, 'C', $fill);
        $pdf->SetTextColor(0, 0, 0); // Reset to black
        
        $fill = !$fill;
    }
    
    // Output PDF
    $filename = 'youth_convention_' . $filter . '_' . date('Y-m-d_H-i-s') . '.pdf';
    $pdf->Output('D', $filename);
    exit;
}

$page_title = 'Youth Convention - Admin Approval';
include 'header.php';

$success = '';
$error = '';

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $registrationId = (int)$_POST['registration_id'];
    $action = $_POST['action'];
    $remarks = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';
    
    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("
                UPDATE youth_convention_registrations 
                SET status = 'Approved', 
                    approved_by = ?, 
                    approved_at = NOW(),
                    remarks = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user']['id'], $remarks, $registrationId]);
            
            // Log approval activity
            $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $activityDesc = "Approved Youth Convention registration ID: " . $registrationId;
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (?, ?, 'update', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $_SESSION['user']['id'],
                $_SESSION['user']['username'],
                $activityDesc,
                'youth_convention_admin.php',
                $userIp,
                $userAgent,
                session_id()
            ]);
            
            $success = 'Registration approved successfully!';
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("
                UPDATE youth_convention_registrations 
                SET status = 'Rejected', 
                    approved_by = ?, 
                    approved_at = NOW(),
                    remarks = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user']['id'], $remarks, $registrationId]);
            
            // Log rejection activity
            $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $activityDesc = "Rejected Youth Convention registration ID: " . $registrationId . " - Remarks: " . $remarks;
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (?, ?, 'update', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $_SESSION['user']['id'],
                $_SESSION['user']['username'],
                $activityDesc,
                'youth_convention_admin.php',
                $userIp,
                $userAgent,
                session_id()
            ]);
            
            $success = 'Registration rejected.';
        } elseif ($action === 'request_payment') {
            // Change status back to 'Payment Pending' to allow re-upload
            $stmt = $pdo->prepare("
                UPDATE youth_convention_registrations 
                SET status = 'Payment Pending',
                    remarks = ?
                WHERE id = ?
            ");
            $stmt->execute([$remarks, $registrationId]);
            
            // Log activity
            $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $activityDesc = "Requested payment re-upload for Youth Convention registration ID: " . $registrationId . " - Remarks: " . $remarks;
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (?, ?, 'update', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $_SESSION['user']['id'],
                $_SESSION['user']['username'],
                $activityDesc,
                'youth_convention_admin.php',
                $userIp,
                $userAgent,
                session_id()
            ]);
            
            $success = 'Payment re-upload requested. User can now upload new payment proof.';
        } elseif ($action === 'mark_pending') {
            // Change status from 'Payment Pending' to 'Pending'
            $stmt = $pdo->prepare("
                UPDATE youth_convention_registrations 
                SET status = 'Pending',
                    remarks = ?
                WHERE id = ?
            ");
            $stmt->execute([$remarks, $registrationId]);
            
            // Log activity
            $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $activityDesc = "Changed status to Pending for Youth Convention registration ID: " . $registrationId . " - Remarks: " . $remarks;
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (?, ?, 'update', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $_SESSION['user']['id'],
                $_SESSION['user']['username'],
                $activityDesc,
                'youth_convention_admin.php',
                $userIp,
                $userAgent,
                session_id()
            ]);
            
            $success = 'Status changed to Pending successfully.';
        }
    } catch (Exception $e) {
        $error = 'Error processing request: ' . $e->getMessage();
        error_log("Youth Convention Admin Error: " . $e->getMessage());
    }
}

// Fetch all registrations
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$whereClause = '';
if ($filter === 'payment_pending') {
    $whereClause = "WHERE r.status = 'Payment Pending'";
} elseif ($filter === 'pending') {
    $whereClause = "WHERE r.status = 'Pending'";
} elseif ($filter === 'approved') {
    $whereClause = "WHERE r.status = 'Approved'";
} elseif ($filter === 'rejected') {
    $whereClause = "WHERE r.status = 'Rejected'";
}

try {
    $query = "
        SELECT 
            r.*,
            p.full_name,
            p.cnic,
            p.contact_no,
            p.photo_path,
            p.current_address,
            v.name AS village_name,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
            TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age,
            u.username AS approved_by_username
        FROM youth_convention_registrations r
        INNER JOIN persons p ON r.person_id = p.id
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN relatives rv ON rv.person_id = p.id
        LEFT JOIN users u ON r.approved_by = u.id
        $whereClause
        GROUP BY r.id
        ORDER BY r.created_at DESC
    ";
    $registrations = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    // Get counts
    $counts = [
        'all' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations")->fetchColumn(),
        'payment_pending' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Payment Pending'")->fetchColumn(),
        'pending' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Pending'")->fetchColumn(),
        'approved' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Approved'")->fetchColumn(),
        'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Rejected'")->fetchColumn(),
    ];
} catch (Exception $e) {
    $registrations = [];
    $counts = ['all' => 0, 'payment_pending' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
    $error = 'Database error: ' . $e->getMessage();
}

// Fetch all registrations
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$whereClause = '';
if ($filter === 'payment_pending') {
    $whereClause = "WHERE r.status = 'Payment Pending'";
} elseif ($filter === 'pending') {
    $whereClause = "WHERE r.status = 'Pending'";
} elseif ($filter === 'approved') {
    $whereClause = "WHERE r.status = 'Approved'";
} elseif ($filter === 'rejected') {
    $whereClause = "WHERE r.status = 'Rejected'";
}

try {
    $query = "
        SELECT 
            r.*,
            p.full_name,
            p.cnic,
            p.contact_no,
            p.photo_path,
            p.current_address,
            v.name AS village_name,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
            TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age,
            u.username AS approved_by_username
        FROM youth_convention_registrations r
        INNER JOIN persons p ON r.person_id = p.id
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN relatives rv ON rv.person_id = p.id
        LEFT JOIN users u ON r.approved_by = u.id
        $whereClause
        GROUP BY r.id
        ORDER BY r.created_at DESC
    ";
    $registrations = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    // Get counts
    $counts = [
        'all' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations")->fetchColumn(),
        'payment_pending' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Payment Pending'")->fetchColumn(),
        'pending' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Pending'")->fetchColumn(),
        'approved' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Approved'")->fetchColumn(),
        'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM youth_convention_registrations WHERE status = 'Rejected'")->fetchColumn(),
    ];
} catch (Exception $e) {
    $registrations = [];
    $counts = ['all' => 0, 'payment_pending' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
    $error = 'Database error: ' . $e->getMessage();
}
?>

<style>
    .stats-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transition: transform 0.2s;
        cursor: pointer;
        text-decoration: none;
        display: block;
        color: inherit;
    }
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }
    .stats-card h3 {
        font-size: 2.5rem;
        font-weight: bold;
        margin: 10px 0;
    }
    .stats-card.active {
        border: 3px solid #5b73e8;
    }
    .registration-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .status-badge {
        padding: 8px 15px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.9rem;
    }
    .status-payment-pending { background: #dbeafe; color: #1e40af; }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-approved { background: #d1fae5; color: #065f46; }
    .status-rejected { background: #fee2e2; color: #991b1b; }
    .person-photo-sm {
        width: 80px;
        height: 100px;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid #ddd;
    }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">
            <i class="bi bi-people-fill"></i> Youth Convention Registration Management
        </h2>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <a href="?filter=all" class="stats-card <?= $filter === 'all' ? 'active' : '' ?>">
                <i class="bi bi-clipboard-data fs-3 text-primary"></i>
                <h3 class="text-primary"><?= number_format($counts['all']) ?></h3>
                <p class="mb-0">Total Registrations</p>
            </a>
        </div>
        <div class="col-md-3">
            <a href="?filter=payment_pending" class="stats-card <?= $filter === 'payment_pending' ? 'active' : '' ?>">
                <i class="bi bi-credit-card fs-3 text-info"></i>
                <h3 class="text-info"><?= number_format($counts['payment_pending']) ?></h3>
                <p class="mb-0">Payment Pending</p>
            </a>
        </div>
        <div class="col-md-3">
            <a href="?filter=pending" class="stats-card <?= $filter === 'pending' ? 'active' : '' ?>">
                <i class="bi bi-clock-fill fs-3 text-warning"></i>
                <h3 class="text-warning"><?= number_format($counts['pending']) ?></h3>
                <p class="mb-0">Pending</p>
            </a>
        </div>
        <div class="col-md-3">
            <a href="?filter=approved" class="stats-card <?= $filter === 'approved' ? 'active' : '' ?>">
                <i class="bi bi-check-circle-fill fs-3 text-success"></i>
                <h3 class="text-success"><?= number_format($counts['approved']) ?></h3>
                <p class="mb-0">Approved</p>
            </a>
        </div>
    </div>
    
    <!-- Second Row for Rejected -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <a href="?filter=rejected" class="stats-card <?= $filter === 'rejected' ? 'active' : '' ?>">
                <i class="bi bi-x-circle-fill fs-3 text-danger"></i>
                <h3 class="text-danger"><?= number_format($counts['rejected']) ?></h3>
                <p class="mb-0">Rejected</p>
            </a>
        </div>
    </div>
    
    <!-- Registrations List -->
    <div class="card">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-list-ul"></i> 
                <?php
                    if ($filter === 'payment_pending') echo 'Payment Pending Registrations';
                    elseif ($filter === 'pending') echo 'Pending Registrations';
                    elseif ($filter === 'approved') echo 'Approved Registrations';
                    elseif ($filter === 'rejected') echo 'Rejected Registrations';
                    else echo 'All Registrations';
                ?>
            </h5>
            <?php if (!empty($registrations)): ?>
                <a href="youth_convention_admin.php?export_pdf=1&filter=<?= $filter ?>" 
                   class="btn btn-light btn-sm" 
                   target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
                <a href="youth_convention_attendance_pdf.php?filter=<?= $filter ?>" 
                   class="btn btn-success btn-sm ms-1" 
                   target="_blank">
                    <i class="bi bi-clipboard-check"></i> Attendance Sheet
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($registrations)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="lead text-muted">No registrations found.</p>
                </div>
            <?php else: ?>
                <?php foreach ($registrations as $reg): ?>
                    <div class="registration-card">
                        <div class="row">
                            <div class="col-md-2 text-center">
                                <?php if ($reg['photo_path']): ?>
                                    <img src="<?= htmlspecialchars($reg['photo_path']) ?>" 
                                         alt="Photo" class="person-photo-sm">
                                <?php else: ?>
                                    <div class="person-photo-sm d-flex align-items-center justify-content-center" 
                                         style="background: #e5e7eb;">
                                        <i class="bi bi-person fs-3"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <h5><?= htmlspecialchars($reg['full_name']) ?></h5>
                                <p class="mb-1">
                                    <strong>Father:</strong> <?= htmlspecialchars($reg['father_name'] ?? 'N/A') ?><br>
                                    <strong>CNIC:</strong> <?= htmlspecialchars($reg['cnic']) ?><br>
                                    <strong>Age:</strong> <?= htmlspecialchars($reg['age']) ?> years<br>
                                    <strong>Contact:</strong> <?= htmlspecialchars($reg['contact_no'] ?? 'N/A') ?><br>
                                    <strong>Village:</strong> <?= htmlspecialchars($reg['village_name'] ?? 'N/A') ?><br>
                                    <?php if ($reg['status'] === 'Payment Pending'): ?>
                                        <strong>Agreed On:</strong> <?= date('F j, Y g:i A', strtotime($reg['created_at'])) ?>
                                    <?php elseif ($reg['status'] === 'Pending'): ?>
                                        <strong>Submitted On:</strong> <?= date('F j, Y g:i A', strtotime($reg['created_at'])) ?>
                                    <?php elseif ($reg['status'] === 'Approved' || $reg['status'] === 'Rejected'): ?>
                                        <strong>Submitted On:</strong> <?= date('F j, Y g:i A', strtotime($reg['created_at'])) ?><br>
                                        <strong><?= $reg['status'] === 'Approved' ? 'Approved On:' : 'Rejected On:' ?></strong> <?= date('F j, Y g:i A', strtotime($reg['approved_at'])) ?>
                                    <?php endif; ?>
                                </p>
                                <?php if ($reg['approved_by_username']): ?>
                                    <p class="mb-0 text-muted">
                                        <small>
                                            Processed by: <?= htmlspecialchars($reg['approved_by_username']) ?>
                                        </small>
                                    </p>
                                <?php endif; ?>
                                <?php if ($reg['remarks']): ?>
                                    <p class="mb-0 mt-2">
                                        <strong>Remarks:</strong> <?= htmlspecialchars($reg['remarks']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $reg['status'])) ?>">
                                    <?= htmlspecialchars($reg['status']) ?>
                                </span>
                                
                                <?php if ($reg['payment_proof']): ?>
                                    <div class="mt-3">
                                        <a href="<?= htmlspecialchars($reg['payment_proof']) ?>" 
                                           target="_blank" 
                                           class="btn btn-sm btn-info">
                                            <i class="bi bi-image"></i> View Payment Proof
                                        </a>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($reg['status'] === 'Payment Pending'): ?>
                                    <div class="mt-3">
                                        <button class="btn btn-primary btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#markPendingModal<?= $reg['id'] ?>">
                                            <i class="bi bi-check-circle"></i> Mark as Pending
                                        </button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($reg['status'] === 'Pending'): ?>
                                    <div class="mt-3">
                                        <button class="btn btn-success btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#approveModal<?= $reg['id'] ?>">
                                            <i class="bi bi-check-circle"></i> Approve
                                        </button>
                                        <button class="btn btn-danger btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#rejectModal<?= $reg['id'] ?>">
                                            <i class="bi bi-x-circle"></i> Reject
                                        </button>
                                        <button class="btn btn-warning btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#requestPaymentModal<?= $reg['id'] ?>">
                                            <i class="bi bi-arrow-clockwise"></i> Request Re-upload
                                        </button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($reg['status'] === 'Approved'): ?>
                                    <div class="mt-3">
                                        <a href="youth_convention_invitation.php?id=<?= $reg['id'] ?>" 
                                           target="_blank"
                                           class="btn btn-primary btn-sm">
                                            <i class="bi bi-file-pdf"></i> View Invitation
                                        </a>
                                        <a href="youth_convention_appreciation.php?id=<?= $reg['id'] ?>" 
                                           target="_blank"
                                           class="btn btn-success btn-sm ms-1">
                                            <i class="bi bi-award"></i> Appreciation Letter
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Approve Modal -->
                    <div class="modal fade" id="approveModal<?= $reg['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title">Approve Registration</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to approve the registration for:</p>
                                        <p class="fw-bold"><?= htmlspecialchars($reg['full_name']) ?></p>
                                        <div class="mb-3">
                                            <label class="form-label">Remarks (Optional)</label>
                                            <textarea name="remarks" class="form-control" rows="3"></textarea>
                                        </div>
                                        <input type="hidden" name="registration_id" value="<?= $reg['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-check-circle"></i> Approve
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal<?= $reg['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title">Reject Registration</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to reject the registration for:</p>
                                        <p class="fw-bold"><?= htmlspecialchars($reg['full_name']) ?></p>
                                        <div class="mb-3">
                                            <label class="form-label">Reason for Rejection *</label>
                                            <textarea name="remarks" class="form-control" rows="3" required></textarea>
                                        </div>
                                        <input type="hidden" name="registration_id" value="<?= $reg['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger">
                                            <i class="bi bi-x-circle"></i> Reject
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Request Payment Re-upload Modal -->
                    <div class="modal fade" id="requestPaymentModal<?= $reg['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header bg-warning text-dark">
                                        <h5 class="modal-title">Request Payment Re-upload</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Request payment re-upload for:</p>
                                        <p class="fw-bold"><?= htmlspecialchars($reg['full_name']) ?></p>
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle"></i> This will change the status back to "Payment Pending" and allow the user to upload a new payment proof.
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Reason for Re-upload Request *</label>
                                            <textarea name="remarks" class="form-control" rows="3" required placeholder="e.g., Payment proof is unclear, wrong amount shown, etc."></textarea>
                                        </div>
                                        <input type="hidden" name="registration_id" value="<?= $reg['id'] ?>">
                                        <input type="hidden" name="action" value="request_payment">
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-warning">
                                            <i class="bi bi-arrow-clockwise"></i> Request Re-upload
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mark as Pending Modal -->
                    <div class="modal fade" id="markPendingModal<?= $reg['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title">Mark as Pending</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Change status to "Pending" for:</p>
                                        <p class="fw-bold"><?= htmlspecialchars($reg['full_name']) ?></p>
                                        <div class="alert alert-info">
                                            <i class="bi bi-info-circle"></i> This will change the status from "Payment Pending" to "Pending" (as if payment proof was uploaded).
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Remarks (Optional)</label>
                                            <textarea name="remarks" class="form-control" rows="3" placeholder="e.g., Payment verified by phone, Cash payment received, etc."></textarea>
                                        </div>
                                        <input type="hidden" name="registration_id" value="<?= $reg['id'] ?>">
                                        <input type="hidden" name="action" value="mark_pending">
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-check-circle"></i> Mark as Pending
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

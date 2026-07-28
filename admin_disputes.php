<?php
/**
 * Dispute / Jirga Management System - Admin Dashboard
 * Lists all disputes with filtering and management actions
 */

require __DIR__ . '/db.php';

// Require admin or editor role
require_role(['admin', 'editor']);

$page_title = "Dispute Management";

// Handle quick actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $disputeId = (int)$_POST['dispute_id'];
        $action = $_POST['action'];
        $userId = $_SESSION['user']['id'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $pdo->beginTransaction();

        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE disputes SET status = 'Approved for Jirga', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$disputeId]);

            // Log action
            $stmt = $pdo->prepare("
                INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
                VALUES (?, ?, 'approve_dispute', 'Dispute approved for Jirga by admin', ?)
            ");
            $stmt->execute([$disputeId, $userId, $ipAddress]);

            $_SESSION['flash_message'] = "Dispute approved for Jirga successfully!";
            $_SESSION['flash_type'] = "success";

        } elseif ($action === 'reject') {
            $remarks = trim($_POST['remarks'] ?? 'Rejected by admin');
            
            $stmt = $pdo->prepare("
                UPDATE disputes 
                SET status = 'Rejected', admin_remarks = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$remarks, $disputeId]);

            // Log action
            $stmt = $pdo->prepare("
                INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
                VALUES (?, ?, 'reject_dispute', ?, ?)
            ");
            $stmt->execute([$disputeId, $userId, $remarks, $ipAddress]);

            $_SESSION['flash_message'] = "Dispute rejected!";
            $_SESSION['flash_type'] = "warning";
        }

        $pdo->commit();
        header("Location: admin_disputes.php");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_message'] = "Error: " . $e->getMessage();
        $_SESSION['flash_type'] = "danger";
    }
}

// Get filters
$filterStatus = $_GET['status'] ?? '';
$filterSearch = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$where = [];
$params = [];

if (!empty($filterStatus)) {
    $where[] = "d.status = ?";
    $params[] = $filterStatus;
}

if (!empty($filterSearch)) {
    $where[] = "(d.tracking_no LIKE ? OR p.full_name LIKE ? OR p.cnic LIKE ?)";
    $searchTerm = "%$filterSearch%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$countQuery = "
    SELECT COUNT(*) 
    FROM disputes d
    INNER JOIN persons p ON d.person_id = p.id
    $whereClause
";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Get disputes
$query = "
    SELECT 
        d.id,
        d.tracking_no,
        d.status,
        d.dispute_description,
        d.submitted_at,
        d.updated_at,
        d.admin_remarks,
        p.full_name AS complainant_name,
        p.father_name AS complainant_father,
        p.cnic AS complainant_cnic,
        p.contact_no AS complainant_contact,
        p.photo_path AS complainant_photo,
        (SELECT COUNT(*) FROM dispute_jirga_members WHERE dispute_id = d.id) AS jirga_count,
        (SELECT COUNT(*) FROM jirga_hearings WHERE dispute_id = d.id) AS hearing_count
    FROM disputes d
    INNER JOIN persons p ON d.person_id = p.id
    $whereClause
    ORDER BY d.submitted_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$disputes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get status counts for badges
$statusCounts = [];
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM disputes 
    GROUP BY status
");
while ($row = $stmt->fetch()) {
    $statusCounts[$row['status']] = $row['count'];
}

require __DIR__ . '/header.php';
?>

<div class="container-fluid mt-4">
    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?? 'info' ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-clipboard-check"></i> Dispute Management</h2>
        </div>
        <div class="col-auto">
            <a href="dispute_submit.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> New Dispute
            </a>
            <a href="jirga_panel_manage.php" class="btn btn-outline-secondary">
                <i class="bi bi-people"></i> Manage Jirga Panel
            </a>
        </div>
    </div>

    <!-- Status Cards -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card text-center bg-light">
                <div class="card-body">
                    <h6 class="text-muted">Submitted</h6>
                    <h3 class="text-primary"><?= $statusCounts['Submitted'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-light">
                <div class="card-body">
                    <h6 class="text-muted">Approved</h6>
                    <h3 class="text-success"><?= $statusCounts['Approved'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-light">
                <div class="card-body">
                    <h6 class="text-muted">Under Hearing</h6>
                    <h3 class="text-info"><?= $statusCounts['Under Hearing'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-light">
                <div class="card-body">
                    <h6 class="text-muted">Resolved</h6>
                    <h3 class="text-success"><?= $statusCounts['Resolved'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-light">
                <div class="card-body">
                    <h6 class="text-muted">Rejected</h6>
                    <h3 class="text-danger"><?= $statusCounts['Rejected'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center bg-light">
                <div class="card-body">
                    <h6 class="text-muted">Total</h6>
                    <h3><?= array_sum($statusCounts) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="Submitted" <?= $filterStatus === 'Submitted' ? 'selected' : '' ?>>Submitted</option>
                        <option value="Under Review" <?= $filterStatus === 'Under Review' ? 'selected' : '' ?>>Under Review</option>
                        <option value="Approved" <?= $filterStatus === 'Approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="Rejected" <?= $filterStatus === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="Forwarded to Jirga" <?= $filterStatus === 'Forwarded to Jirga' ? 'selected' : '' ?>>Forwarded to Jirga</option>
                        <option value="Jirga Scheduled" <?= $filterStatus === 'Jirga Scheduled' ? 'selected' : '' ?>>Jirga Scheduled</option>
                        <option value="Under Hearing" <?= $filterStatus === 'Under Hearing' ? 'selected' : '' ?>>Under Hearing</option>
                        <option value="Resolved" <?= $filterStatus === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Tracking No, Name, or CNIC" 
                           value="<?= htmlspecialchars($filterSearch) ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Filter
                    </button>
                    <a href="admin_disputes.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Disputes Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tracking No</th>
                            <th>Complainant</th>
                            <th>CNIC</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($disputes)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p>No disputes found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($disputes as $dispute): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($dispute['tracking_no']) ?></strong>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-2">
                                                <?php if (!empty($dispute['complainant_photo'])): ?>
                                                    <img src="<?= htmlspecialchars($dispute['complainant_photo']) ?>" 
                                                         alt="Photo" 
                                                         class="rounded-circle" 
                                                         style="width: 40px; height: 40px; object-fit: cover;"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <div class="rounded-circle bg-secondary text-white align-items-center justify-content-center" 
                                                         style="width: 40px; height: 40px; display: none;">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                         style="width: 40px; height: 40px;">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <?= htmlspecialchars($dispute['complainant_name']) ?>
                                                <br>
                                                <small class="text-muted">
                                                    S/O <?= htmlspecialchars($dispute['complainant_father'] ?? 'N/A') ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($dispute['complainant_cnic']) ?></td>
                                    <td>
                                        <small><?= htmlspecialchars(substr($dispute['dispute_description'], 0, 100)) ?>...</small>
                                    </td>
                                    <td>
                                        <?php
                                        $badgeClass = 'secondary';
                                        switch ($dispute['status']) {
                                            case 'Submitted': $badgeClass = 'primary'; break;
                                            case 'Approved for Jirga': $badgeClass = 'success'; break;
                                            case 'Rejected': $badgeClass = 'danger'; break;
                                            case 'Under Hearing': $badgeClass = 'info'; break;
                                            case 'Resolved': $badgeClass = 'success'; break;
                                        }
                                        ?>
                                        <span class="badge bg-<?= $badgeClass ?>">
                                            <?= htmlspecialchars($dispute['status']) ?>
                                        </span>
                                        <?php if ($dispute['jirga_count'] > 0): ?>
                                            <br><small class="text-muted">
                                                <i class="bi bi-people"></i> <?= $dispute['jirga_count'] ?> members
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?= date('M d, Y', strtotime($dispute['submitted_at'])) ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="dispute_details.php?id=<?= $dispute['id'] ?>" 
                                               class="btn btn-outline-primary" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            
                                            <?php if ($dispute['status'] === 'Submitted'): ?>
                                                <form method="POST" style="display:inline;" 
                                                      onsubmit="return confirm('Approve this dispute?');">
                                                    <input type="hidden" name="dispute_id" value="<?= $dispute['id'] ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="btn btn-outline-success" title="Approve">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-outline-danger" 
                                                        onclick="rejectDispute(<?= $dispute['id'] ?>)" title="Reject">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($dispute['status'] === 'Approved for Jirga'): ?>
                                                <a href="assign_jirga.php?dispute_id=<?= $dispute['id'] ?>" 
                                                   class="btn btn-outline-info" title="Assign Jirga">
                                                    <i class="bi bi-people"></i>
                                                </a>
                                            <?php endif; ?>

                                            <?php if ($dispute['status'] === 'Forwarded to Jirga'): ?>
                                                <a href="jirga_schedule.php?dispute_id=<?= $dispute['id'] ?>" 
                                                   class="btn btn-outline-warning" title="Schedule Hearing">
                                                    <i class="bi bi-calendar-event"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav>
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($filterSearch) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Dispute</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="dispute_id" id="rejectDisputeId">
                    <input type="hidden" name="action" value="reject">
                    <div class="mb-3">
                        <label class="form-label">Reason for Rejection</label>
                        <textarea name="remarks" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Dispute</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function rejectDispute(disputeId) {
    document.getElementById('rejectDisputeId').value = disputeId;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}
</script>

<?php require __DIR__ . '/footer.php'; ?>

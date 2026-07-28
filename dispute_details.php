<?php
/**
 * Dispute Details View
 * Shows full information about a specific dispute
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor', 'viewer']);

$page_title = "Dispute Details";

$disputeId = (int)($_GET['id'] ?? 0);

if ($disputeId === 0) {
    header("Location: admin_disputes.php");
    exit;
}

// Get dispute details
$stmt = $pdo->prepare("
    SELECT 
        d.*,
        p.full_name AS complainant_name,
        p.father_name AS complainant_father,
        p.grandfather_name AS complainant_grandfather,
        p.cnic AS complainant_cnic,
        p.contact_no AS complainant_contact,
        p.email AS complainant_email,
        p.current_address AS complainant_address,
        p.photo_path AS complainant_photo,
        v.name AS complainant_village
    FROM disputes d
    INNER JOIN persons p ON d.person_id = p.id
    LEFT JOIN villages v ON p.village_id = v.id
    WHERE d.id = ?
");
$stmt->execute([$disputeId]);
$dispute = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dispute) {
    die("Dispute not found");
}

// Get assigned jirga members
$stmt = $pdo->prepare("
    SELECT 
        djm.*,
        p.full_name,
        jp.designation,
        p.contact_no,
         p.photo_path,
        djm.is_chairperson
    FROM dispute_jirga_members djm
    INNER JOIN jirga_panel jp ON djm.jirga_member_id = jp.id
    INNER JOIN persons p ON jp.person_id = p.id
    WHERE djm.dispute_id = ?
    ORDER BY djm.is_chairperson DESC, p.full_name ASC
");
$stmt->execute([$disputeId]);
$jirga_members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get hearings (active and inactive for history)
$stmt = $pdo->prepare("
    SELECT * FROM jirga_hearings
    WHERE dispute_id = ?
    ORDER BY is_active DESC, hearing_date DESC, hearing_time DESC
");
$stmt->execute([$disputeId]);
$hearings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get decisions
$stmt = $pdo->prepare("
    SELECT * FROM dispute_decisions
    WHERE dispute_id = ?
    ORDER BY decision_date DESC
");
$stmt->execute([$disputeId]);
$decisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get audit logs
$stmt = $pdo->prepare("
    SELECT 
        dal.*,
        u.username,
        u.full_name AS user_full_name
    FROM dispute_audit_logs dal
    LEFT JOIN users u ON dal.user_id = u.id
    WHERE dal.dispute_id = ?
    ORDER BY dal.created_at DESC
");
$stmt->execute([$disputeId]);
$audit_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-3">
        <div class="col">
            <a href="admin_disputes.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
        <div class="col-auto">
            <!-- Quick Action Buttons based on status -->
            <?php if ($dispute['status'] === 'Submitted' && has_permission('disputes.approve')): ?>
                <a href="admin_disputes.php?action=approve&id=<?= $disputeId ?>" 
                   class="btn btn-success" 
                   onclick="return confirm('Approve this dispute?')">
                    <i class="bi bi-check-circle"></i> Approve
                </a>
                <a href="admin_disputes.php?action=reject&id=<?= $disputeId ?>" 
                   class="btn btn-danger" 
                   onclick="return confirm('Reject this dispute?')">
                    <i class="bi bi-x-circle"></i> Reject
                </a>
            <?php endif; ?>
            
            <?php if (in_array($dispute['status'], ['Approved for Jirga', 'Under Review']) && has_permission('disputes.assign_jirga')): ?>
                <a href="assign_jirga.php?dispute_id=<?= $disputeId ?>" class="btn btn-primary">
                    <i class="bi bi-people"></i> Assign Jirga Panel
                </a>
            <?php endif; ?>
            
            <?php if ($dispute['status'] === 'Forwarded to Jirga' && has_permission('disputes.schedule')): ?>
                <a href="jirga_schedule.php?dispute_id=<?= $disputeId ?>" class="btn btn-info">
                    <i class="bi bi-calendar-event"></i> Schedule Hearing
                </a>
            <?php endif; ?>
            
            <?php if ($dispute['status'] === 'Under Hearing' && has_permission('disputes.record_decision')): ?>
                <a href="decision_entry.php?dispute_id=<?= $disputeId ?>" class="btn btn-warning">
                    <i class="bi bi-file-earmark-text"></i> Record Decision
                </a>
            <?php endif; ?>
            
            <a href="citizen_tracking.php?tracking=<?= urlencode($dispute['tracking_no']) ?>" 
               class="btn btn-outline-primary" target="_blank">
                <i class="bi bi-search"></i> Public View
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Main Details -->
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-file-earmark-text"></i> Dispute Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Tracking Number:</strong>
                            <p class="text-primary fs-5"><?= htmlspecialchars($dispute['tracking_no']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Status:</strong>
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
                            <p><span class="badge bg-<?= $badgeClass ?> fs-6"><?= htmlspecialchars($dispute['status']) ?></span></p>
                        </div>
                    </div>

                    <div class="mb-3">
                        <strong>Dispute Description:</strong>
                        <p class="border p-3 bg-light"><?= nl2br(htmlspecialchars($dispute['dispute_description'])) ?></p>
                    </div>

                    <?php if ($dispute['evidence_file_path']): ?>
                        <div class="mb-3">
                            <strong>Evidence File:</strong>
                            <p>
                                <a href="<?= htmlspecialchars($dispute['evidence_file_path']) ?>" 
                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                    <i class="bi bi-download"></i> Download Evidence
                                </a>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($dispute['admin_remarks']): ?>
                        <div class="mb-3">
                            <strong>Admin Remarks:</strong>
                            <p class="border p-3 bg-warning bg-opacity-10"><?= nl2br(htmlspecialchars($dispute['admin_remarks'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-4">
                            <strong>Submitted:</strong>
                            <p><?= date('M d, Y h:i A', strtotime($dispute['submitted_at'])) ?></p>
                        </div>
                        <div class="col-md-4">
                            <strong>Last Updated:</strong>
                            <p><?= date('M d, Y h:i A', strtotime($dispute['updated_at'])) ?></p>
                        </div>
                        <?php if ($dispute['resolved_at']): ?>
                            <div class="col-md-4">
                                <strong>Resolved:</strong>
                                <p><?= date('M d, Y h:i A', strtotime($dispute['resolved_at'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Complainant Details -->
            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-person"></i> Complainant Details</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <?php if (!empty($dispute['complainant_photo'])): ?>
                                <img src="<?= htmlspecialchars($dispute['complainant_photo']) ?>" 
                                     alt="Photo" 
                                     class="img-fluid rounded" 
                                     style="max-width: 150px;"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="bg-secondary text-white align-items-center justify-content-center rounded" 
                                     style="width: 150px; height: 150px; display: none;">
                                    <i class="bi bi-person-fill" style="font-size: 4rem;"></i>
                                </div>
                            <?php else: ?>
                                <div class="bg-secondary text-white d-flex align-items-center justify-content-center rounded" 
                                     style="width: 150px; height: 150px;">
                                    <i class="bi bi-person-fill" style="font-size: 4rem;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <p><strong>Name:</strong> <?= htmlspecialchars($dispute['complainant_name']) ?></p>
                            <p><strong>Father:</strong> <?= htmlspecialchars($dispute['complainant_father'] ?? 'N/A') ?></p>
                            <p><strong>Grandfather:</strong> <?= htmlspecialchars($dispute['complainant_grandfather'] ?? 'N/A') ?></p>
                            <p><strong>CNIC:</strong> <?= htmlspecialchars($dispute['complainant_cnic']) ?></p>
                        </div>
                        <div class="col-md-5">
                            <p><strong>Village:</strong> <?= htmlspecialchars($dispute['complainant_village'] ?? 'N/A') ?></p>
                            <p><strong>Contact:</strong> <?= htmlspecialchars($dispute['complainant_contact'] ?? 'N/A') ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($dispute['complainant_email'] ?? 'N/A') ?></p>
                            <?php if ($dispute['complainant_address']): ?>
                                <p><strong>Address:</strong> <?= htmlspecialchars($dispute['complainant_address']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jirga Panel Members -->
            <?php if (!empty($jirga_members)): ?>
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="bi bi-people"></i> Assigned Jirga Panel</h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-group">
                            <?php foreach ($jirga_members as $member): ?>
                                <li class="list-group-item">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <?php if (!empty($member['photo_path'])): ?>
                                                <img src="<?= htmlspecialchars($member['photo_path']) ?>" 
                                                     alt="Photo" 
                                                     class="rounded-circle" 
                                                     style="width: 50px; height: 50px; object-fit: cover;"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="rounded-circle bg-secondary text-white align-items-center justify-content-center" 
                                                     style="width: 50px; height: 50px; display: none;">
                                                    <i class="bi bi-person-fill"></i>
                                                </div>
                                            <?php else: ?>
                                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                     style="width: 50px; height: 50px;">
                                                    <i class="bi bi-person-fill"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <strong><?= htmlspecialchars($member['full_name']) ?></strong>
                                            <?php if ($member['is_chairperson']): ?>
                                                <span class="badge bg-warning">Chairperson</span>
                                            <?php endif; ?>
                                            <br>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($member['designation']) ?>
                                                <?php if ($member['contact_no']): ?>
                                                    | <?= htmlspecialchars($member['contact_no']) ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Hearings -->
            <?php if (!empty($hearings)): ?>
                <div class="card mb-3">
                    <div class="card-header bg-warning">
                        <h6 class="mb-0"><i class="bi bi-calendar-event"></i> Hearings</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($hearings as $hearing): ?>
                            <div class="border-bottom pb-3 mb-3 <?= empty($hearing['is_active']) ? 'bg-light opacity-75' : '' ?>">
                                <div class="row">
                                    <div class="col-md-8">
                                        <?php if (empty($hearing['is_active'])): ?>
                                            <span class="badge bg-secondary mb-2">Rescheduled</span>
                                        <?php endif; ?>
                                        <p><strong>Date:</strong> <?= date('M d, Y', strtotime($hearing['hearing_date'])) ?>
                                           <?php if ($hearing['hearing_time']): ?>
                                               at <?= date('h:i A', strtotime($hearing['hearing_time'])) ?>
                                           <?php endif; ?>
                                        </p>
                                        <?php if ($hearing['venue']): ?>
                                            <p><strong>Venue:</strong> <?= htmlspecialchars($hearing['venue']) ?></p>
                                        <?php endif; ?>
                                        <?php if ($hearing['agenda']): ?>
                                            <p><strong>Agenda:</strong> <?= htmlspecialchars($hearing['agenda']) ?></p>
                                        <?php endif; ?>
                                        <?php if ($hearing['remarks']): ?>
                                            <p><small class="text-muted"><strong>Remarks:</strong> <?= nl2br(htmlspecialchars($hearing['remarks'])) ?></small></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <span class="badge bg-<?= $hearing['status'] === 'Completed' ? 'success' : 'info' ?>">
                                            <?= htmlspecialchars($hearing['status']) ?>
                                        </span>
                                        <?php if (!empty($hearing['is_active'])): ?>
                                            <br>
                                            <a href="hearing_details.php?id=<?= $hearing['id'] ?>" class="btn btn-sm btn-outline-primary mt-2">
                                                View Details
                                            </a>
                                        <?php else: ?>
                                            <br>
                                            <small class="text-muted mt-2 d-block">(Old Schedule)</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Decisions -->
            <?php if (!empty($decisions)): ?>
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="bi bi-gavel"></i> Decisions</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($decisions as $decision): ?>
                            <div class="border-bottom pb-3 mb-3">
                                <p><strong>Decision Date:</strong> <?= date('M d, Y', strtotime($decision['decision_date'])) ?></p>
                                <p><strong>Decision:</strong></p>
                                <p class="border p-3 bg-light"><?= nl2br(htmlspecialchars($decision['decision_text'])) ?></p>
                                <p>
                                    <span class="badge bg-<?= $decision['status'] === 'Approved' ? 'success' : 'warning' ?>">
                                        <?= htmlspecialchars($decision['status']) ?>
                                    </span>
                                </p>
                                <?php if (!empty($decision['decision_file_path'])): ?>
                                    <a href="<?= htmlspecialchars($decision['decision_file_path']) ?>" 
                                       class="btn btn-sm btn-outline-primary" target="_blank">
                                        <i class="bi bi-file-pdf"></i> Download Decision PDF
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Actions -->
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0">Actions</h6>
                </div>
                <div class="card-body">
                    <?php if ($dispute['status'] === 'Approved'): ?>
                        <a href="assign_jirga.php?dispute_id=<?= $disputeId ?>" class="btn btn-success btn-sm w-100 mb-2">
                            <i class="bi bi-people"></i> Assign Jirga Panel
                        </a>
                    <?php endif; ?>

                    <?php if ($dispute['status'] === 'Forwarded to Jirga'): ?>
                        <a href="jirga_schedule.php?dispute_id=<?= $disputeId ?>" class="btn btn-warning btn-sm w-100 mb-2">
                            <i class="bi bi-calendar-event"></i> Schedule Hearing
                        </a>
                    <?php endif; ?>

                    <?php if (in_array($dispute['status'], ['Jirga Scheduled', 'Under Hearing'])): ?>
                        <a href="decision_entry.php?dispute_id=<?= $disputeId ?>" class="btn btn-info btn-sm w-100 mb-2">
                            <i class="bi bi-gavel"></i> Record Decision
                        </a>
                    <?php endif; ?>

                    <?php if ($dispute['status'] === 'Decision Pending Approval'): ?>
                        <a href="decision_review.php?dispute_id=<?= $disputeId ?>" class="btn btn-primary btn-sm w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Review Decision
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Audit Trail -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-clock-history"></i> Activity Log</h6>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($audit_logs)): ?>
                        <p class="text-muted">No activity yet</p>
                    <?php else: ?>
                        <ul class="list-unstyled">
                            <?php foreach ($audit_logs as $log): ?>
                                <li class="mb-3 border-bottom pb-2">
                                    <small class="text-muted">
                                        <?= date('M d, Y h:i A', strtotime($log['created_at'])) ?>
                                    </small>
                                    <p class="mb-0">
                                        <strong><?= htmlspecialchars(str_replace('_', ' ', ucfirst($log['action']))) ?></strong>
                                        <?php if ($log['user_full_name']): ?>
                                            <br><small>by <?= htmlspecialchars($log['user_full_name']) ?></small>
                                        <?php endif; ?>
                                    </p>
                                    <?php if ($log['details']): ?>
                                        <small class="text-muted"><?= htmlspecialchars($log['details']) ?></small>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>

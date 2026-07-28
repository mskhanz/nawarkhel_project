<?php
/**
 * Decision Review
 * Admin reviews and approves/reopens decisions
 */

require __DIR__ . '/db.php';
require_role(['admin']);

$page_title = "Review Jirga Decision";

$disputeId = (int)($_GET['dispute_id'] ?? 0);
$error = null;

if ($disputeId === 0) {
    header("Location: admin_disputes.php");
    exit;
}

// Get dispute and decision details
$stmt = $pdo->prepare("
    SELECT 
        d.*,
        p.full_name AS complainant_name,
        dd.id AS decision_id,
        dd.decision_text,
        dd.decision_date,
        dd.status AS decision_status
    FROM disputes d
    INNER JOIN persons p ON d.person_id = p.id
    LEFT JOIN dispute_decisions dd ON d.id = dd.dispute_id
    WHERE d.id = ?
    ORDER BY dd.created_at DESC
    LIMIT 1
");
$stmt->execute([$disputeId]);
$dispute = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dispute || !$dispute['decision_id']) {
    die("Decision not found");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $userId = $_SESSION['user']['id'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $pdo->beginTransaction();

        if ($action === 'approve') {
            // Approve decision
            $stmt = $pdo->prepare("
                UPDATE dispute_decisions 
                SET status = 'Approved', approved_by = ?, approved_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$userId, $dispute['decision_id']]);

            // Update dispute status to Resolved
            $stmt = $pdo->prepare("
                UPDATE disputes 
                SET status = 'Resolved', resolved_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$disputeId]);

            // Log audit trail
            $stmt = $pdo->prepare("
                INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
                VALUES (?, ?, 'approve_decision', 'Decision approved - Dispute resolved', ?)
            ");
            $stmt->execute([$disputeId, $userId, $ipAddress]);

            $pdo->commit();

            $_SESSION['flash_message'] = "Decision approved! Dispute marked as Resolved.";
            $_SESSION['flash_type'] = "success";

        } elseif ($action === 'reopen') {
            $reopenReason = trim($_POST['reopen_reason'] ?? '');
            
            if (empty($reopenReason)) {
                throw new Exception('Please provide a reason for reopening');
            }

            // Update decision status to Rejected
            $stmt = $pdo->prepare("
                UPDATE dispute_decisions 
                SET status = 'Rejected'
                WHERE id = ?
            ");
            $stmt->execute([$dispute['decision_id']]);

            // Update dispute status to Reopened
            $stmt = $pdo->prepare("
                UPDATE disputes 
                SET status = 'Reopened', admin_remarks = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$reopenReason, $disputeId]);

            // Log audit trail
            $stmt = $pdo->prepare("
                INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
                VALUES (?, ?, 'reopen_dispute', ?, ?)
            ");
            $stmt->execute([$disputeId, $userId, $reopenReason, $ipAddress]);

            $pdo->commit();

            $_SESSION['flash_message'] = "Decision rejected. Dispute reopened for review.";
            $_SESSION['flash_type'] = "warning";
        }

        header("Location: dispute_details.php?id=$disputeId");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

require __DIR__ . '/header.php';
?>

<div class="container mt-4">
    <div class="row mb-3">
        <div class="col">
            <a href="dispute_details.php?id=<?= $disputeId ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dispute
            </a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Review Jirga Decision</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Dispute:</strong> <?= htmlspecialchars($dispute['tracking_no']) ?><br>
                        <strong>Complainant:</strong> <?= htmlspecialchars($dispute['complainant_name']) ?><br>
                        <strong>Current Status:</strong> 
                        <span class="badge bg-warning"><?= htmlspecialchars($dispute['status']) ?></span>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <strong>Decision Details</strong>
                        </div>
                        <div class="card-body">
                            <p><strong>Decision Date:</strong> <?= date('M d, Y', strtotime($dispute['decision_date'])) ?></p>
                            <p><strong>Decision Status:</strong> 
                                <span class="badge bg-warning"><?= htmlspecialchars($dispute['decision_status']) ?></span>
                            </p>
                            <hr>
                            <p><strong>Decision Text:</strong></p>
                            <div class="border p-3 bg-light">
                                <?= nl2br(htmlspecialchars($dispute['decision_text'])) ?>
                            </div>
                        </div>
                    </div>

                    <h6 class="mb-3">Review Actions</h6>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card h-100 border-success">
                                <div class="card-body">
                                    <h5 class="card-title text-success">
                                        <i class="bi bi-check-circle"></i> Approve Decision
                                    </h5>
                                    <p class="card-text">
                                        Approve this decision and mark the dispute as "Resolved".
                                    </p>
                                    <form method="POST" onsubmit="return confirm('Approve this decision and resolve the dispute?');">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="bi bi-check-circle"></i> Approve & Resolve
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="card h-100 border-warning">
                                <div class="card-body">
                                    <h5 class="card-title text-warning">
                                        <i class="bi bi-arrow-clockwise"></i> Reopen Dispute
                                    </h5>
                                    <p class="card-text">
                                        Reject this decision and reopen the dispute for further review.
                                    </p>
                                    <button type="button" class="btn btn-warning w-100" 
                                            onclick="showReopenModal()">
                                        <i class="bi bi-arrow-clockwise"></i> Reopen Dispute
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-3">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Important:</strong>
                        <ul class="mb-0">
                            <li><strong>Approve:</strong> Marks dispute as "Resolved" and finalizes the decision</li>
                            <li><strong>Reopen:</strong> Sends the dispute back for further review or new hearing</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reopen Modal -->
<div class="modal fade" id="reopenModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Reopen Dispute</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="reopen">
                    <div class="mb-3">
                        <label class="form-label">Reason for Reopening <span class="text-danger">*</span></label>
                        <textarea name="reopen_reason" class="form-control" rows="4" required 
                                  placeholder="Explain why this decision is being rejected and the dispute reopened..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-arrow-clockwise"></i> Reopen Dispute
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showReopenModal() {
    new bootstrap.Modal(document.getElementById('reopenModal')).show();
}
</script>

<?php require __DIR__ . '/footer.php'; ?>

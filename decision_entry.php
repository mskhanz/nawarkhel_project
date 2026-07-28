<?php
/**
 * Decision Entry
 * Record Jirga decision for a dispute
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor']);

$page_title = "Record Jirga Decision";

$disputeId = (int)($_GET['dispute_id'] ?? 0);
$error = null;

if ($disputeId === 0) {
    header("Location: admin_disputes.php");
    exit;
}

// Get dispute details
$stmt = $pdo->prepare("
    SELECT d.*, p.full_name AS complainant_name
    FROM disputes d
    INNER JOIN persons p ON d.person_id = p.id
    WHERE d.id = ?
");
$stmt->execute([$disputeId]);
$dispute = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dispute) {
    die("Dispute not found");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $decisionText = trim($_POST['decision_text'] ?? '');
        $decisionDate = trim($_POST['decision_date'] ?? '');

        if (empty($decisionText)) {
            throw new Exception('Decision text is required');
        }

        if (empty($decisionDate)) {
            throw new Exception('Decision date is required');
        }

        $userId = $_SESSION['user']['id'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $pdo->beginTransaction();

        // Insert decision
        $stmt = $pdo->prepare("
            INSERT INTO dispute_decisions (dispute_id, decision_text, decision_date, status, recorded_by)
            VALUES (?, ?, ?, 'Pending Approval', ?)
        ");
        $stmt->execute([$disputeId, $decisionText, $decisionDate, $userId]);
        $decisionId = $pdo->lastInsertId();

        // Update dispute status
        $stmt = $pdo->prepare("
            UPDATE disputes 
            SET status = 'Decision Pending Approval', updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$disputeId]);

        // Log audit trail
        $stmt = $pdo->prepare("
            INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
            VALUES (?, ?, 'record_decision', ?, ?)
        ");
        $details = "Decision recorded and pending admin approval";
        $stmt->execute([$disputeId, $userId, $details, $ipAddress]);

        $pdo->commit();

        $_SESSION['flash_message'] = "Decision recorded successfully! Awaiting admin approval.";
        $_SESSION['flash_type'] = "success";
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
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-gavel"></i> Record Jirga Decision</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Dispute:</strong> <?= htmlspecialchars($dispute['tracking_no']) ?><br>
                        <strong>Complainant:</strong> <?= htmlspecialchars($dispute['complainant_name']) ?>
                    </div>

                    <form method="POST">
                        <div class="mb-3">
                            <label for="decision_date" class="form-label">
                                Decision Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" 
                                   class="form-control" 
                                   id="decision_date" 
                                   name="decision_date" 
                                   max="<?= date('Y-m-d') ?>"
                                   value="<?= date('Y-m-d') ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="decision_text" class="form-label">
                                Decision Text <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" 
                                      id="decision_text" 
                                      name="decision_text" 
                                      rows="10"
                                      required
                                      placeholder="Enter the complete decision of the Jirga panel..."></textarea>
                            <small class="text-muted">
                                Include all relevant details, rulings, and recommendations of the Jirga panel.
                            </small>
                        </div>

                        <div class="alert alert-warning">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Important:</strong>
                            <ul class="mb-0">
                                <li>This decision will be submitted for admin approval</li>
                                <li>Once approved, the dispute status will be updated to "Resolved"</li>
                                <li>A PDF version can be generated after approval</li>
                            </ul>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-info btn-lg">
                                <i class="bi bi-save"></i> Submit Decision
                            </button>
                            <a href="dispute_details.php?id=<?= $disputeId ?>" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>

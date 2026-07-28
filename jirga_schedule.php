<?php
/**
 * Schedule Jirga Hearing
 * Admin sets hearing date, time, and venue
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor']);

$page_title = "Schedule Jirga Hearing";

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
        $hearingDate = trim($_POST['hearing_date'] ?? '');
        $hearingTime = trim($_POST['hearing_time'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $agenda = trim($_POST['agenda'] ?? '');

        if (empty($hearingDate)) {
            throw new Exception('Hearing date is required');
        }

        if (strtotime($hearingDate) < strtotime('today')) {
            throw new Exception('Hearing date cannot be in the past');
        }

        $userId = $_SESSION['user']['id'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $pdo->beginTransaction();

        // Insert hearing schedule
        $stmt = $pdo->prepare("
            INSERT INTO jirga_hearings (dispute_id, hearing_date, hearing_time, venue, agenda, status, scheduled_by)
            VALUES (?, ?, ?, ?, ?, 'Scheduled', ?)
        ");
        $stmt->execute([
            $disputeId,
            $hearingDate,
            $hearingTime ?: null,
            $venue,
            $agenda,
            $userId
        ]);

        // Update dispute status
        $stmt = $pdo->prepare("
            UPDATE disputes 
            SET status = 'Jirga Scheduled', updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$disputeId]);

        // Log audit trail
        $stmt = $pdo->prepare("
            INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
            VALUES (?, ?, 'schedule_hearing', ?, ?)
        ");
        $details = json_encode([
            'hearing_date' => $hearingDate,
            'venue' => $venue
        ]);
        $stmt->execute([$disputeId, $userId, $details, $ipAddress]);

        $pdo->commit();

        $_SESSION['flash_message'] = "Hearing scheduled successfully!";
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
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Schedule Jirga Hearing</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Dispute:</strong> <?= htmlspecialchars($dispute['tracking_no']) ?><br>
                        <strong>Complainant:</strong> <?= htmlspecialchars($dispute['complainant_name']) ?>
                    </div>

                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="hearing_date" class="form-label">
                                    Hearing Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" 
                                       class="form-control" 
                                       id="hearing_date" 
                                       name="hearing_date" 
                                       min="<?= date('Y-m-d') ?>"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="hearing_time" class="form-label">Hearing Time</label>
                                <input type="time" class="form-control" id="hearing_time" name="hearing_time">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="venue" class="form-label">Venue</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="venue" 
                                   name="venue" 
                                   placeholder="e.g., Community Hall, Village Center">
                        </div>

                        <div class="mb-3">
                            <label for="agenda" class="form-label">Agenda / Notes</label>
                            <textarea class="form-control" 
                                      id="agenda" 
                                      name="agenda" 
                                      rows="4"
                                      placeholder="Briefly describe the purpose and agenda of this hearing"></textarea>
                        </div>

                        <div class="alert alert-warning">
                            <i class="bi bi-info-circle"></i> 
                            <strong>Note:</strong> After scheduling, the dispute status will be updated to "Jirga Scheduled".
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-warning btn-lg">
                                <i class="bi bi-calendar-check"></i> Schedule Hearing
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

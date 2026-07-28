<?php
/**
 * Hearing Details
 * View hearing information and upload evidence/attachments
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor']);

$page_title = "Hearing Details";

$hearingId = (int)($_GET['id'] ?? 0);
$error = null;
$success = null;

if ($hearingId === 0) {
    header("Location: admin_disputes.php");
    exit;
}

// Get hearing details
$stmt = $pdo->prepare("
    SELECT 
        jh.*,
        d.id AS dispute_id,
        d.tracking_no,
        d.status AS dispute_status,
        p.full_name AS complainant_name
    FROM jirga_hearings jh
    INNER JOIN disputes d ON jh.dispute_id = d.id
    INNER JOIN persons p ON d.person_id = p.id
    WHERE jh.id = ?
");
$stmt->execute([$hearingId]);
$hearing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hearing) {
    die("Hearing not found");
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    try {
        if (empty($_FILES['attachment']['name']) || !is_uploaded_file($_FILES['attachment']['tmp_name'])) {
            throw new Exception('Please select a file to upload');
        }

        $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        
        if (!in_array($ext, $allowedExt)) {
            throw new Exception("Invalid file format. Allowed: " . implode(', ', $allowedExt));
        }
        
        if ($_FILES['attachment']['size'] > 10 * 1024 * 1024) {
            throw new Exception("File too large (max 10MB)");
        }

        $fileName = uniqid('hearing_', true) . '.' . $ext;
        $destination = __DIR__ . '/uploads/disputes/' . $fileName;
        
        if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $destination)) {
            throw new Exception("Failed to upload file");
        }

        $filePath = 'uploads/disputes/' . $fileName;
        $description = trim($_POST['description'] ?? '');
        $userId = $_SESSION['user']['id'] ?? null;

        $stmt = $pdo->prepare("
            INSERT INTO hearing_attachments (hearing_id, file_name, file_path, file_type, file_size, description, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $hearingId,
            $_FILES['attachment']['name'],
            $filePath,
            $_FILES['attachment']['type'],
            $_FILES['attachment']['size'],
            $description,
            $userId
        ]);

        $success = "File uploaded successfully!";

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    try {
        $newStatus = $_POST['status'] ?? '';
        $remarks = trim($_POST['remarks'] ?? '');
        
        $stmt = $pdo->prepare("
            UPDATE jirga_hearings 
            SET status = ?, remarks = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$newStatus, $remarks, $hearingId]);

        if ($newStatus === 'Completed') {
            // Update dispute status
            $stmt = $pdo->prepare("
                UPDATE disputes 
                SET status = 'Under Hearing', updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$hearing['dispute_id']]);
        }

        $success = "Hearing status updated!";
        
        // Refresh hearing data
        $stmt = $pdo->prepare("SELECT * FROM jirga_hearings WHERE id = ?");
        $stmt->execute([$hearingId]);
        $hearing = array_merge($hearing, $stmt->fetch(PDO::FETCH_ASSOC));

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle reschedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reschedule') {
    try {
        $newDate = $_POST['new_hearing_date'] ?? '';
        $newTime = $_POST['new_hearing_time'] ?? null;
        $rescheduleReason = trim($_POST['reschedule_reason'] ?? '');
        
        if (empty($newDate)) {
            throw new Exception('Please select a new hearing date');
        }

        $pdo->beginTransaction();

        // Mark current hearing as inactive (is_active = FALSE)
        $stmt = $pdo->prepare("
            UPDATE jirga_hearings 
            SET is_active = FALSE, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$hearingId]);

        // Create new hearing record with same details but new date/time
        $rescheduleRemarks = "Rescheduled from: " . date('M d, Y', strtotime($hearing['hearing_date']));
        if ($hearing['hearing_time']) {
            $rescheduleRemarks .= " at " . date('h:i A', strtotime($hearing['hearing_time']));
        }
        if ($rescheduleReason) {
            $rescheduleRemarks .= "\nReason: " . $rescheduleReason;
        }

        $userId = $_SESSION['user']['id'] ?? null;
        
        $stmt = $pdo->prepare("
            INSERT INTO jirga_hearings 
            (dispute_id, hearing_date, hearing_time, venue, agenda, status, remarks, scheduled_by, is_active)
            VALUES (?, ?, ?, ?, ?, 'Scheduled', ?, ?, TRUE)
        ");
        $stmt->execute([
            $hearing['dispute_id'],
            $newDate,
            $newTime ?: null,
            $hearing['venue'],
            $hearing['agenda'],
            $rescheduleRemarks,
            $userId
        ]);

        $newHearingId = $pdo->lastInsertId();

        $pdo->commit();

        $success = "Hearing rescheduled successfully!";
        
        // Redirect to the new hearing
        header("Location: hearing_details.php?id=" . $newHearingId);
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Get attachments
$stmt = $pdo->prepare("
    SELECT ha.*, u.full_name AS uploader_name
    FROM hearing_attachments ha
    LEFT JOIN users u ON ha.uploaded_by = u.id
    WHERE ha.hearing_id = ?
    ORDER BY ha.uploaded_at DESC
");
$stmt->execute([$hearingId]);
$attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schedule history (all hearings for this dispute, ordered by creation)
$stmt = $pdo->prepare("
    SELECT 
        hearing_date,
        hearing_time,
        remarks,
        is_active,
        created_at,
        updated_at
    FROM jirga_hearings
    WHERE dispute_id = ?
    ORDER BY created_at ASC
");
$stmt->execute([$hearing['dispute_id']]);
$scheduleHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/header.php';
?>

<div class="container mt-4">
    <div class="row mb-3">
        <div class="col">
            <a href="dispute_details.php?id=<?= $hearing['dispute_id'] ?>" class="btn btn-outline-secondary">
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

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Hearing Details</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>Dispute:</strong> <?= htmlspecialchars($hearing['tracking_no']) ?></p>
                            <p><strong>Complainant:</strong> <?= htmlspecialchars($hearing['complainant_name']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Hearing Date:</strong> <?= date('M d, Y', strtotime($hearing['hearing_date'])) ?></p>
                            <?php if ($hearing['hearing_time']): ?>
                                <p><strong>Time:</strong> <?= date('h:i A', strtotime($hearing['hearing_time'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($hearing['venue']): ?>
                        <p><strong>Venue:</strong> <?= htmlspecialchars($hearing['venue']) ?></p>
                    <?php endif; ?>

                    <?php if ($hearing['agenda']): ?>
                        <p><strong>Agenda:</strong></p>
                        <p class="border p-2 bg-light"><?= htmlspecialchars($hearing['agenda']) ?></p>
                    <?php endif; ?>

                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?= $hearing['status'] === 'Completed' ? 'success' : 'info' ?>">
                            <?= htmlspecialchars($hearing['status']) ?>
                        </span>
                    </p>

                    <?php if (count($scheduleHistory) > 0): ?>
                        <hr>
                        <p><strong>Schedule History & Remarks:</strong></p>
                        <div class="timeline">
                            <?php foreach ($scheduleHistory as $index => $schedule): ?>
                                <div class="border-start border-3 ps-3 pb-3 mb-3 <?= !empty($schedule['is_active']) ? 'border-success' : 'border-secondary' ?>">
                                    <div class="d-flex align-items-center mb-2">
                                        <?php if (!empty($schedule['is_active'])): ?>
                                            <span class="badge bg-success me-2">Current Schedule</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary me-2">Rescheduled</span>
                                        <?php endif; ?>
                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i> <?= date('M d, Y h:i A', strtotime($schedule['created_at'])) ?>
                                        </small>
                                    </div>
                                    <p class="mb-1">
                                        <strong>Scheduled Date:</strong> 
                                        <?= date('M d, Y', strtotime($schedule['hearing_date'])) ?>
                                        <?php if ($schedule['hearing_time']): ?>
                                            at <?= date('h:i A', strtotime($schedule['hearing_time'])) ?>
                                        <?php endif; ?>
                                    </p>
                                    <?php if ($schedule['remarks']): ?>
                                        <p class="mb-0 text-muted">
                                            <i class="bi bi-chat-left-text"></i> 
                                            <small><?= nl2br(htmlspecialchars($schedule['remarks'])) ?></small>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($hearing['status'] === 'Scheduled' && has_permission('disputes.schedule')): ?>
                        <hr>
                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="collapse" data-bs-target="#rescheduleForm">
                            <i class="bi bi-calendar-x"></i> Reschedule Hearing
                        </button>
                        
                        <div class="collapse mt-3" id="rescheduleForm">
                            <div class="card card-body bg-light">
                                <form method="POST">
                                    <input type="hidden" name="action" value="reschedule">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">New Hearing Date <span class="text-danger">*</span></label>
                                            <input type="date" name="new_hearing_date" class="form-control" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">New Hearing Time</label>
                                            <input type="time" name="new_hearing_time" class="form-control">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Reason for Reschedule</label>
                                        <textarea name="reschedule_reason" class="form-control" rows="2" placeholder="Optional: Explain why the hearing is being rescheduled"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-warning">
                                        <i class="bi bi-calendar-check"></i> Confirm Reschedule
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attachments -->
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-paperclip"></i> Evidence & Attachments</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($attachments)): ?>
                        <p class="text-muted">No attachments uploaded yet</p>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($attachments as $att): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?= htmlspecialchars($att['file_name']) ?></h6>
                                            <?php if ($att['description']): ?>
                                                <p class="mb-1"><small><?= htmlspecialchars($att['description']) ?></small></p>
                                            <?php endif; ?>
                                            <small class="text-muted">
                                                Uploaded by <?= htmlspecialchars($att['uploader_name'] ?? 'Unknown') ?>
                                                on <?= date('M d, Y h:i A', strtotime($att['uploaded_at'])) ?>
                                                (<?= number_format($att['file_size'] / 1024, 2) ?> KB)
                                            </small>
                                        </div>
                                        <a href="<?= htmlspecialchars($att['file_path']) ?>" 
                                           class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <button type="button" class="btn btn-outline-primary mt-3" onclick="showUploadModal()">
                        <i class="bi bi-upload"></i> Upload Evidence
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Update Status -->
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="mb-0">Update Hearing Status</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_status">
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Scheduled" <?= $hearing['status'] === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                <option value="Completed" <?= $hearing['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="Postponed" <?= $hearing['status'] === 'Postponed' ? 'selected' : '' ?>>Postponed</option>
                                <option value="Cancelled" <?= $hearing['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3"><?= htmlspecialchars($hearing['remarks'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-save"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Upload Evidence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload">
                    
                    <div class="mb-3">
                        <label class="form-label">File <span class="text-danger">*</span></label>
                        <input type="file" name="attachment" class="form-control" required
                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <small class="text-muted">Max 10MB (JPG, PNG, PDF, DOC, DOCX)</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" 
                                  placeholder="Brief description of this evidence..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showUploadModal() {
    new bootstrap.Modal(document.getElementById('uploadModal')).show();
}
</script>

<?php require __DIR__ . '/footer.php'; ?>

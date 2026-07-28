<?php
/**
 * Assign Jirga Panel to Dispute
 * Admin selects members from jirga_panel to handle a dispute
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor']);

$page_title = "Assign Jirga Panel";

$disputeId = (int)($_GET['dispute_id'] ?? 0);
$error = null;
$success = null;

if ($disputeId === 0) {
    header("Location: admin_disputes.php");
    exit;
}

// Get dispute details
$stmt = $pdo->prepare("
    SELECT d.*, p.full_name AS complainant_name, p.cnic AS complainant_cnic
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
        $selectedMembers = $_POST['jirga_members'] ?? [];
        $chairpersonId = (int)($_POST['chairperson'] ?? 0);

        if (empty($selectedMembers)) {
            throw new Exception('Please select at least one jirga member');
        }

        if (!in_array($chairpersonId, $selectedMembers)) {
            throw new Exception('Chairperson must be one of the selected members');
        }

        $userId = $_SESSION['user']['id'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $pdo->beginTransaction();

        // Delete existing assignments
        $stmt = $pdo->prepare("DELETE FROM dispute_jirga_members WHERE dispute_id = ?");
        $stmt->execute([$disputeId]);

        // Insert new assignments
        $stmt = $pdo->prepare("
            INSERT INTO dispute_jirga_members (dispute_id, jirga_member_id, is_chairperson, assigned_by)
            VALUES (?, ?, ?, ?)
        ");

        foreach ($selectedMembers as $memberId) {
            $isChairperson = ($memberId == $chairpersonId) ? 1 : 0;
            $stmt->execute([$disputeId, $memberId, $isChairperson, $userId]);
        }

        // Update dispute status
        $stmt = $pdo->prepare("
            UPDATE disputes 
            SET status = 'Forwarded to Jirga', updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$disputeId]);

        // Log audit trail
        $stmt = $pdo->prepare("
            INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address)
            VALUES (?, ?, 'assign_jirga', ?, ?)
        ");
        $details = json_encode([
            'members_count' => count($selectedMembers),
            'chairperson_id' => $chairpersonId
        ]);
        $stmt->execute([$disputeId, $userId, $details, $ipAddress]);

        $pdo->commit();

        $_SESSION['flash_message'] = "Jirga panel assigned successfully!";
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

// Get all active jirga panel members
$stmt = $pdo->query("
    SELECT 
        jp.*,
        p.full_name,
        p.father_name,
        p.cnic,
        p.contact_no,
        p.photo_path,
        v.name AS village
    FROM jirga_panel jp
    INNER JOIN persons p ON jp.person_id = p.id
    LEFT JOIN villages v ON p.village_id = v.id
    WHERE jp.is_active = 1
    ORDER BY p.full_name ASC
");
$panelMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get currently assigned members (if any)
$stmt = $pdo->prepare("
    SELECT jirga_member_id, is_chairperson
    FROM dispute_jirga_members
    WHERE dispute_id = ?
");
$stmt->execute([$disputeId]);
$currentAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
$currentMemberIds = array_column($currentAssignments, 'jirga_member_id');
$currentChairperson = null;
foreach ($currentAssignments as $assignment) {
    if ($assignment['is_chairperson']) {
        $currentChairperson = $assignment['jirga_member_id'];
        break;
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

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-people"></i> Assign Jirga Panel</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Dispute:</strong> <?= htmlspecialchars($dispute['tracking_no']) ?><br>
                        <strong>Complainant:</strong> <?= htmlspecialchars($dispute['complainant_name']) ?> 
                        (<?= htmlspecialchars($dispute['complainant_cnic']) ?>)
                    </div>

                    <form method="POST">
                        <h6 class="mb-3">Select Jirga Panel Members:</h6>

                        <?php if (empty($panelMembers)): ?>
                            <div class="alert alert-warning">
                                No active jirga panel members found. 
                                <a href="jirga_panel_manage.php" class="alert-link">Add members first</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="50">
                                                <input type="checkbox" id="selectAll" class="form-check-input">
                                            </th>
                                            <th>Name</th>
                                            <th>Designation</th>
                                            <th>Contact</th>
                                            <th>Chairperson</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($panelMembers as $member): ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" 
                                                           name="jirga_members[]" 
                                                           value="<?= $member['id'] ?>"
                                                           class="form-check-input member-checkbox"
                                                           <?= in_array($member['id'], $currentMemberIds) ? 'checked' : '' ?>>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="me-2">
                                                            <?php if (!empty($member['photo_path'])): ?>
                                                                <img src="<?= htmlspecialchars($member['photo_path']) ?>" 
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
                                                            <strong><?= htmlspecialchars($member['full_name']) ?></strong>
                                                            <?php if ($member['cnic']): ?>
                                                                <br><small class="text-muted">CNIC: <?= htmlspecialchars($member['cnic']) ?></small>
                                                            <?php endif; ?>
                                                            <?php if ($member['village']): ?>
                                                                <br><small class="text-muted">Village: <?= htmlspecialchars($member['village']) ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($member['designation'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($member['contact_no'] ?? 'N/A') ?></td>
                                                <td>
                                                    <input type="radio" 
                                                           name="chairperson" 
                                                           value="<?= $member['id'] ?>"
                                                           class="form-check-input chairperson-radio"
                                                           <?= $currentChairperson == $member['id'] ? 'checked' : '' ?>>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-info-circle"></i> 
                                <strong>Instructions:</strong>
                                <ul class="mb-0">
                                    <li>Select the members you want to assign to this dispute</li>
                                    <li>Choose one member as the Chairperson (required)</li>
                                    <li>The dispute status will be updated to "Forwarded to Jirga"</li>
                                </ul>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-check-circle"></i> Assign Panel
                                </button>
                                <a href="dispute_details.php?id=<?= $disputeId ?>" class="btn btn-outline-secondary">
                                    Cancel
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <a href="jirga_panel_manage.php" class="btn btn-outline-primary btn-sm w-100 mb-2">
                        <i class="bi bi-plus-circle"></i> Add New Panel Member
                    </a>
                    <a href="admin_disputes.php" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="bi bi-list"></i> All Disputes
                    </a>
                </div>
            </div>

            <?php if (!empty($currentMemberIds)): ?>
                <div class="card mt-3">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">Current Assignment</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-2">This dispute currently has <?= count($currentMemberIds) ?> assigned member(s).</p>
                        <small>Submitting this form will replace the current assignment.</small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Select/deselect all checkboxes
document.getElementById('selectAll')?.addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.member-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

// Ensure at least one member is selected before choosing chairperson
document.querySelectorAll('.chairperson-radio').forEach(radio => {
    radio.addEventListener('click', function() {
        const memberId = this.value;
        const checkbox = document.querySelector(`.member-checkbox[value="${memberId}"]`);
        if (checkbox && !checkbox.checked) {
            checkbox.checked = true;
        }
    });
});

// Auto-check member when chairperson is selected
document.querySelectorAll('.member-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const memberId = this.value;
        const radio = document.querySelector(`.chairperson-radio[value="${memberId}"]`);
        if (!this.checked && radio?.checked) {
            radio.checked = false;
        }
    });
});
</script>

<?php require __DIR__ . '/footer.php'; ?>

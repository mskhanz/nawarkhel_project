<?php
/**
 * Citizen Tracking - Public Interface
 * Allows citizens to track dispute status using CNIC or tracking number
 */

require __DIR__ . '/db.php';

$page_title = "Track Dispute Status";
$dispute = null;
$error = null;
$searchType = '';
$searchValue = '';

// Function to format CNIC with dashes
function formatCNIC($cnic) {
    if (empty($cnic)) return '';
    $cleaned = preg_replace('/\D/', '', $cnic);
    if (strlen($cleaned) === 13) {
        return substr($cleaned, 0, 5) . '-' . substr($cleaned, 5, 7) . '-' . substr($cleaned, 12, 1);
    }
    return $cnic;
}

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['tracking']) || isset($_GET['cnic']))) {
    try {
        if (isset($_GET['tracking'])) {
            $searchType = 'tracking';
            $searchValue = trim($_GET['tracking']);
            
            $stmt = $pdo->prepare("
                SELECT 
                    d.*,
                    p.full_name AS complainant_name,
                    p.father_name AS complainant_father,
                    p.cnic AS complainant_cnic,
                    p.contact_no AS complainant_contact,
                    p.current_address AS complainant_address,
                    p.photo_path,
                    v.name AS complainant_village
                FROM disputes d
                INNER JOIN persons p ON d.person_id = p.id
                LEFT JOIN villages v ON p.village_id = v.id
                WHERE d.tracking_no = ?
            ");
            $stmt->execute([$searchValue]);
            $dispute = $stmt->fetch(PDO::FETCH_ASSOC);

        } elseif (isset($_GET['cnic'])) {
            $searchType = 'cnic';
            $searchValue = trim($_GET['cnic']);
            // Remove dashes for database query
            $cnicClean = preg_replace('/\D/', '', $searchValue);
            
            $stmt = $pdo->prepare("
                SELECT 
                    d.*,
                    p.full_name AS complainant_name,
                    p.father_name AS complainant_father,
                    p.cnic AS complainant_cnic,
                    p.contact_no AS complainant_contact,
                    p.current_address AS complainant_address,
                    p.photo_path,
                    v.name AS complainant_village
                FROM disputes d
                INNER JOIN persons p ON d.person_id = p.id
                LEFT JOIN villages v ON p.village_id = v.id
                WHERE p.cnic = ?
                ORDER BY d.submitted_at DESC
                LIMIT 1
            ");
            $stmt->execute([$cnicClean]);
            $dispute = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$dispute) {
            $error = "No dispute found with the provided information";
        }

    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get related data if dispute found
$hearings = [];
$decisions = [];
$timeline = [];
$jirgaMembers = [];

if ($dispute) {
    // Get assigned jirga panel members
    $stmt = $pdo->prepare("
        SELECT 
            p.full_name,
            p.father_name,
            jp.designation,
            djm.is_chairperson,
            CONCAT('uploads/', p.photo_path) AS photo_path
        FROM dispute_jirga_members djm
        INNER JOIN jirga_panel jp ON djm.jirga_member_id = jp.id
        INNER JOIN persons p ON jp.person_id = p.id
        WHERE djm.dispute_id = ?
        ORDER BY djm.is_chairperson DESC, p.full_name ASC
    ");
    $stmt->execute([$dispute['id']]);
    $jirgaMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get hearings
    $stmt = $pdo->prepare("
        SELECT * FROM jirga_hearings
        WHERE dispute_id = ?
        ORDER BY hearing_date DESC
    ");
    $stmt->execute([$dispute['id']]);
    $hearings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get decisions
    $stmt = $pdo->prepare("
        SELECT * FROM dispute_decisions
        WHERE dispute_id = ? AND status = 'Approved'
        ORDER BY decision_date DESC
    ");
    $stmt->execute([$dispute['id']]);
    $decisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get audit log for timeline
    $stmt = $pdo->prepare("
        SELECT action, details, created_at
        FROM dispute_audit_logs
        WHERE dispute_id = ?
        ORDER BY created_at ASC
    ");
    $stmt->execute([$dispute['id']]);
    $timeline = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require __DIR__ . '/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-search"></i> Track Your Dispute</h4>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <label for="tracking" class="form-label">Tracking Number</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="tracking" 
                                   name="tracking" 
                                   placeholder="DSP-2025-12345"
                                   value="<?= $searchType === 'tracking' ? htmlspecialchars($searchValue) : '' ?>">
                        </div>
                        <div class="col-md-2 text-center d-flex align-items-center justify-content-center">
                            <strong class="text-muted">OR</strong>
                        </div>
                        <div class="col-md-5">
                            <label for="cnic" class="form-label">CNIC</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="cnic" 
                                   name="cnic" 
                                   placeholder="XXXXX-XXXXXXX-X"
                                   maxlength="15"
                                   value="<?= $searchType === 'cnic' ? htmlspecialchars(formatCNIC($searchValue)) : '' ?>">
                            <input type="hidden" id="cnic_raw" name="cnic_raw">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Search Dispute
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($dispute): ?>
                <!-- Dispute Status Card -->
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Dispute Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Tracking Number:</strong></p>
                                <p class="fs-4 text-primary"><?= htmlspecialchars($dispute['tracking_no']) ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p><strong>Current Status:</strong></p>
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
                                <span class="badge bg-<?= $badgeClass ?> fs-5"><?= htmlspecialchars($dispute['status']) ?></span>
                            </div>
                        </div>

                        <hr>

                        <div class="row">
                            <div class="col-md-3">
                                <?php if (!empty($dispute['photo_path'])): ?>
                                    <img src="<?= htmlspecialchars($dispute['photo_path']) ?>" 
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
                                <p><strong>Complainant:</strong> <?= htmlspecialchars($dispute['complainant_name']) ?></p>
                                <p><strong>Father Name:</strong> <?= htmlspecialchars($dispute['complainant_father'] ?? 'N/A') ?></p>
                                <p><strong>CNIC:</strong> <?= htmlspecialchars(formatCNIC($dispute['complainant_cnic'])) ?></p>
                                <p><strong>Contact:</strong> <?= htmlspecialchars($dispute['complainant_contact'] ?? 'N/A') ?></p>
                            </div>
                            <div class="col-md-5">
                                <p><strong>Village:</strong> <?= htmlspecialchars($dispute['complainant_village'] ?? 'N/A') ?></p>
                                <p><strong>Address:</strong> <?= htmlspecialchars($dispute['complainant_address'] ?? 'N/A') ?></p>
                                <p><strong>Submitted:</strong> <?= date('M d, Y h:i A', strtotime($dispute['submitted_at'])) ?></p>
                                <p><strong>Last Updated:</strong> <?= date('M d, Y h:i A', strtotime($dispute['updated_at'])) ?></p>
                                <?php if (!empty($dispute['resolved_at'])): ?>
                                    <p><strong>Resolved:</strong> <?= date('M d, Y h:i A', strtotime($dispute['resolved_at'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-3">
                            <strong>Dispute Description:</strong>
                            <p class="border p-3 bg-light mt-2"><?= nl2br(htmlspecialchars($dispute['dispute_description'])) ?></p>
                        </div>

                        <?php if ($dispute['admin_remarks']): ?>
                            <div class="alert alert-warning mt-3">
                                <strong>Admin Remarks:</strong><br>
                                <?= nl2br(htmlspecialchars($dispute['admin_remarks'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Assigned Jirga Panel -->
                <?php if (!empty($jirgaMembers)): ?>
                    <div class="card mb-3">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-people-fill"></i> Assigned Jirga Panel</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($jirgaMembers as $member): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center p-3 border rounded">
                                            <div class="me-3">
                                                <?php if (!empty($member['photo_path'])): ?>
                                                    <img src="<?= htmlspecialchars($member['photo_path']) ?>" 
                                                         alt="Photo" 
                                                         class="rounded-circle" 
                                                         style="width: 60px; height: 60px; object-fit: cover;"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <div class="rounded-circle bg-secondary text-white align-items-center justify-content-center" 
                                                         style="width: 60px; height: 60px; display: none;">
                                                        <i class="bi bi-person-fill" style="font-size: 1.5rem;"></i>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                         style="width: 60px; height: 60px;">
                                                        <i class="bi bi-person-fill" style="font-size: 1.5rem;"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1">
                                                    <?= htmlspecialchars($member['full_name']) ?>
                                                    <?php if ($member['is_chairperson']): ?>
                                                        <span class="badge bg-warning text-dark">Chairperson</span>
                                                    <?php endif; ?>
                                                </h6>
                                                <?php if ($member['father_name']): ?>
                                                    <small class="text-muted d-block">S/O: <?= htmlspecialchars($member['father_name']) ?></small>
                                                <?php endif; ?>
                                                <?php if ($member['designation']): ?>
                                                    <small class="text-muted d-block">
                                                        <i class="bi bi-briefcase"></i> <?= htmlspecialchars($member['designation']) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Hearings -->
                <?php if (!empty($hearings)): ?>
                    <div class="card mb-3">
                        <div class="card-header bg-warning">
                            <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Scheduled Hearings</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($hearings as $hearing): ?>
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <p class="mb-1">
                                                <strong>Date:</strong> 
                                                <?= date('M d, Y', strtotime($hearing['hearing_date'])) ?>
                                                <?php if ($hearing['hearing_time']): ?>
                                                    at <?= date('h:i A', strtotime($hearing['hearing_time'])) ?>
                                                <?php endif; ?>
                                            </p>
                                            <?php if ($hearing['venue']): ?>
                                                <p class="mb-1"><strong>Venue:</strong> <?= htmlspecialchars($hearing['venue']) ?></p>
                                            <?php endif; ?>
                                            <?php if ($hearing['agenda']): ?>
                                                <p class="mb-1"><strong>Agenda:</strong> <?= htmlspecialchars($hearing['agenda']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-4 text-md-end">
                                            <span class="badge bg-<?= $hearing['status'] === 'Completed' ? 'success' : 'info' ?>">
                                                <?= htmlspecialchars($hearing['status']) ?>
                                            </span>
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
                            <h5 class="mb-0"><i class="bi bi-gavel"></i> Final Decision</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($decisions as $decision): ?>
                                <p><strong>Decision Date:</strong> <?= date('M d, Y', strtotime($decision['decision_date'])) ?></p>
                                <p><strong>Decision:</strong></p>
                                <div class="border p-3 bg-light mb-3">
                                    <?= nl2br(htmlspecialchars($decision['decision_text'])) ?>
                                </div>
                                <?php if (!empty($decision['decision_file_path'])): ?>
                                    <a href="<?= htmlspecialchars($decision['decision_file_path']) ?>" 
                                       class="btn btn-primary" target="_blank">
                                        <i class="bi bi-file-pdf"></i> Download Decision PDF
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Timeline -->
                <?php if (!empty($timeline)): ?>
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Dispute Timeline</h5>
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <?php foreach ($timeline as $event): ?>
                                    <div class="timeline-item mb-3">
                                        <div class="d-flex">
                                            <div class="flex-shrink-0">
                                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                                                     style="width: 40px; height: 40px;">
                                                    <i class="bi bi-circle-fill" style="font-size: 8px;"></i>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <strong><?= htmlspecialchars(str_replace('_', ' ', ucwords($event['action']))) ?></strong>
                                                <p class="text-muted mb-0">
                                                    <small><?= date('M d, Y h:i A', strtotime($event['created_at'])) ?></small>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="text-center">
                    <a href="dispute_submit.php" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> Submit Another Dispute
                    </a>
                    <a href="citizen_tracking.php" class="btn btn-outline-secondary">
                        <i class="bi bi-search"></i> New Search
                    </a>
                </div>
            <?php endif; ?>

            <!-- Help Card -->
            <div class="card mt-4">
                <div class="card-body">
                    <h6><i class="bi bi-info-circle"></i> Help & Information</h6>
                    <ul class="mb-0">
                        <li>Use your tracking number or CNIC to check dispute status</li>
                        <li>If searching by CNIC, the most recent dispute will be shown</li>
                        <li>Keep your tracking number safe for future reference</li>
                        <li>For any issues, contact the administration office</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// CNIC Formatting Function
function formatCNICInput(value) {
    // Remove all non-digit characters
    const cleaned = value.replace(/\D/g, '');
    
    // Format as XXXXX-XXXXXXX-X
    if (cleaned.length <= 5) {
        return cleaned;
    } else if (cleaned.length <= 12) {
        return cleaned.slice(0, 5) + '-' + cleaned.slice(5);
    } else {
        return cleaned.slice(0, 5) + '-' + cleaned.slice(5, 12) + '-' + cleaned.slice(12, 13);
    }
}

// CNIC Input Formatting
const cnicInput = document.getElementById('cnic');
if (cnicInput) {
    cnicInput.addEventListener('input', function(e) {
        const formatted = formatCNICInput(this.value);
        this.value = formatted;
        
        // Store raw CNIC (without dashes) in hidden field
        const raw = formatted.replace(/\D/g, '');
        const hiddenField = document.getElementById('cnic_raw');
        if (hiddenField) {
            hiddenField.value = raw;
        }
    });

    // On form submit, use raw CNIC value
    const form = cnicInput.closest('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const formatted = cnicInput.value;
            const raw = formatted.replace(/\D/g, '');
            if (raw.length > 0 && raw.length !== 13) {
                e.preventDefault();
                alert('Please enter a valid 13-digit CNIC');
                return false;
            }
            // Update field with raw value for submission
            if (raw.length === 13) {
                cnicInput.value = raw;
            }
        });
    }
}
</script>

<?php require __DIR__ . '/footer.php'; ?>

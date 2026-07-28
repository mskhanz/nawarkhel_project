<?php

require_once __DIR__ . '/db.php';

// Removed permission check - warnings_list.php basic viewing is now open to all authenticated users

$page_title = 'Warning Letters - Actions';

include 'header.php';

// Check granular permissions
$can_create_warnings = has_permission('warnings.create');
$can_edit_warnings = has_permission('warnings.edit');
$can_delete_warnings = has_permission('warnings.delete');



// Get filter parameters

$search_person = isset($_GET['search_person']) ? trim($_GET['search_person']) : '';

$filter_violation = isset($_GET['filter_violation']) ? (int)$_GET['filter_violation'] : 0;

$filter_severity = isset($_GET['filter_severity']) ? $_GET['filter_severity'] : '';

$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';

$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';



// Fetch violation types for filter

$violationTypes = [];

try {

    $stmt = $pdo->query("SELECT violation_id, title FROM violation_types ORDER BY title");

    $violationTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $violationTypes = [];

}



// Build query

$query = "SELECT w.*, p.full_name, p.cnic, vt.title as violation_title,

          (SELECT COUNT(*) FROM actions WHERE warning_id = w.id) as action_count

          FROM warnings w

          JOIN persons p ON w.person_id = p.id

          JOIN violation_types vt ON w.violation_id = vt.violation_id

          WHERE 1=1";



$params = [];



if (!empty($search_person)) {

    $query .= " AND (p.full_name LIKE ? OR p.cnic LIKE ?)";

    $search_param = "%$search_person%";

    $params[] = $search_param;

    $params[] = $search_param;

}



if ($filter_violation > 0) {

    $query .= " AND w.violation_id = ?";

    $params[] = $filter_violation;

}



if (!empty($filter_severity)) {

    $query .= " AND w.severity = ?";

    $params[] = $filter_severity;

}



if (!empty($date_from)) {

    $query .= " AND w.date >= ?";

    $params[] = $date_from;

}



if (!empty($date_to)) {

    $query .= " AND w.date <= ?";

    $params[] = $date_to;

}



$query .= " ORDER BY w.date DESC, w.id DESC";



// Execute query

$warnings = [];

try {

    $stmt = $pdo->prepare($query);

    $stmt->execute($params);

    $warnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $warnings = [];

}



// Handle delete action

if (isset($_POST['delete_warning'])) {

    if (!$can_delete_warnings) {

        die('Access denied: insufficient permissions');

    }

    $warning_id = (int)$_POST['warning_id'];

    try {

        $stmt = $pdo->prepare("DELETE FROM warnings WHERE id = ?");

        $stmt->execute([$warning_id]);

        header("Location: warnings_list.php");

        exit;

    } catch (Exception $e) {

        $error = "Error deleting warning: " . $e->getMessage();

    }

}

?>



<style>

    .filter-card {

        background: white;

        border-radius: 10px;

        padding: 1.5rem;

        box-shadow: 0 2px 10px rgba(0,0,0,0.05);

        margin-bottom: 2rem;

    }

    .warning-card {

        background: white;

        border-radius: 10px;

        padding: 1.5rem;

        box-shadow: 0 2px 10px rgba(0,0,0,0.05);

        margin-bottom: 1rem;

        transition: all 0.3s;

    }

    .warning-card:hover {

        box-shadow: 0 4px 20px rgba(0,0,0,0.1);

        transform: translateY(-2px);

    }

    .severity-badge {

        padding: 0.4rem 0.8rem;

        border-radius: 20px;

        font-weight: 500;

        font-size: 0.85rem;

    }

    .severity-Minor { background-color: #ffc107; color: #000; }

    .severity-Major { background-color: #ff9800; color: #fff; }

    .severity-Final { background-color: #dc3545; color: #fff; }

    .action-badge {

        background-color: #10b981;

        color: white;

        padding: 0.3rem 0.6rem;

        border-radius: 15px;

        font-size: 0.8rem;

    }

</style>



<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="mb-0">

            <i class="bi bi-list-check text-danger me-2"></i>Warning Letters & Actions

        </h2>

        <div>

            <a href="warnings_report.php" class="btn btn-outline-info me-2">

                <i class="bi bi-graph-up me-1"></i>View Reports

            </a>

            <?php if ($can_create_warnings): ?>

            <a href="warning_letter.php" class="btn btn-danger">

                <i class="bi bi-plus-circle me-1"></i>Issue New Warning

            </a>

            <?php endif; ?>

        </div>

    </div>



    <!-- Filters -->

    <div class="filter-card">

        <h5 class="mb-3"><i class="bi bi-funnel me-2"></i>Filters</h5>

        <form method="GET" action="warnings_list.php" class="row g-3">

            <div class="col-md-3">

                <label class="form-label">Search Person</label>

                <input type="text" name="search_person" class="form-control" 

                       placeholder="Name or CNIC" value="<?= htmlspecialchars($search_person) ?>">

            </div>

            <div class="col-md-2">

                <label class="form-label">Violation Type</label>

                <select name="filter_violation" class="form-select">

                    <option value="0">All Types</option>

                    <?php foreach ($violationTypes as $type): ?>

                        <option value="<?= $type['violation_id'] ?>" 

                                <?= $filter_violation == $type['violation_id'] ? 'selected' : '' ?>>

                            <?= htmlspecialchars($type['title']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-2">

                <label class="form-label">Severity</label>

                <select name="filter_severity" class="form-select">

                    <option value="">All Severities</option>

                    <option value="Minor" <?= $filter_severity === 'Minor' ? 'selected' : '' ?>>Minor</option>

                    <option value="Major" <?= $filter_severity === 'Major' ? 'selected' : '' ?>>Major</option>

                    <option value="Final Warning" <?= $filter_severity === 'Final Warning' ? 'selected' : '' ?>>Final Warning</option>

                </select>

            </div>

            <div class="col-md-2">

                <label class="form-label">Date From</label>

                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">

            </div>

            <div class="col-md-2">

                <label class="form-label">Date To</label>

                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">

            </div>

            <div class="col-md-1 d-flex align-items-end">

                <button type="submit" class="btn btn-primary w-100">

                    <i class="bi bi-search"></i>

                </button>

            </div>

        </form>

        <div class="mt-2">

            <a href="warnings_list.php" class="btn btn-sm btn-outline-secondary">

                <i class="bi bi-x-circle me-1"></i>Clear Filters

            </a>

        </div>

    </div>



    <!-- Results -->

    <div class="mb-3">

        <h5>Total Warnings: <span class="badge bg-danger"><?= count($warnings) ?></span></h5>

    </div>



    <?php if (empty($warnings)): ?>

        <div class="text-center py-5">

            <i class="bi bi-inbox" style="font-size: 3rem; color: #9ca3af;"></i>

            <p class="text-muted mt-3">No warning letters found.</p>

            <a href="warning_letter.php" class="btn btn-danger">Issue First Warning</a>

        </div>

    <?php else: ?>

        <?php foreach ($warnings as $warning): ?>

            <div class="warning-card">

                <div class="row align-items-center">

                    <div class="col-md-4">

                        <h6 class="mb-1">

                            <i class="bi bi-person-fill text-primary me-1"></i>

                            <?= htmlspecialchars($warning['full_name']) ?>

                        </h6>

                        <small class="text-muted">CNIC: <?= htmlspecialchars($warning['cnic']) ?></small>

                    </div>

                    <div class="col-md-3">

                        <small class="text-muted d-block">Violation</small>

                        <strong><?= htmlspecialchars($warning['violation_title']) ?></strong>

                    </div>

                    <div class="col-md-2">

                        <small class="text-muted d-block">Date</small>

                        <strong><?= date('M d, Y', strtotime($warning['date'])) ?></strong>

                    </div>

                    <div class="col-md-1">

                        <span class="severity-badge severity-<?= str_replace(' ', '', $warning['severity']) ?>">

                            <?= htmlspecialchars($warning['severity']) ?>

                        </span>

                    </div>

                    <div class="col-md-2 text-end">

                        <?php if ($warning['action_count'] > 0): ?>

                            <span class="action-badge">

                                <i class="bi bi-check-circle me-1"></i><?= $warning['action_count'] ?> Action(s)

                            </span>

                        <?php endif; ?>

                    </div>

                </div>

                <hr class="my-2">

                <div class="row">

                    <div class="col-md-8">

                        <small class="text-muted">Reason:</small>

                        <p class="mb-1"><?= htmlspecialchars($warning['reason']) ?></p>

                        <small class="text-muted">Issued by: <?= htmlspecialchars($warning['issued_by']) ?></small>

                    </div>

                    <div class="col-md-4 text-end">

                        <div class="btn-group" role="group">

                            <a href="warning_letter_pdf.php?id=<?= $warning['id'] ?>" 

                               class="btn btn-sm btn-outline-primary" title="Download PDF">

                                <i class="bi bi-file-pdf"></i>

                            </a>

                            <a href="warning_action.php?warning_id=<?= $warning['id'] ?>" 

                               class="btn btn-sm btn-outline-success" title="Take Action">

                                <i class="bi bi-clipboard-check"></i>

                            </a>

                            <?php if ($can_edit_warnings): ?>

                            <a href="warning_edit.php?id=<?= $warning['id'] ?>" 

                               class="btn btn-sm btn-outline-warning" title="Edit">

                                <i class="bi bi-pencil"></i>

                            </a>

                            <?php endif; ?>

                            <?php if ($can_delete_warnings): ?>

                            <button type="button" class="btn btn-sm btn-outline-danger" 

                                    onclick="confirmDelete(<?= $warning['id'] ?>)" title="Delete">

                                <i class="bi bi-trash"></i>

                            </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>



<!-- Delete Confirmation Form -->

<form method="POST" id="deleteForm" style="display:none;">

    <input type="hidden" name="warning_id" id="delete_warning_id">

    <input type="hidden" name="delete_warning" value="1">

</form>



<script>

function confirmDelete(warningId) {

    if (confirm('Are you sure you want to delete this warning letter? This action cannot be undone.')) {

        document.getElementById('delete_warning_id').value = warningId;

        document.getElementById('deleteForm').submit();

    }

}

</script>



<?php include 'footer.php'; ?>


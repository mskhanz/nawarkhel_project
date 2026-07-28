<?php
require_once __DIR__ . '/db.php';
require_role(['admin','editor']);
$page_title = 'Duplicate Records';
include 'header.php';

$message = '';
$messageType = '';

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM persons WHERE id = ?");
        $stmt->execute([$delete_id]);
        $message = "Record deleted successfully!";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Error deleting record: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Handle bulk delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    try {
        $stmt = $pdo->query("
            DELETE p1 FROM persons p1 
            JOIN persons p2 ON p1.cnic = p2.cnic AND p1.id > p2.id 
            WHERE p1.cnic IS NOT NULL AND p1.cnic <> ''
        ");
        $deleted = $stmt->rowCount();
        $message = "Successfully deleted $deleted duplicate record(s)!";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Error deleting duplicates: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Get duplicate records
$duplicates = [];
try {
    $stmt = $pdo->query("
        SELECT 
            p.*,
            (SELECT COUNT(*) FROM persons WHERE cnic = p.cnic AND cnic IS NOT NULL AND cnic <> '') as duplicate_count
        FROM persons p
        WHERE p.cnic IN (
            SELECT cnic 
            FROM persons 
            WHERE cnic IS NOT NULL AND cnic <> ''
            GROUP BY cnic 
            HAVING COUNT(*) > 1
        )
        ORDER BY p.cnic, p.id
    ");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = "Error fetching duplicates: " . $e->getMessage();
    $messageType = "danger";
}

// Group by CNIC
$grouped_duplicates = [];
foreach ($duplicates as $person) {
    $cnic = $person['cnic'];
    if (!isset($grouped_duplicates[$cnic])) {
        $grouped_duplicates[$cnic] = [];
    }
    $grouped_duplicates[$cnic][] = $person;
}
?>

<div class="container-fluid p-4">
    <div class="card shadow-sm">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Duplicate Records Management
            </h4>
            <span class="badge bg-white text-danger fs-6">
                <?= count($grouped_duplicates) ?> CNIC(s) with duplicates
            </span>
        </div>
        
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($grouped_duplicates)): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <strong>Important:</strong> The system has found <?= count($duplicates) ?> records with duplicate CNICs. 
                    Review each group carefully before deleting duplicates. The oldest record (lowest ID) will be kept when using bulk delete.
                </div>

                <div class="mb-3">
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete all duplicate records? This will keep only the oldest record for each CNIC.');">
                        <button type="submit" name="bulk_delete" class="btn btn-danger">
                            <i class="bi bi-trash-fill me-2"></i>
                            Delete All Duplicates (Keep Oldest)
                        </button>
                    </form>
                </div>

                <?php foreach ($grouped_duplicates as $cnic => $records): ?>
                    <div class="card mb-4 border-danger">
                        <div class="card-header bg-danger bg-opacity-10">
                            <h5 class="mb-0">
                                CNIC: <strong><?= htmlspecialchars($cnic) ?></strong>
                                <span class="badge bg-danger ms-2"><?= count($records) ?> records found</span>
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Photo</th>
                                            <th>Full Name</th>
                                            <th>Father/Husband</th>
                                            <th>DOB</th>
                                            <th>Contact</th>
                                            <th>Village</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($records as $index => $person): ?>
                                            <tr class="<?= $index === 0 ? 'table-success' : '' ?>">
                                                <td>
                                                    <?= $person['id'] ?>
                                                    <?php if ($index === 0): ?>
                                                        <span class="badge bg-success ms-1">Oldest</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($person['photo_path'])): ?>
                                                        <img src="<?= htmlspecialchars($person['photo_path']) ?>" 
                                                             alt="Photo" 
                                                             style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;">
                                                    <?php else: ?>
                                                        <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="bi bi-person"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($person['full_name']) ?></td>
                                                <td><?= htmlspecialchars($person['father_husband_name'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($person['dob'] ?? 'N/A') ?></td>
                                                <td><?= htmlspecialchars($person['contact_no'] ?? 'N/A') ?></td>
                                                <td>
                                                    <?php
                                                    try {
                                                        $v_stmt = $pdo->prepare("SELECT name FROM villages WHERE id = ?");
                                                        $v_stmt->execute([$person['village_id']]);
                                                        $village_name = $v_stmt->fetchColumn();
                                                        echo htmlspecialchars($village_name ?: 'N/A');
                                                    } catch (Exception $e) {
                                                        echo 'N/A';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($index === 0): ?>
                                                        <span class="badge bg-success">Will be kept</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Duplicate</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="user_view.php?id=<?= $person['id'] ?>" 
                                                           class="btn btn-info btn-sm" 
                                                           title="View">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="user_update_form.php?id=<?= $person['id'] ?>" 
                                                           class="btn btn-primary btn-sm" 
                                                           title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Are you sure you want to delete this record?');">
                                                            <input type="hidden" name="delete_id" value="<?= $person['id'] ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <strong>Great!</strong> No duplicate CNIC records found in the system.
                </div>
            <?php endif; ?>

            <div class="mt-4">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

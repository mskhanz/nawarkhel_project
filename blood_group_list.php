<?php
require_once __DIR__ . '/db.php';
require_role(['admin','editor','viewer']);
$page_title = 'Blood Group Details';
include 'header.php';

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$blood_group = isset($_GET['group']) ? $_GET['group'] : '';
$people = [];

// If blood_group is provided, show people with that blood group
if (!empty($blood_group)) {
    try {
        // Build query with optional search
        $query = "
            SELECT s.`id`, s.`full_name`, s.`blood_group`, s.`contact_no`, s.`current_address`, s.`photo_path`
            FROM `persons` s
            WHERE s.`blood_group` = ?
        ";
        
        $params = [$blood_group];
        
        if (!empty($search)) {
            $query .= " AND (s.full_name LIKE ? OR s.contact_no LIKE ? OR s.current_address LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        $query .= " ORDER BY s.full_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $people = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $people = [];
    }
}
?>

<div class="card p-3 shadow-sm">
    <?php if (!empty($blood_group)): ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">People with Blood Group: <?= htmlspecialchars($blood_group) ?></h4>
            <div class="d-flex gap-2">
                <a href="blood_group_list.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-arrow-left me-2"></i>Back to All Blood Groups
                </a>
                <a href="blood_group_pdf.php?group=<?= urlencode($blood_group) ?>" class="btn btn-danger btn-sm">
                    <i class="bi bi-file-pdf me-1"></i> Export PDF
                </a>
            </div>
        </div>

        <!-- Search Box -->
        <div class="mb-4">
            <form method="GET" action="" class="row g-3">
                <input type="hidden" name="group" value="<?= htmlspecialchars($blood_group) ?>">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search by name, contact, or address..." 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
                <?php if (!empty($search)): ?>
                    <div class="col-12">
                        <a href="?group=<?= urlencode($blood_group) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Clear Search
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Full Name</th>
                        <th>Blood Group</th>
                        <th>Contact Number</th>
                        <th>Current Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($people as $person): ?>
                    <tr>
                        <td>
                            <?php if (!empty($person['photo_path'])): ?>
                                <img src="<?= htmlspecialchars($person['photo_path']) ?>" 
                                     alt="Photo" 
                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                            <?php else: ?>
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                     style="width: 50px; height: 50px;">
                                    <i class="bi bi-person"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($person['full_name']) ?></td>
                        <td><span class="badge bg-danger"><?= htmlspecialchars($person['blood_group']) ?></span></td>
                        <td><?= htmlspecialchars($person['contact_no']) ?></td>
                        <td><?= htmlspecialchars($person['current_address']) ?></td>
                        <td>
                            <a href="user_view.php?id=<?= $person['id'] ?>" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($people)): ?>
                    <tr>
                        <td colspan="6" class="text-center">
                            <?= !empty($search) ? 'No results found for your search.' : 'No records found' ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <!-- Show all blood groups when no group is provided -->
        <h4 class="mb-4">All Blood Groups</h4>
        
        <?php
        try {
            $stmt = $pdo->query("
                SELECT blood_group, COUNT(*) AS total
                FROM persons
                WHERE blood_group IS NOT NULL AND blood_group != ''
                GROUP BY blood_group
                ORDER BY blood_group
            ");
            $blood_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $blood_groups = [];
        }
        ?>
        
        <div class="row g-3">
            <?php foreach ($blood_groups as $bg): ?>
                <div class="col-md-3">
                    <a href="blood_group_list.php?group=<?= urlencode($bg['blood_group']) ?>" class="text-decoration-none">
                        <div class="card h-100 hover-shadow">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <i class="bi bi-droplet-fill text-danger fs-1"></i>
                                </div>
                                <h3 class="card-title text-danger mb-2"><?= htmlspecialchars($bg['blood_group']) ?></h3>
                                <p class="text-muted mb-0"><?= $bg['total'] ?> people</p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div class="mt-4">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
        </a>
    </div>
</div>

<?php include 'footer.php'; ?>
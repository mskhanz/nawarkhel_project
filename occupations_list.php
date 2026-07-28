<?php
require_once __DIR__ . '/db.php';
require_role(['admin','editor','viewer']);
$page_title = 'Occupations List';
include 'header.php';

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$occupation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$occupation_name = '';
$people = [];

// If occupation_id is provided, show people with that occupation
if ($occupation_id > 0) {
    try {
        // Get occupation name
        $stmt = $pdo->prepare("SELECT name FROM occupations WHERE id = ?");
        $stmt->execute([$occupation_id]);
        $occupation_name = $stmt->fetchColumn();

        // Build query with optional search
        $query = "
            SELECT p.id, p.full_name, p.contact_no, p.current_address, p.photo_path 
            FROM persons p 
            INNER JOIN person_occupations po ON p.id = po.person_id 
            WHERE po.occupation_id = ?
        ";
        
        $params = [$occupation_id];
        
        if (!empty($search)) {
            $query .= " AND (p.full_name LIKE ? OR p.contact_no LIKE ? OR p.current_address LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        $query .= " ORDER BY p.full_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $people = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $people = [];
    }
}
?>

<div class="card p-3 shadow-sm">
    <?php if ($occupation_id > 0): ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">People with Occupation: <?= htmlspecialchars($occupation_name) ?></h4>
            <a href="occupations_list.php" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left me-2"></i>Back to All Occupations
            </a>
        </div>

        <!-- Search Box -->
        <div class="mb-4">
            <form method="GET" action="" class="row g-3">
                <input type="hidden" name="id" value="<?= $occupation_id ?>">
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
                        <a href="?id=<?= $occupation_id ?>" class="btn btn-sm btn-outline-secondary">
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
                        <td><?= htmlspecialchars($person['contact_no'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($person['current_address'] ?? 'N/A') ?></td>
                        <td>
                            <a href="user_view.php?id=<?= $person['id'] ?>" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($people)): ?>
                    <tr>
                        <td colspan="5" class="text-center">
                            <?= !empty($search) ? 'No results found for your search.' : 'No people found with this occupation.' ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <!-- Show all occupations when no ID is provided -->
        <h4 class="mb-4">All Occupations</h4>
        
        <?php
        try {
            $stmt = $pdo->query("
                SELECT o.id, o.name, COUNT(po.person_id) AS total
                FROM occupations o
                LEFT JOIN person_occupations po ON po.occupation_id = o.id
                GROUP BY o.id, o.name
                ORDER BY o.name
            ");
            $occupations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $occupations = [];
        }
        ?>
        
        <div class="row g-3">
            <?php foreach ($occupations as $occ): ?>
                <div class="col-md-4">
                    <a href="occupations_list.php?id=<?= $occ['id'] ?>" class="text-decoration-none">
                        <div class="card h-100 hover-shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title mb-1"><?= htmlspecialchars($occ['name']) ?></h5>
                                        <p class="text-muted mb-0"><?= $occ['total'] ?> people</p>
                                    </div>
                                    <div class="text-primary">
                                        <i class="bi bi-briefcase-fill fs-3"></i>
                                    </div>
                                </div>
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
                                 alt="Profile Photo" 
                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                        <?php else: ?>
                            <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                 style="width: 50px; height: 50px;">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($person['full_name']) ?></td>
                    <td><?= htmlspecialchars($person['contact_no'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($person['current_address'] ?? 'N/A') ?></td>
                    <td>
                        <a href="user_view.php?id=<?= $person['id'] ?>" class="btn btn-primary btn-sm">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($people)): ?>
                <tr>
                    <td colspan="5" class="text-center">No people found with this occupation.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="mt-3">
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>

<?php include 'footer.php'; ?>

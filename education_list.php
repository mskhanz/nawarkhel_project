<?php
require_once __DIR__ . '/db.php';
require_role(['admin','editor','viewer']);
$page_title = 'Education Levels List';
include 'header.php';

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$education_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$education_name = '';
$people = [];

// If education_id is provided, show people with that education level
if ($education_id > 0) {
    try {
        // Get education level name
        $stmt = $pdo->prepare("SELECT name FROM education_levels WHERE id = ?");
        $stmt->execute([$education_id]);
        $education_name = $stmt->fetchColumn();

        // Build query with optional search
        $query = "
            SELECT 
              p.*,
              GROUP_CONCAT(DISTINCT el.name ORDER BY el.name SEPARATOR ', ') AS education_levels,
              GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') AS specializations,
              GROUP_CONCAT(DISTINCT o.`name` ORDER BY o.name SEPARATOR ', ') AS occupations,
              op.`other_text`
            FROM persons p
            LEFT JOIN person_education pe ON p.id = pe.person_id
            LEFT JOIN education_levels el ON pe.education_level_id = el.id
            LEFT JOIN person_specialization sp ON p.id = sp.person_id
            LEFT JOIN specializations s ON s.id = sp.specialization_id
            LEFT JOIN `person_occupations` op ON p.id = op.person_id
            LEFT JOIN occupations o ON o.id = op.`occupation_id`
            WHERE el.id = ?
        ";
        
        $params = [$education_id];
        
        if (!empty($search)) {
            $query .= " AND (p.full_name LIKE ? OR p.contact_no LIKE ? OR p.current_address LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        $query .= " GROUP BY p.id ORDER BY p.full_name";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $people = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $people = [];
    }
}
?>

<div class="card p-3 shadow-sm">
    <?php if ($education_id > 0): ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">People with Education Level: <?= htmlspecialchars($education_name) ?></h4>
            <a href="education_list.php" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left me-2"></i>Back to All Education Levels
            </a>
        </div>

        <!-- Search Box -->
        <div class="mb-4">
            <form method="GET" action="" class="row g-3">
                <input type="hidden" name="id" value="<?= $education_id ?>">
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
                        <a href="?id=<?= $education_id ?>" class="btn btn-sm btn-outline-secondary">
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
                        <th>Education Levels</th>
                        <th>Specializations</th>
                        <th>Occupations</th>
                        <th>Contact</th>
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
                        <td><?= htmlspecialchars($person['education_levels'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($person['specializations'] ?? 'N/A') ?></td>
                        <td>
                            <?php 
                            $occupations = $person['occupations'] ?? '';
                            $other_text = $person['other_text'] ?? '';
                            
                            if (!empty($occupations) && !empty($other_text)) {
                                echo htmlspecialchars($occupations . ', ' . $other_text);
                            } elseif (!empty($occupations)) {
                                echo htmlspecialchars($occupations);
                            } elseif (!empty($other_text)) {
                                echo htmlspecialchars($other_text);
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </td>
                        <td><?= htmlspecialchars($person['contact_no'] ?? 'N/A') ?></td>
                        <td>
                            <a href="user_view.php?id=<?= $person['id'] ?>" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($people)): ?>
                    <tr>
                        <td colspan="7" class="text-center">
                            <?= !empty($search) ? 'No results found for your search.' : 'No people found with this education level.' ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <!-- Show all education levels when no ID is provided -->
        <h4 class="mb-4">All Education Levels</h4>
        
        <?php
        try {
            $stmt = $pdo->query("
                SELECT e.id, e.name, COUNT(p.id) AS total
                FROM education_levels e
                LEFT JOIN person_education pe ON pe.education_level_id = e.id
                LEFT JOIN persons p ON p.id = pe.person_id
                GROUP BY e.id, e.name
                ORDER BY e.id
            ");
            $educations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $educations = [];
        }
        ?>
        
        <div class="row g-3">
            <?php foreach ($educations as $edu): ?>
                <div class="col-md-4">
                    <a href="education_list.php?id=<?= $edu['id'] ?>" class="text-decoration-none">
                        <div class="card h-100 hover-shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title mb-1"><?= htmlspecialchars($edu['name']) ?></h5>
                                        <p class="text-muted mb-0"><?= $edu['total'] ?> people</p>
                                    </div>
                                    <div class="text-primary">
                                        <i class="bi bi-mortarboard-fill fs-3"></i>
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

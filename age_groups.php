<?php
require_once __DIR__ . '/db.php';
require_role(['admin','editor','viewer']);
$page_title = 'Age Groups List';
include 'header.php';

$age_range = isset($_GET['range']) ? $_GET['range'] : '';
$people = [];

// If age_range is provided, show people in that range
if (!empty($age_range)) {
    try {
        // Build query based on age range
        $query = "
            SELECT p.id, p.full_name, p.contact_no, p.current_address, p.photo_path, p.dob,
                   FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) AS age
            FROM persons p 
            WHERE p.dob IS NOT NULL
        ";
        
        // Add WHERE condition based on age range
        switch($age_range) {
            case '16–25':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 15 AND 25";
                break;
            case '26–35':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 26 AND 35";
                break;
            case '36–45':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 36 AND 45";
                break;
            case '46–55':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 46 AND 55";
                break;
            case '56–65':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 56 AND 65";
                break;
            case '66–75':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 66 AND 75";
                break;
            case '76–85':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 76 AND 85";
                break;
            case '86–95':
                $query .= " AND FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) BETWEEN 86 AND 95";
                break;
            case 'Other':
                $query .= " AND (FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) < 15 OR FLOOR(DATEDIFF(CURDATE(), p.dob) / 365) > 95)";
                break;
            default:
                $age_range = 'Unknown';
        }
        
        $query .= " ORDER BY p.full_name";
        
        $stmt = $pdo->query($query);
        $people = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $people = [];
    }
}
?>

<div class="card p-3 shadow-sm">
    <?php if (!empty($age_range)): ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">People in Age Range: <?= htmlspecialchars($age_range) ?> years</h4>
            <a href="age_groups.php" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left me-2"></i>Back to All Age Ranges
            </a>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Full Name</th>
                        <th>Age</th>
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
                                     alt="Profile Photo" 
                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                            <?php else: ?>
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                     style="width: 50px; height: 50px;">
                                    <i class="bi bi-person"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($person['full_name']) ?></td>
                        <td><?= htmlspecialchars($person['age']) ?> years</td>
                        <td><?= htmlspecialchars($person['contact_no'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($person['current_address'] ?? 'N/A') ?></td>
                        <td>
                            <a href="user_view.php?id=<?= $person['id'] ?>" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($people)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No people found in this age range.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <!-- Show all age ranges when no range is provided -->
        <h4 class="mb-4">All Age Ranges</h4>
        
        <?php
        try {
            $stmt = $pdo->query("
                SELECT
                  CASE
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 15 AND 25 THEN '16–25'    
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 26 AND 35 THEN '26–35'
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 36 AND 45 THEN '36–45'
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 46 AND 55 THEN '46–55'
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 56 AND 65 THEN '56–65'
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 66 AND 75 THEN '66–75'
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 76 AND 85 THEN '76–85'
                    WHEN FLOOR(DATEDIFF(CURDATE(), dob) / 365) BETWEEN 86 AND 95 THEN '86–95'
                    ELSE 'Other'
                  END AS age_range,
                  COUNT(*) AS total_members
                FROM persons
                WHERE dob IS NOT NULL
                GROUP BY age_range
                ORDER BY MIN(FLOOR(DATEDIFF(CURDATE(), dob) / 365))
            ");
            $age_ranges = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $age_ranges = [];
        }
        ?>
        
        <div class="row g-3">
            <?php foreach ($age_ranges as $range): ?>
                <div class="col-md-3">
                    <a href="age_groups.php?range=<?= urlencode($range['age_range']) ?>" class="text-decoration-none">
                        <div class="card h-100 hover-shadow">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <i class="bi bi-people-fill fs-1" style="color: #805AD5;"></i>
                                </div>
                                <h4 class="card-title mb-2" style="color: #805AD5;"><?= htmlspecialchars($range['age_range']) ?></h4>
                                <p class="text-muted mb-0"><?= $range['total_members'] ?> people</p>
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

<?php

// Error reporting - set to 0 for production, E_ALL for development

error_reporting(0);

ini_set('display_errors', 0);



require_once __DIR__ . '/db.php';

require_permission('reports.view');

$page_title = 'Marital Status Report';

include 'header.php';



// Get marital status filter

$maritalStatus = isset($_GET['status']) ? trim($_GET['status']) : '';

$validStatuses = ['Married', 'Single', 'Widower'];



// Get village filter (optional)

$villageId = isset($_GET['village']) ? (int)$_GET['village'] : 0;



// Get villages for filter dropdown

$villages = [];

try {

    $villages = $pdo->query("SELECT id, name FROM villages ORDER BY name")->fetchAll();

} catch (Exception $e) {

    $villages = [];

}



// Fetch records based on filters

$rows = [];

$totalCount = 0;

$errorMessage = '';

try {

    $query = "

        SELECT 

            p.*,

            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS Father,

            MAX(CASE WHEN rv.relation = '3rd Generation  (Grandfather)' THEN rv.name END) AS GrandFather,

            v.name AS village

        FROM persons p

        LEFT JOIN villages v ON p.village_id = v.id

        LEFT JOIN relatives rv ON rv.person_id = p.id

    ";

    

    $params = [];

    $whereConditions = [];

    

    // Filter by marital status

    if (!empty($maritalStatus) && in_array($maritalStatus, $validStatuses)) {

        $whereConditions[] = "p.marital_status = ?";

        $params[] = $maritalStatus;

    }

    

    // Filter by village

    if ($villageId > 0) {

        $whereConditions[] = "p.village_id = ?";

        $params[] = $villageId;

    }

    

    // Add WHERE clause if there are conditions

    if (!empty($whereConditions)) {

        $query .= " WHERE " . implode(" AND ", $whereConditions);

    }

    

    $query .= " GROUP BY p.id ORDER BY p.full_name";

    

    $stmt = $pdo->prepare($query);

    $stmt->execute($params);

    $rows = $stmt->fetchAll();

    $totalCount = count($rows);

} catch (Exception $e) {

    $rows = [];

    $errorMessage = "Database Error: " . $e->getMessage();

    error_log("Error in marital_status_report.php: " . $e->getMessage());

}

?>



<style>

    .filter-card {

        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);

        color: white;

        border-radius: 10px;

        padding: 1.5rem;

        margin-bottom: 1.5rem;

        box-shadow: 0 4px 15px rgba(0,0,0,0.1);

    }

    .filter-card .form-label {

        color: white;

        font-weight: 500;

    }

    .stats-card {

        background: white;

        border-radius: 10px;

        padding: 1rem;

        margin-bottom: 1rem;

        box-shadow: 0 2px 8px rgba(0,0,0,0.08);

        border-left: 4px solid #667eea;

    }

    .table-container {

        background: white;

        border-radius: 10px;

        padding: 1.5rem;

        box-shadow: 0 2px 8px rgba(0,0,0,0.08);

    }

    .badge-status {

        padding: 0.5rem 1rem;

        border-radius: 20px;

        font-weight: 500;

    }

    .badge-married { background-color: #10b981; color: white; }

    .badge-single { background-color: #3b82f6; color: white; }

    .badge-widower { background-color: #6b7280; color: white; }

</style>



<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="mb-0">

            <i class="bi bi-heart-fill me-2"></i>Marital Status Report

        </h2>

        <a href="dashboard.php" class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard

        </a>

    </div>



    <?php if (!empty($errorMessage)): ?>

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <i class="bi bi-exclamation-triangle-fill me-2"></i>

            <strong>Error:</strong> <?= htmlspecialchars($errorMessage) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>

        </div>

    <?php endif; ?>



    <!-- Filter Form -->

    <div class="filter-card">

        <form method="get" action="marital_status_report.php" class="row g-3">

            <div class="col-md-4">

                <label class="form-label">

                    <i class="bi bi-filter me-1"></i>Marital Status

                </label>

                <select name="status" class="form-select" onchange="this.form.submit()">

                    <option value="">All Statuses</option>

                    <option value="Married" <?= $maritalStatus === 'Married' ? 'selected' : '' ?>>Married</option>

                    <option value="Single" <?= $maritalStatus === 'Single' ? 'selected' : '' ?>>Single</option>

                    <option value="Widower" <?= $maritalStatus === 'Widower' ? 'selected' : '' ?>>Widower</option>

                </select>

            </div>

            <div class="col-md-4">

                <label class="form-label">

                    <i class="bi bi-geo-alt me-1"></i>Village

                </label>

                <select name="village" class="form-select" onchange="this.form.submit()">

                    <option value="0">All Villages</option>

                    <?php foreach ($villages as $v): ?>

                        <option value="<?= $v['id'] ?>" <?= $villageId == $v['id'] ? 'selected' : '' ?>>

                            <?= htmlspecialchars($v['name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-4 d-flex align-items-end">

                <button type="submit" class="btn btn-light me-2">

                    <i class="bi bi-search me-1"></i>Search

                </button>

                <a href="marital_status_report.php" class="btn btn-outline-light">

                    <i class="bi bi-x-circle me-1"></i>Clear

                </a>

            </div>

        </form>

    </div>



    <!-- Statistics Card -->

    <div class="stats-card">

        <div class="d-flex justify-content-between align-items-center">

            <div>

                <h5 class="mb-1">

                    <?php if (!empty($maritalStatus)): ?>

                        <span class="badge-status badge-<?= strtolower($maritalStatus) ?>">

                            <?= htmlspecialchars($maritalStatus) ?>

                        </span>

                    <?php else: ?>

                        <span class="badge bg-secondary">All Statuses</span>

                    <?php endif; ?>

                    <?php if ($villageId > 0): ?>

                        <span class="badge bg-info ms-2">

                            <?php 

                                $selectedVillage = array_filter($villages, function($v) use ($villageId) {

                                    return $v['id'] == $villageId;

                                });

                                if (!empty($selectedVillage)) {

                                    echo htmlspecialchars(reset($selectedVillage)['name']);

                                }

                            ?>

                        </span>

                    <?php endif; ?>

                </h5>

                <p class="text-muted mb-0">Showing filtered results</p>

            </div>

            <div class="text-end">

                <div class="d-flex align-items-center justify-content-end gap-2 mb-2">

                    <h3 class="mb-0 text-primary"><?= number_format($totalCount) ?></h3>

                    <?php if ($totalCount > 0): ?>

                        <a href="marital_status_report_pdf.php?status=<?= urlencode($maritalStatus) ?>&village=<?= $villageId ?>" 

                           class="btn btn-success btn-sm" 

                           target="_blank"

                           title="Download PDF Report">

                            <i class="bi bi-file-pdf me-1"></i>PDF

                        </a>

                    <?php endif; ?>

                </div>

                <p class="text-muted mb-0">Total Records</p>

            </div>

        </div>

    </div>



    <!-- Results Table -->

    <div class="table-container">

        <?php if (!empty($rows)): ?>

            <div class="table-responsive">

                <table class="table table-hover">

                    <thead class="table-light">

                        <tr>

                            <th>#</th>

                            <th>Photo</th>

                            <th>Name</th>

                            <th>Father</th>

                            <th>Grandfather</th>

                            <th>Age</th>

                            <th>Village</th>

                            <th>Contact</th>

                            <th>Marital Status</th>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($rows as $index => $row): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>

                                    <?php if ($row['photo_path']): ?>

                                        <img src="<?= htmlspecialchars($row['photo_path']) ?>" 

                                             alt="Photo" 

                                             style="width: 40px; height: 50px; object-fit: cover; border-radius: 5px;">

                                    <?php else: ?>

                                        <div style="width: 40px; height: 50px; background: #e5e7eb; border-radius: 5px; display: flex; align-items: center; justify-content: center;">

                                            <i class="bi bi-person"></i>

                                        </div>

                                    <?php endif; ?>

                                </td>

                                <td><?= htmlspecialchars($row['full_name']) ?></td>

                                <td><?= htmlspecialchars($row['Father'] ?? 'N/A') ?></td>

                                <td><?= htmlspecialchars($row['GrandFather'] ?? 'N/A') ?></td>

                                <td>

                                    <?php 

                                    if (!empty($row['dob'])) {

                                        $dob = new DateTime($row['dob']);

                                        $today = new DateTime();

                                        $age = $today->diff($dob)->y;

                                        echo $age . ' years';

                                    } else {

                                        echo 'N/A';

                                    }

                                    ?>

                                </td>

                                <td><?= htmlspecialchars($row['village'] ?? 'N/A') ?></td>

                                <td><?= htmlspecialchars($row['contact_no']) ?></td>

                                <td>

                                    <span class="badge-status badge-<?= strtolower($row['marital_status']) ?>">

                                        <?= htmlspecialchars($row['marital_status']) ?>

                                    </span>

                                </td>

                                <td>

                                    <a href="user_view.php?id=<?= $row['id'] ?>" 

                                       class="btn btn-sm btn-primary" 

                                       title="View Details">

                                        <i class="bi bi-eye"></i>

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="text-center py-5">

                <i class="bi bi-inbox" style="font-size: 3rem; color: #9ca3af;"></i>

                <p class="text-muted mt-3">No records found matching the selected criteria.</p>

                <a href="marital_status_report.php" class="btn btn-outline-primary">Clear Filters</a>

            </div>

        <?php endif; ?>

    </div>

</div>



<?php include 'footer.php'; ?>


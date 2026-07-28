<?php
/**
 * OPD Patients List
 */

$page_title = "OPD Patients";
require_once __DIR__ . '/header.php';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Search
$search = trim($_GET['search'] ?? '');
$dateFilter = $_GET['date'] ?? '';

// Build query
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (name LIKE ? OR patient_number LIKE ? OR cnic LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($dateFilter) {
    $where .= " AND DATE(created_at) = ?";
    $params[] = $dateFilter;
}

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM opd_patients {$where}");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Get patients
$sql = "SELECT * FROM opd_patients {$where} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0"><i class="bi bi-people me-2"></i>OPD Patients</h4>
        <a href="opd_register.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> New Patient
        </a>
    </div>

    <!-- Search/Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-12 col-md-5">
                    <input type="text" class="form-control" name="search" 
                           placeholder="Search by name, patient number, or CNIC..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <input type="date" class="form-control" name="date" 
                           value="<?= htmlspecialchars($dateFilter) ?>">
                </div>
                <div class="col-6 col-md-4">
                    <button type="submit" class="btn btn-outline-primary me-2">
                        <i class="bi bi-search"></i> Search
                    </button>
                    <a href="opd_list.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Results -->
    <div class="card">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <span>Total: <strong><?= $totalRecords ?></strong> patients</span>
            <?php if ($dateFilter): ?>
                <span class="badge bg-info">Date: <?= date('d M Y', strtotime($dateFilter)) ?></span>
            <?php endif; ?>
        </div>
        
        <?php if (empty($patients)): ?>
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                <p class="text-muted mt-3">No patients found.</p>
                <a href="opd_register.php" class="btn btn-primary">Register First Patient</a>
            </div>
        <?php else: ?>
            <!-- Mobile view (cards) -->
            <div class="d-md-none">
                <?php foreach ($patients as $p): ?>
                <div class="border-bottom p-3">
                    <div class="d-flex align-items-start">
                        <?php if ($p['patient_image']): ?>
                        <div class="me-3 flex-shrink-0">
                            <a href="<?= htmlspecialchars($p['patient_image']) ?>" target="_blank" title="Click to view patient image">
                                <img src="<?= htmlspecialchars($p['patient_image']) ?>" 
                                     alt="Patient" class="rounded clickable-img" style="width: 50px; height: 50px; object-fit: cover;">
                            </a>
                        </div>
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <span class="badge bg-primary mb-1"><?= htmlspecialchars($p['patient_number']) ?></span>
                            <h6 class="mb-1"><?= htmlspecialchars($p['name']) ?></h6>
                            <?php if ($p['age']): ?>
                                <small class="text-muted d-block"><?= $p['age'] ?> years</small>
                            <?php endif; ?>
                            <?php if ($p['cnic']): ?>
                                <small class="text-muted d-block">
                                    CNIC: <?= htmlspecialchars($p['cnic']) ?>
                                    <?php if ($p['cnic_image']): ?>
                                        <a href="<?= htmlspecialchars($p['cnic_image']) ?>" target="_blank" title="View CNIC image" class="ms-1">
                                            <i class="bi bi-image text-primary"></i>
                                        </a>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                            <?php if ($p['address']): ?>
                                <small class="text-muted d-block"><?= htmlspecialchars(substr($p['address'], 0, 60)) ?><?= strlen($p['address']) > 60 ? '...' : '' ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="text-end flex-shrink-0 ms-2">
                            <small class="text-muted d-block"><?= date('d M Y', strtotime($p['created_at'])) ?></small>
                            <small class="text-muted d-block"><?= date('h:i A', strtotime($p['created_at'])) ?></small>
                            <a href="opd_slip.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary mt-1">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Desktop view (table) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Photo</th>
                            <th>Patient #</th>
                            <th>Name</th>
                            <th>F/H Name</th>
                            <th>Age</th>
                            <th>CNIC</th>
                            <th>Address</th>
                            <th>Date/Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($patients as $p): ?>
                        <tr>
                            <td>
                                <?php if ($p['patient_image']): ?>
                                    <a href="<?= htmlspecialchars($p['patient_image']) ?>" target="_blank" title="Click to view patient image">
                                        <img src="<?= htmlspecialchars($p['patient_image']) ?>" 
                                             alt="Patient" class="rounded clickable-img" style="width: 40px; height: 40px; object-fit: cover;">
                                    </a>
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <i class="bi bi-person text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-primary"><?= htmlspecialchars($p['patient_number']) ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= htmlspecialchars($p['father_husband_name'] ?? '-') ?></td>
                            <td><?= $p['age'] ? $p['age'] . ' yrs' : '-' ?></td>
                            <td>
                                <?= htmlspecialchars($p['cnic'] ?? '-') ?>
                                <?php if ($p['cnic_image']): ?>
                                    <br><a href="<?= htmlspecialchars($p['cnic_image']) ?>" target="_blank" title="View CNIC image" class="text-primary">
                                        <small><i class="bi bi-image"></i> View CNIC</small>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['address']): ?>
                                    <span title="<?= htmlspecialchars($p['address']) ?>">
                                        <?= htmlspecialchars(substr($p['address'], 0, 30)) ?><?= strlen($p['address']) > 30 ? '...' : '' ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= date('d M Y', strtotime($p['created_at'])) ?><br>
                                <small class="text-muted"><?= date('h:i A', strtotime($p['created_at'])) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $p['status'] === 'Active' ? 'success' : 'secondary' ?>">
                                    <?= $p['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="opd_slip.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="View Slip">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>">
                            &laquo; Prev
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($i = $start; $i <= $end; $i++): 
                    ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&date=<?= urlencode($dateFilter) ?>">
                            Next &raquo;
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.clickable-img {
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.clickable-img:hover {
    transform: scale(1.1);
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>

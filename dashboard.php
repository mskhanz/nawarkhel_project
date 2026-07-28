<?php
require_once __DIR__ . '/db.php';
// Removed permission check - dashboard.php is now open to all authenticated users
$page_title = 'Dashboard';
include 'header.php';

// Top summary counts
$counts = [];
try { $counts['people']   = (int)$pdo->query('SELECT COUNT(*) FROM persons')->fetchColumn(); } catch (Exception $e) { $counts['people']=0; }
try { $counts['villages'] = (int)$pdo->query('SELECT COUNT(*) FROM villages')->fetchColumn(); } catch (Exception $e) { $counts['villages']=0; }
try { $counts['users']    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(); } catch (Exception $e) { $counts['users']=0; }

// Village-wise member counts
$villageDetails = [];
$villageTotals = ['married' => 0, 'single' => 0, 'total' => 0];
try {
    $stmt = $pdo->query("SELECT 
                            v.`id`,
                            v.`name`, 
                            COUNT(p.`id`) AS Total_Members,
                            SUM(CASE WHEN p.`marital_status` = 'Married' THEN 1 ELSE 0 END) AS Married_People,
                            SUM(CASE WHEN p.`marital_status` = 'Single' THEN 1 ELSE 0 END) AS Single_People
                         FROM `villages` v 
                         LEFT JOIN `persons` p ON v.`id`=p.`village_id`
                         GROUP BY v.`id`, v.`name`
                         ORDER BY v.`name`");
    $villageDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    foreach ($villageDetails as $village) {
        $villageTotals['married'] += (int)$village['Married_People'];
        $villageTotals['single'] += (int)$village['Single_People'];
        $villageTotals['total'] += (int)$village['Total_Members'];
    }
} catch (Exception $e) {}

// Education
$eduCounts = [];
$eduTotal = 0;
try {
  $stmt = $pdo->query("
    SELECT e.id, e.name, COUNT(p.id) AS total
    FROM education_levels e
    LEFT JOIN person_education pe ON pe.education_level_id = e.id
    LEFT JOIN persons p ON p.id = pe.`person_id`
        GROUP BY e.id, e.name
    ORDER BY e.id");
  $eduCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($eduCounts as $row) { $eduTotal += $row['total']; }
} catch (Exception $e) {}

// Specialization
$specCounts = [];
$specTotal = 0;
try {
  $stmt = $pdo->query("
    SELECT s.id, s.name, COUNT(ps.person_id) AS total
    FROM specializations s
    LEFT JOIN person_specialization ps ON ps.specialization_id = s.id
    GROUP BY s.id, s.name
    ORDER BY s.id
  ");
  $specCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($specCounts as $row) { $specTotal += $row['total']; }
} catch (Exception $e) {}

// Blood Groups
$bloodCounts = [];
$bloodTotal = 0;
try {
  $stmt = $pdo->query("
    SELECT blood_group, COUNT(*) AS total
    FROM persons
    WHERE blood_group IS NOT NULL AND blood_group != ''
    GROUP BY blood_group
    ORDER BY blood_group
  ");
  $bloodCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($bloodCounts as $row) { $bloodTotal += $row['total']; }
} catch (Exception $e) {}

// Occupations
$occCounts = [];
$occTotal = 0;
try {
  $stmt = $pdo->query("
    SELECT o.id, o.name, COUNT(po.person_id) AS total
    FROM occupations o
    LEFT JOIN person_occupations po ON po.occupation_id = o.id
    GROUP BY o.id, o.name
    ORDER BY o.id
  ");
  $occCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($occCounts as $row) { $occTotal += $row['total']; }
} catch (Exception $e) {}

// Children by age group
$allAgeGroups = ["0–5","6–12","13–18","19–25","26–40","40+"];
$childAgeCounts = array_fill_keys($allAgeGroups, 0);
$childTotal = 0;

try {
  $stmt = $pdo->query("SELECT age_group, COUNT(*) as total FROM children GROUP BY age_group");
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($childAgeCounts[$row['age_group']])) {
      $childAgeCounts[$row['age_group']] = (int)$row['total'];
      $childTotal += (int)$row['total'];
    }
  }
} catch (Exception $e) {}

// Members by Age Range
$ageRangeCounts = [];
$ageRangeTotal = 0;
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
  $ageRangeCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($ageRangeCounts as $row) { $ageRangeTotal += $row['total_members']; }
} catch (Exception $e) {}

// Dispute Statistics
$disputeStats = ['total' => 0, 'pending' => 0, 'resolved' => 0, 'under_hearing' => 0];
try {
  $stmt = $pdo->query("SELECT COUNT(*) FROM disputes");
  $disputeStats['total'] = $stmt->fetchColumn();
  
  $stmt = $pdo->query("SELECT COUNT(*) FROM disputes WHERE status IN ('Submitted', 'Under Review', 'Approved')");
  $disputeStats['pending'] = $stmt->fetchColumn();
  
  $stmt = $pdo->query("SELECT COUNT(*) FROM disputes WHERE status = 'Resolved'");
  $disputeStats['resolved'] = $stmt->fetchColumn();
  
  $stmt = $pdo->query("SELECT COUNT(*) FROM disputes WHERE status IN ('Jirga Scheduled', 'Under Hearing')");
  $disputeStats['under_hearing'] = $stmt->fetchColumn();
} catch (Exception $e) {}
?>

<div class="container-fluid p-4">
  <!-- Summary Stats -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="action-btn w-100" onclick="checkLoginForCard('reports.php')" style="background: linear-gradient(135deg, #5b73e8 0%, #4458b8 100%); box-shadow: 0 4px 15px rgba(91, 115, 232, 0.2); cursor: pointer;">
        <div class="p-3 text-center text-white">
          <div class="icon-wrapper mb-2">
            <i class="bi bi-people-fill fs-3"></i>
          </div>
          <div class="btn-text">
            <h3 class="h6 mb-1">Total People</h3>
            <h2 class="mb-0 fs-4 fw-bold"><?= number_format($counts['people']) ?></h2>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="action-btn w-100" onclick="checkLoginForVillages()" 
           style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%); box-shadow: 0 4px 15px rgba(76, 175, 80, 0.2); cursor: pointer;">
        <div class="p-3 text-center text-white">
          <div class="icon-wrapper mb-2">
            <i class="bi bi-houses-fill fs-3"></i>
          </div>
          <div class="btn-text">
            <h3 class="h6 mb-1">Villages</h3>
            <h2 class="mb-0 fs-4 fw-bold"><?= number_format($counts['villages']) ?></h2>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="action-btn w-100" onclick="checkLoginForCard('users_list.php')" 
         style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5253 100%); box-shadow: 0 4px 15px rgba(255, 107, 107, 0.2); cursor: pointer;">
        <div class="p-3 text-center text-white">
          <div class="icon-wrapper mb-2">
            <i class="bi bi-person-gear fs-3"></i>
          </div>
          <div class="btn-text">
            <h3 class="h6 mb-1">System Users</h3>
            <h2 class="mb-0 fs-4 fw-bold"><?= number_format($counts['users']) ?></h2>
          </div>
        </div>
      </a>
    </div>
  </div>

  <!-- Medical Information -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="d-flex align-items-center gap-2">
        <h5 class="text-muted mb-0 d-flex align-items-center">
          <span class="badge bg-white border shadow-sm p-2 me-2">🏥</span>
          Medical Information
        </h5>
        <div class="border-bottom flex-grow-1 ms-3"></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-danger bg-opacity-10 border-danger border-opacity-25 d-flex justify-content-between align-items-center">
          <h6 class="card-title mb-0">🩸 Blood Groups</h6>
          <a href="blood_group_list.php" class="badge bg-danger bg-gradient rounded-pill text-decoration-none" style="cursor: pointer;">
            <?= number_format($bloodTotal) ?>
          </a>
        </div>
        <div class="card-body p-0 collapse" id="bloodGroupsDetail">
          <ul class="list-group list-group-flush">
            <?php foreach ($bloodCounts as $row): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-medium">Type <?= htmlspecialchars($row['blood_group']) ?></span>
                <a href="blood_group_list.php?group=<?= urlencode($row['blood_group']) ?>" 
                   class="badge bg-danger bg-gradient rounded-pill text-decoration-none">
                   <?= number_format($row['total']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm btn-outline-danger w-100" 
                  data-bs-toggle="collapse" 
                  data-bs-target="#bloodGroupsDetail"
                  aria-expanded="false"
                  aria-controls="bloodGroupsDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Specialization -->
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-success bg-opacity-10 border-success border-opacity-25 d-flex justify-content-between align-items-center">
          <h6 class="card-title mb-0">🎓 Specialization Areas</h6>
          <a href="specialization_list.php" class="badge bg-success bg-gradient rounded-pill text-decoration-none" style="cursor: pointer;">
            <?= number_format($specTotal) ?>
          </a>
        </div>
        <div class="card-body p-0 collapse" id="specializationDetail">
          <ul class="list-group list-group-flush">
            <?php foreach ($specCounts as $row): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-medium"><?= htmlspecialchars($row['name']) ?></span>
                <a href="specialization_list.php?id=<?= $row['id'] ?>" 
                   class="badge bg-success bg-gradient rounded-pill text-decoration-none"
                   style="cursor: pointer;">
                   <?= number_format($row['total']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm btn-outline-success w-100" 
                  data-bs-toggle="collapse" 
                  data-bs-target="#specializationDetail"
                  aria-expanded="false"
                  aria-controls="specializationDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Dispute & Jirga Management -->
  <?php if (isset($disputeStats)): ?>
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="d-flex align-items-center gap-2">
        <h5 class="text-muted mb-0 d-flex align-items-center">
          <span class="badge bg-white border shadow-sm p-2 me-2">⚖️</span>
          Dispute & Jirga Management
        </h5>
        <div class="border-bottom flex-grow-1 ms-3"></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-warning bg-opacity-10 border-warning border-opacity-25 d-flex justify-content-between align-items-center">
          <h6 class="card-title mb-0">⚖️ Dispute Overview</h6>
          <a href="admin_disputes.php" class="badge bg-warning bg-gradient text-dark rounded-pill text-decoration-none" style="cursor: pointer;">
            <?= number_format($disputeStats['total']) ?>
          </a>
        </div>
        <div class="card-body p-0 collapse" id="disputeStatsDetail">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span class="fw-medium">📋 Pending Disputes</span>
              <a href="admin_disputes.php?status=Pending" 
                 class="badge bg-info bg-gradient text-dark rounded-pill text-decoration-none"
                 style="cursor: pointer;">
                 <?= number_format($disputeStats['pending']) ?>
              </a>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span class="fw-medium">⏳ Under Hearing</span>
              <a href="admin_disputes.php?status=Under Hearing" 
                 class="badge bg-primary bg-gradient rounded-pill text-decoration-none"
                 style="cursor: pointer;">
                 <?= number_format($disputeStats['under_hearing']) ?>
              </a>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span class="fw-medium">✅ Resolved</span>
              <a href="admin_disputes.php?status=Resolved" 
                 class="badge bg-success bg-gradient rounded-pill text-decoration-none"
                 style="cursor: pointer;">
                 <?= number_format($disputeStats['resolved']) ?>
              </a>
            </li>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm btn-outline-warning w-100" 
                  data-bs-toggle="collapse" 
                  data-bs-target="#disputeStatsDetail"
                  aria-expanded="false"
                  aria-controls="disputeStatsDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Demographics -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="d-flex align-items-center gap-2">
        <h5 class="text-muted mb-0 d-flex align-items-center">
          <span class="badge bg-white border shadow-sm p-2 me-2">📊</span>
          Demographics
        </h5>
        <div class="border-bottom flex-grow-1 ms-3"></div>
      </div>
    </div>
    <!-- Education -->
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-primary bg-opacity-10 border-primary border-opacity-25 d-flex justify-content-between align-items-center">
          <h6 class="card-title mb-0">📚 Education Levels</h6>
          <a href="education_list.php" class="badge bg-primary bg-gradient rounded-pill text-decoration-none" style="cursor: pointer;">
            <?= number_format($eduTotal) ?>
          </a>
        </div>
        <div class="card-body p-0 collapse" id="educationDetail">
          <ul class="list-group list-group-flush">
            <?php foreach ($eduCounts as $row): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-medium"><?= htmlspecialchars($row['name']) ?></span>
                <a href="education_list.php?id=<?= $row['id'] ?>" 
                   class="badge bg-primary bg-gradient rounded-pill text-decoration-none"
                   style="cursor: pointer;">
                   <?= number_format($row['total']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm btn-outline-primary w-100" 
                  data-bs-toggle="collapse" 
                  data-bs-target="#educationDetail"
                  aria-expanded="false"
                  aria-controls="educationDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Occupations -->
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-warning bg-opacity-10 border-warning border-opacity-25 d-flex justify-content-between align-items-center">
          <h6 class="card-title mb-0">💼 Occupations</h6>
          <a href="occupations_list.php" class="badge bg-warning bg-gradient text-dark rounded-pill text-decoration-none" style="cursor: pointer;">
            <?= number_format($occTotal) ?>
          </a>
        </div>
        <div class="card-body p-0 collapse" id="occupationsDetail">
          <ul class="list-group list-group-flush">
            <?php foreach ($occCounts as $row): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-medium"><?= htmlspecialchars($row['name']) ?></span>
                <a href="occupations_list.php?id=<?= $row['id'] ?>" 
                   class="badge bg-warning bg-gradient text-dark rounded-pill text-decoration-none"
                   style="cursor: pointer;">
                   <?= number_format($row['total']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm btn-outline-warning w-100" 
                  data-bs-toggle="collapse" 
                  data-bs-target="#occupationsDetail"
                  aria-expanded="false"
                  aria-controls="occupationsDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Age Distribution -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="d-flex align-items-center gap-2">
        <h5 class="text-muted mb-0 d-flex align-items-center">
          <span class="badge bg-white border shadow-sm p-2 me-2">👶</span>
          Age Distribution
        </h5>
        <div class="border-bottom flex-grow-1 ms-3"></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-info bg-opacity-10 border-info border-opacity-25 d-flex justify-content-between align-items-center">
          <h6 class="card-title mb-0">Children by Age Group</h6>
          <span class="badge bg-info bg-gradient text-dark rounded-pill"><?= number_format($childTotal) ?></span>
        </div>
        <div class="card-body p-0 collapse" id="ageGroupDetail">
          <ul class="list-group list-group-flush">
            <?php foreach ($childAgeCounts as $age => $total): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span class="fw-medium"><?= htmlspecialchars($age) ?> years</span>
                <span class="badge bg-info bg-gradient text-dark rounded-pill"><?= number_format($total) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm btn-outline-info w-100" 
                  data-bs-toggle="collapse" 
                  data-bs-target="#ageGroupDetail"
                  aria-expanded="false"
                  aria-controls="ageGroupDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Members by Age Range -->
    <div class="col-md-6">
      <div class="card h-100 shadow-sm hover-shadow border-0">
        <div class="card-header bg-purple bg-opacity-10 border-purple border-opacity-25 d-flex justify-content-between align-items-center" style="background-color: rgba(128, 90, 213, 0.1) !important; border-color: rgba(128, 90, 213, 0.25) !important;">
          <h6 class="card-title mb-0">👥 People by Age Range</h6>
          <a href="age_groups.php" class="badge bg-gradient rounded-pill text-decoration-none" style="background-color: #805AD5 !important; cursor: pointer;">
            <?= number_format($ageRangeTotal) ?>
          </a>
        </div>
        <div class="card-body p-0 collapse" id="ageRangeDetail">
          <ul class="list-group list-group-flush">
            <?php if (!empty($ageRangeCounts)): ?>
              <?php foreach ($ageRangeCounts as $row): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <span class="fw-medium"><?= htmlspecialchars($row['age_range']) ?> years</span>
                  <a href="age_groups.php?range=<?= urlencode($row['age_range']) ?>" 
                     class="badge bg-gradient rounded-pill text-decoration-none" 
                     style="background-color: #805AD5 !important;">
                     <?= number_format($row['total_members']) ?>
                  </a>
                </li>
              <?php endforeach; ?>
            <?php else: ?>
              <li class="list-group-item text-center text-muted">No data available</li>
            <?php endif; ?>
          </ul>
        </div>
        <div class="card-footer bg-transparent border-0 p-3">
          <button class="btn btn-sm w-100" 
                  style="color: #805AD5; border-color: #805AD5;"
                  data-bs-toggle="collapse" 
                  data-bs-target="#ageRangeDetail"
                  aria-expanded="false"
                  aria-controls="ageRangeDetail">
            See Details <i class="bi bi-chevron-down"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

  <!-- Action Buttons -->
  <div class="row g-4 mb-4">
    <div class="col-12">
      <div class="d-flex align-items-center gap-2">
        <h5 class="text-muted mb-0 d-flex align-items-center">
          <span class="badge bg-white border shadow-sm p-2 me-2">⚡</span>
          Quick Actions
        </h5>
        <div class="border-bottom flex-grow-1 ms-3"></div>
      </div>
    </div>
    <div class="col-12">
      <div class="card shadow-sm hover-shadow border-0">
        <div class="card-body">
          <div class="d-flex gap-3 flex-wrap">
            <a class="btn action-btn add-person-btn" href="index.php">
              <div class="btn-content">
                <div class="icon-wrapper">➕</div>
                <span class="btn-text">Add Person</span>
              </div>
            </a>
            <?php if(isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin','editor'])): ?>
              <a class="btn action-btn view-reports-btn" href="reports.php">
                <div class="btn-content">
                  <div class="icon-wrapper">📊</div>
                  <span class="btn-text">View Reports</span>
                </div>
              </a>
            <?php endif; ?>
            <?php if(isset($_SESSION['user']) && $_SESSION['user']['role']==='admin'): ?>
              <a class="btn action-btn manage-users-btn" href="users_list.php">
                <div class="btn-content">
                  <div class="icon-wrapper">👥</div>
                  <span class="btn-text">Manage Users</span>
                </div>
              </a>
            <?php endif; ?>
            
            <!-- Dispute Management Quick Actions -->
            <a class="btn action-btn" href="dispute_submit.php" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); color: white; box-shadow: 0 4px 15px rgba(243, 156, 18, 0.2);">
              <div class="btn-content">
                <div class="icon-wrapper">⚖️</div>
                <span class="btn-text">Submit Dispute</span>
              </div>
            </a>
            
            <a class="btn action-btn" href="citizen_tracking.php" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; box-shadow: 0 4px 15px rgba(52, 152, 219, 0.2);">
              <div class="btn-content">
                <div class="icon-wrapper">🔍</div>
                <span class="btn-text">Track Dispute</span>
              </div>
            </a>
            
            <?php if(isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin','editor'])): ?>
              <a class="btn action-btn" href="admin_disputes.php" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%); color: white; box-shadow: 0 4px 15px rgba(155, 89, 182, 0.2);">
                <div class="btn-content">
                  <div class="icon-wrapper">📋</div>
                  <span class="btn-text">Manage Disputes</span>
                </div>
              </a>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin','superadmin'])): ?>
              <a class="btn action-btn" href="funding_admin.php" style="background: linear-gradient(135deg, #16a085 0%, #1abc9c 100%); color: white; box-shadow: 0 4px 15px rgba(22, 160, 133, 0.2);">
                <div class="btn-content">
                  <div class="icon-wrapper">💰</div>
                  <span class="btn-text">Funding Admin</span>
                </div>
              </a>
              
              <a class="btn action-btn" href="family_tree_admin.php" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);">
                <div class="btn-content">
                  <div class="icon-wrapper">🌳</div>
                  <span class="btn-text">Family Tree</span>
                </div>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Villages Modal -->
  <div class="modal fade" id="villagesModal" tabindex="-1" aria-labelledby="villagesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="villagesModalLabel">Village-wise Total People</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover">
              <thead>
                <tr>
                  <th>Village Name</th>
                  <th class="text-end">Married </th>
                  <th class="text-end">Single</th>
                  <th class="text-end">Total People</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($villageDetails as $village): ?>
                <tr>
                  <td><?= htmlspecialchars($village['name']) ?></td>
                  <td class="text-end">
                    <a href="marital_status_report.php?status=Married&village=<?= $village['id'] ?>" 
                       class="text-decoration-none text-dark" 
                       title="View married people in <?= htmlspecialchars($village['name']) ?>">
                      <?= number_format($village['Married_People']) ?>
                    </a>
                  </td>
                  <td class="text-end">
                    <a href="marital_status_report.php?status=Single&village=<?= $village['id'] ?>" 
                       class="text-decoration-none text-dark"
                       title="View single people in <?= htmlspecialchars($village['name']) ?>">
                      <?= number_format($village['Single_People']) ?>
                    </a>
                  </td>
                  <td class="text-end">
                    <a href="marital_status_report.php?village=<?= $village['id'] ?>" 
                       class="text-decoration-none text-dark" 
                       title="View all people in <?= htmlspecialchars($village['name']) ?>">
                      <strong><?= number_format($village['Total_Members']) ?></strong>
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr class="table-primary fw-bold">
                  <td><strong>Total</strong></td>
                  <td class="text-end">
                    <a href="marital_status_report.php?status=Married" 
                       class="text-decoration-none text-dark">
                      <strong><?= number_format($villageTotals['married']) ?></strong>
                    </a>
                  </td>
                  <td class="text-end">
                    <a href="marital_status_report.php?status=Single" 
                       class="text-decoration-none text-dark">
                      <strong><?= number_format($villageTotals['single']) ?></strong>
                    </a>
                  </td>
                  <td class="text-end">
                    <a href="reports.php" 
                       class="text-decoration-none text-dark">
                      <strong><?= number_format($villageTotals['total']) ?></strong>
                    </a>
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <a href="villages_report_pdf.php" class="btn btn-success" target="_blank">
            <i class="bi bi-file-pdf"></i> Download PDF
          </a>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function checkLoginForCard(url) {
  <?php if(isset($_SESSION['user'])): ?>
    // User is logged in, redirect to the page
    window.location.href = url;
  <?php else: ?>
    // User is not logged in, redirect to login
    window.location.href = 'login.php';
  <?php endif; ?>
}

function checkLoginForVillages() {
  <?php if(isset($_SESSION['user'])): ?>
    // User is logged in, show the modal
    var villagesModal = new bootstrap.Modal(document.getElementById('villagesModal'));
    villagesModal.show();
  <?php else: ?>
    // User is not logged in, redirect to login
    window.location.href = 'login.php';
  <?php endif; ?>
}
</script>

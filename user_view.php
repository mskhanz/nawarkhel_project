<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';
require_once __DIR__ . '/ActivityLogger.php';
//require_role(['admin','editor','viewer']);
$page_title = "User View Record";
include 'header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("Invalid ID");

// Log view activity
$logger = getActivityLogger();
$logger->logActivity('view', "Viewed person record ID: $id", "/user_view.php?id=$id");

// Fetch warnings for this person
$warnings_stmt = $pdo->prepare("SELECT 
    w.id,
    w.date,
    w.severity,
    vt.title as violation_type,
    (SELECT COUNT(*) FROM actions WHERE warning_id = w.id) as reply_count
FROM warnings w
JOIN violation_types vt ON w.violation_id = vt.violation_id
WHERE w.person_id = ?
ORDER BY w.date DESC");
$warnings_stmt->execute([$id]);
$warnings = $warnings_stmt->fetchAll(PDO::FETCH_ASSOC);

// Count warnings without response
$pending_warnings = 0;
foreach ($warnings as $warning) {
    if ($warning['reply_count'] == 0) {
        $pending_warnings++;
    }
}

// Fetch person
$stmt = $pdo->prepare("SELECT 
  p.*,
  MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS Father,
  MAX(CASE WHEN rv.relation = '3rd Generation  (Grandfather)' THEN rv.name END) AS GrandFather,
  v.name AS village
FROM persons p
LEFT JOIN villages v ON p.village_id = v.id
LEFT JOIN relatives rv ON rv.person_id = p.id
WHERE p.id =?
GROUP BY p.id;");
$stmt->execute([$id]);
$person = $stmt->fetch();
if (!$person) die("Record not found");

// Fetch related info
$spouse = $pdo->prepare("SELECT * FROM spouses WHERE person_id=?");
$spouse->execute([$id]);
$spouse = $spouse->fetch();

$education = $pdo->prepare("SELECT 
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
LEFT JOIN occupations o ON o.id = op.`occupation_id`WHERE p.id =?
GROUP BY p.id;");
$education->execute([$id]);
$education = $education->fetch();

$children = $pdo->prepare("SELECT * FROM children WHERE person_id=?");
$children->execute([$id]);
$children = $children->fetchAll();

$relatives = $pdo->prepare("SELECT r.*, v.name as village_name FROM relatives r LEFT JOIN villages v ON r.village_id=v.id WHERE person_id=?");
$relatives->execute([$id]);
$relatives = $relatives->fetchAll();

$background = $pdo->prepare("SELECT * FROM family_background WHERE person_id=?");
$background->execute([$id]);
$background = $background->fetch();

$health = $pdo->prepare("SELECT * FROM health_records WHERE person_id=?");
$health->execute([$id]);
$health = $health->fetch();

$contrib = $pdo->prepare("SELECT * FROM community_contrib WHERE person_id=?");
$contrib->execute([$id]);
$contrib = $contrib->fetch();

$verify = $pdo->prepare("SELECT * FROM verifications WHERE person_id=?");
$verify->execute([$id]);
$verify = $verify->fetch();
?>

<style>
    /* Image optimization */
    img {
        image-rendering: -webkit-optimize-contrast;
        image-rendering: crisp-edges;
    }
    
    @keyframes blink {
        0%, 50%, 100% { opacity: 1; }
        25%, 75% { opacity: 0.3; }
    }
    
    .warning-alert {
        animation: blink 2s infinite;
        background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
        color: white;
        border: none;
        box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .warning-badge {
        animation: blink 1.5s infinite;
        font-size: 1.2rem;
        padding: 0.6rem 1.2rem;
        box-shadow: 0 4px 15px rgba(220, 53, 69, 0.5);
    }
    
    .warning-card {
        border-left: 5px solid #dc3545;
        background: linear-gradient(to right, rgba(220, 53, 69, 0.05), white);
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }
    
    .warning-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    
    .severity-badge {
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
    }
</style>

<?php if (count($warnings) > 0): ?>
    <!-- Warnings Section -->
    <?php if ($pending_warnings > 0): ?>
        <div class="alert warning-alert" role="alert">
            <h4 class="alert-heading">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                ⚠️ URGENT: Pending Warnings Require Response!
            </h4>
            <p class="mb-3 fs-5">
                This person has <strong><?= $pending_warnings ?></strong> warning(s) without a response.
                <br>Immediate action required to avoid further consequences.
            </p>
            <hr style="border-color: rgba(255,255,255,0.3);">
            <p class="mb-0">
                <a href="public_warnings.php?cnic=<?= htmlspecialchars($person['cnic']) ?>" 
                   class="btn btn-light btn-lg">
                    <i class="bi bi-reply-fill me-2"></i>
                    View & Respond to Warnings
                </a>
            </p>
        </div>
    <?php endif; ?>
    
    <div class="card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>
                <i class="bi bi-exclamation-octagon-fill text-danger me-2"></i>
                Warning Records
                <span class="badge bg-danger warning-badge ms-2"><?= count($warnings) ?> Total</span>
                <?php if ($pending_warnings > 0): ?>
                    <span class="badge bg-warning text-dark warning-badge ms-1">
                        <?= $pending_warnings ?> Pending Response
                    </span>
                <?php endif; ?>
            </h4>
            <a href="public_warnings.php?cnic=<?= htmlspecialchars($person['cnic']) ?>" 
               class="btn btn-danger btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>
                Public Response Portal
            </a>
        </div>
        
        <?php foreach ($warnings as $warning): ?>
            <div class="warning-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center mb-2">
                            <span class="badge bg-<?= $warning['severity'] === 'Minor' ? 'warning' : ($warning['severity'] === 'Major' ? 'warning' : 'danger') ?> severity-badge me-2">
                                <?= htmlspecialchars($warning['severity']) ?>
                            </span>
                            <span class="text-muted">
                                <i class="bi bi-calendar3 me-1"></i>
                                <?= date('F d, Y', strtotime($warning['date'])) ?>
                            </span>
                            <?php if ($warning['reply_count'] > 0): ?>
                                <span class="badge bg-success ms-2">
                                    <i class="bi bi-check-circle me-1"></i>
                                    <?= $warning['reply_count'] ?> Response(s) Submitted
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger ms-2 warning-badge">
                                    <i class="bi bi-exclamation-circle me-1"></i>
                                    No Response Yet
                                </span>
                            <?php endif; ?>
                        </div>
                        <h6 class="mb-0">
                            <i class="bi bi-flag-fill text-danger me-2"></i>
                            <?= htmlspecialchars($warning['violation_type']) ?>
                        </h6>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="warning_letter_pdf.php?id=<?= $warning['id'] ?>" 
                           class="btn btn-sm btn-outline-primary me-1" 
                           target="_blank">
                            <i class="bi bi-file-pdf me-1"></i>View Letter
                        </a>
                        <?php if ($warning['reply_count'] == 0): ?>
                            <a href="public_warnings.php?cnic=<?= htmlspecialchars($person['cnic']) ?>#warning-<?= $warning['id'] ?>" 
                               class="btn btn-sm btn-danger">
                                <i class="bi bi-reply-fill me-1"></i>Respond Now
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card p-3">
  <h4>👤 Personal Information</h4>
  <?php if ($person['photo_path']): ?>
  <img src="<?= htmlspecialchars($person['photo_path']) ?>" 
     style="width:120px; height:150px; object-fit:cover; border:1px solid #ccc; padding:2px;" 
     alt="Passport Photo" 
     class="mb-2 rounded"
     loading="lazy"
     decoding="async"
     onerror="this.src='img/Male_Avatar.jpg'; this.onerror=null;">

  <?php endif; ?>
  
  <p><b>Name:</b> <?= htmlspecialchars($person['full_name']) ?><br>
  <b>Father:</b> <?= htmlspecialchars($person['Father']) ?> | <b>Grandfather:</b> <?= htmlspecialchars($person['GrandFather']) ?><br>
  <?php if (!empty($person['dob'])) {$dob = new DateTime($person['dob']);$today = new DateTime(); $age = $today->diff($dob)->y;echo " <b>Age: </b>" . $age . " years"; }?> | <b>DOB:</b> <?= htmlspecialchars($person['dob']) ?> <br><b>Village:</b> <?= htmlspecialchars($person['village']) ?>
  <br><b>Contact:</b> <?= htmlspecialchars($person['contact_no']) ?> | <b>Email:</b> <?= htmlspecialchars($person['email']) ?></p>
</div>
<?php if ($education): ?>
<div class="card p-3 mt-3">
  <h4>🎓 Education</h4>
  <p><b>Qualification:</b> <?= htmlspecialchars($education['education_levels']) ?> | <b>Specialization Area:</b> <?= htmlspecialchars($education['specializations']) ?><br>
 <b>Occupation:</b> <?= htmlspecialchars($education['occupations']) ?>  <b></b> <?= htmlspecialchars($education['other_text']) ?></p>
  
 </div>
<?php endif; ?>
<?php if ($spouse): ?>
<div class="card p-3 mt-3">
  <h4>💍 Spouse</h4>
  <p><b>Name:</b> <?= htmlspecialchars($spouse['full_name']) ?>
  <b>Father:</b> <?= htmlspecialchars($spouse['father_name']) ?><br><?php if (!empty($spouse['marriage_date'])) {$marriage_date = new DateTime($spouse['marriage_date']);$today = new DateTime(); $age = $today->diff($marriage_date)->y;echo " <b>Married since </b>" . $age . " years <b>ago</b>"; }?> | <b>Marriage Date:</b> <?= htmlspecialchars($spouse['marriage_date']) ?>
<br><?php if (!empty($spouse['dob'])) {$dob = new DateTime($spouse['dob']);$today = new DateTime(); $age = $today->diff($dob)->y;echo " <b>Age: </b>" . $age . " years"; }?> | <b>DOB:</b> <?= htmlspecialchars($spouse['dob']) ?>

 <br> <b>Education:</b> <?= htmlspecialchars($spouse['education']) ?> <br> <b>Occupation:</b> <?= htmlspecialchars($spouse['occupation']) ?> <br><b>Village/Town of Origin:</b> <?= htmlspecialchars($spouse['sp_village']) ?></p>
</div>
<?php endif; ?>

<?php if ($children): ?>
<div class="card p-3 mt-3">
  <h4>👶 Children</h4>
  <div class="table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Name</th><th>Gender</th><th>DOB</th><th>Age Group</th><th>Education</th><th>Occupation</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($children as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['gender']) ?></td>
          <td><?= htmlspecialchars($c['dob']) ?></td>
          <td><?= htmlspecialchars($c['age_group']) ?></td>
          <td><?= htmlspecialchars($c['education']) ?></td>
          <td><?= htmlspecialchars($c['occupation']) ?></td>
          <td><?= htmlspecialchars($c['marital_status']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($relatives): ?>
<div class="card p-3 mt-3">
  <h4>🌳 Family Lineage</h4>
  <ul>
    <?php foreach($relatives as $r): ?>
      <li><b><?= htmlspecialchars($r['relation']) ?>:)</b> <?= htmlspecialchars($r['name']) ?> of <?= htmlspecialchars($person['village']) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if ($background): ?>
<div class="card p-3 mt-3">
  <h4>📜 Family Background</h4>
  <p><b>Customs:</b> <?= htmlspecialchars($background['customs']) ?></p>
  <p><b>Migration:</b> <?= htmlspecialchars($background['migration_history']) ?></p>
  <p><b>Clan/Branch:</b> <?= htmlspecialchars($background['clan_branch']) ?></p>
</div>
<?php endif; ?>

<?php if ($health): ?>
<div class="card p-3 mt-3">
  <h4>❤️ Health</h4>
  <p><b>Hereditary Diseases:</b> <?= $health['hereditary_diseases'] ? 'Yes' : 'No' ?></p>
  <p><b>Details:</b> <?= htmlspecialchars($health['disease_details']) ?></p>
  <p><b>Blood Relation Marriages:</b> <?= $health['consanguinity'] ? 'Yes' : 'No' ?></p>
  <p><b>General Health:</b> <?= htmlspecialchars($health['general_health']) ?></p>
</div>
<?php endif; ?>

<?php if ($contrib): ?>
<div class="card p-3 mt-3">
  <h4>🤝 Community Contributions</h4>
  <p><b>Jirga/Local Council:</b> <?= $contrib['jirga_participation'] ? 'Yes' : 'No' ?></p>
  <p><b>Political Affiliation:</b> <?= htmlspecialchars($contrib['political_affiliation']) ?></p>
  <p><b>Social Work:</b> <?= htmlspecialchars($contrib['social_work']) ?></p>
</div>
<?php endif; ?>

<?php if ($verify): ?>
<div class="card p-3 mt-3">
  <h4>✔️ Verification</h4>
 <!-- <p><b>Applicant Signature:</b> <?= htmlspecialchars($verify['applicant_signature']) ?></p>-->
  <p><b>Verified by:</b> <?= htmlspecialchars($verify['verified_by']) ?></p>
  <p><b>Mobile No:</b> <?= htmlspecialchars($verify['signature_stamp']) ?></p>
  <p><b>Date:</b> <?= htmlspecialchars($verify['application_date']) ?></p>
  
</div>
<?php endif; ?>

<p class="mt-4">
  <a class="btn btn-secondary" href="search.php">⬅ Back to Search</a>
  <a class="btn btn-success" href="index_update.php?id=<?= $id ?>">✏️ Edit</a>
  <a class="btn btn-primary" href="view_pdf.php?id=<?= $id ?>">📄 Download PDF</a>
</p>

<?php include 'footer.php'; ?>

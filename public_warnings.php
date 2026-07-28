<?php
// Enable error display for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';
// No role requirement - public access
$page_title = 'Warning Response Portal';
include 'header.php';

$search_cnic = isset($_GET['cnic']) ? trim($_GET['cnic']) : '';
$warnings = [];
$person_info = null;
$message = '';

// Helper function to safely escape potentially null values
// Compatible with PHP 7.3+
function safe_html($value) {
    // Use null coalescing operator (??) - available since PHP 7.0
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_reply'])) {
    try {
        $warning_id = $_POST['warning_id'];
        $reply_text = trim($_POST['reply_text']);
        
        if (empty($reply_text)) {
            $message = '<div class="alert alert-warning">Please enter your response.</div>';
        } else {
            // Insert reply as an action
            $stmt = $pdo->prepare("INSERT INTO actions 
                                  (warning_id, action_taken, action_date, remarks) 
                                  VALUES (?, ?, CURDATE(), 'Response submitted by public citizen')");
            $stmt->execute([$warning_id, $reply_text]);
            
            $message = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>Your response has been submitted successfully. The administration will review it.</div>';
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error submitting response. Please try again.</div>';
    }
}

// Search for warnings by CNIC
if (!empty($search_cnic)) {
    try {
        // Get person info including photo and contact
        $stmt = $pdo->prepare("SELECT p.*, v.name as village_name 
                              FROM persons p
                              LEFT JOIN villages v ON p.village_id = v.id
                              WHERE p.cnic = ?");
        $stmt->execute([$search_cnic]);
        $person_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($person_info) {
            // Get warnings for this person
            $stmt = $pdo->prepare("SELECT 
                                    w.id,
                                    w.date,
                                    vt.title as violation_type,
                                    w.severity,
                                    w.reason,
                                    w.description,
                                    (SELECT COUNT(*) FROM actions WHERE warning_id = w.id) as reply_count
                                  FROM warnings w
                                  JOIN violation_types vt ON w.violation_id = vt.violation_id
                                  WHERE w.person_id = ?
                                  ORDER BY w.date DESC");
            $stmt->execute([$person_info['id']]);
            $warnings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error searching records: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}
?>

<style>
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
    }
    
    .search-card {
        background: white;
        border-radius: 20px;
        padding: 2.5rem;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        margin-bottom: 2rem;
        border: 2px solid #e0e0e0;
        transition: all 0.3s ease;
    }
    
    .search-card:hover {
        box-shadow: 0 15px 50px rgba(0,0,0,0.2);
        transform: translateY(-5px);
    }
    
    .warning-card {
        background: white;
        border-radius: 20px;
        padding: 2rem;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        margin-bottom: 2rem;
        border-left: 6px solid #6c757d;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .warning-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.5) 100%);
        pointer-events: none;
    }
    
    .warning-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 45px rgba(0,0,0,0.18);
    }
    
    .warning-card.minor {
        border-left-color: #ffc107;
        background: linear-gradient(to right, rgba(255, 193, 7, 0.05), white);
    }
    
    .warning-card.major {
        border-left-color: #ff9800;
        background: linear-gradient(to right, rgba(255, 152, 0, 0.05), white);
    }
    
    .warning-card.final {
        border-left-color: #dc3545;
        background: linear-gradient(to right, rgba(220, 53, 69, 0.05), white);
    }
    
    .person-info-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 20px;
        padding: 2.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        position: relative;
        overflow: hidden;
    }
    
    .person-info-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: pulse 15s ease-in-out infinite;
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); opacity: 0.5; }
        50% { transform: scale(1.1); opacity: 0.8; }
    }
    
    .person-photo {
        width: 150px;
        height: 180px;
        object-fit: cover;
        border-radius: 15px;
        border: 5px solid white;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        transition: all 0.3s ease;
    }
    
    .person-photo:hover {
        transform: scale(1.05);
        box-shadow: 0 15px 40px rgba(0,0,0,0.4);
    }
    
    .contact-badge {
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(10px);
        border-radius: 50px;
        padding: 0.75rem 1.5rem;
        display: inline-flex;
        align-items: center;
        margin: 0.5rem;
        border: 1px solid rgba(255,255,255,0.3);
        transition: all 0.3s ease;
    }
    
    .contact-badge:hover {
        background: rgba(255,255,255,0.3);
        transform: translateY(-2px);
    }
    
    .contact-badge i {
        font-size: 1.5rem;
        margin-right: 0.75rem;
    }
    
    .reply-section {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 15px;
        padding: 1.5rem;
        margin-top: 1rem;
        border: 2px dashed #dee2e6;
    }
    
    .no-warnings {
        text-align: center;
        padding: 4rem;
        color: #6c757d;
        background: white;
        border-radius: 20px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.1);
    }
    
    .info-banner {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 20px;
        padding: 3rem;
        margin-bottom: 2rem;
        text-align: center;
        box-shadow: 0 15px 50px rgba(102, 126, 234, 0.3);
        position: relative;
        overflow: hidden;
    }
    
    .info-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        animation: shine 3s infinite;
    }
    
    @keyframes shine {
        0% { left: -100%; }
        100% { left: 200%; }
    }
    
    .severity-badge {
        font-size: 1rem;
        padding: 0.5rem 1rem;
        border-radius: 25px;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }
    
    .instruction-card {
        border: none;
        border-radius: 20px;
        transition: all 0.3s ease;
        background: white;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    
    .instruction-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    }
    
    .instruction-card .card-body {
        padding: 2.5rem;
    }
    
    .instruction-card i {
        font-size: 4rem;
        margin-bottom: 1rem;
    }
    
    .stats-box {
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(10px);
        border-radius: 15px;
        padding: 1.5rem;
        text-align: center;
        border: 2px solid rgba(255,255,255,0.3);
    }
    
    .stats-number {
        font-size: 3.5rem;
        font-weight: 700;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
    }
    
    .btn-animated {
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .btn-animated::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255,255,255,0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }
    
    .btn-animated:hover::before {
        width: 300px;
        height: 300px;
    }
    
    .btn-animated:hover {
        transform: scale(1.05);
        box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
</style>

<div class="container-fluid p-4">
    <!-- Info Banner -->
    <div class="info-banner">
        <h2 class="mb-3">
            <i class="bi bi-megaphone-fill me-2"></i>Warning Response Portal
        </h2>
        <p class="mb-0 fs-5">
            Search for warnings issued against your CNIC and submit your response
        </p>
    </div>

    <?php echo $message; ?>

    <!-- Search Card -->
    <div class="search-card">
        <h4 class="mb-4">
            <i class="bi bi-search text-primary me-2"></i>Search by CNIC Number
        </h4>
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label for="cnic" class="form-label fw-bold">Enter Your CNIC Number</label>
                <input type="text" 
                       class="form-control form-control-lg" 
                       id="cnic" 
                       name="cnic" 
                       placeholder="XXXXX-XXXXXXX-X" 
                       value="<?= htmlspecialchars($search_cnic) ?>"
                       pattern="[0-9]{5}-[0-9]{7}-[0-9]{1}"
                       maxlength="15"
                       required>
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>Format: 12345-1234567-1
                </small>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary btn-lg w-100 btn-animated">
                    <i class="bi bi-search me-2"></i>Search Warnings
                </button>
            </div>
        </form>
    </div>

    <?php if (!empty($search_cnic)): ?>
        <?php if ($person_info): ?>
            <!-- Person Info Card -->
            <div class="person-info-card">
                <div class="row align-items-center">
                    <!-- Photo Column -->
                    <div class="col-md-2 text-center mb-3 mb-md-0">
                        <?php if (!empty($person_info['photo_path']) && file_exists($person_info['photo_path'])): ?>
                            <img src="<?= htmlspecialchars($person_info['photo_path']) ?>" 
                                 alt="Photo" 
                                 class="person-photo">
                        <?php else: ?>
                            <div class="person-photo d-flex align-items-center justify-content-center bg-white text-primary">
                                <i class="bi bi-person-circle" style="font-size: 5rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Info Column -->
                    <div class="col-md-7">
                        <h3 class="mb-3" style="text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
                            <i class="bi bi-person-badge-fill me-2"></i>
                            <?= safe_html($person_info['full_name']) ?>
                        </h3>
                        
                        <div class="row g-2">
                            <div class="col-md-6">
                                <p class="mb-2 fs-6">
                                    <i class="bi bi-person me-2"></i>
                                    <strong>Father:</strong> <?= safe_html($person_info['father_name']) ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2 fs-6">
                                    <i class="bi bi-card-text me-2"></i>
                                    <strong>CNIC:</strong> <?= safe_html($person_info['cnic']) ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2 fs-6">
                                    <i class="bi bi-geo-alt-fill me-2"></i>
                                    <strong>Village:</strong> <?= safe_html($person_info['village_name']) ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2 fs-6">
                                    <i class="bi bi-house-fill me-2"></i>
                                    <strong>Address:</strong> <?= safe_html($person_info['current_address']) ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Contact Badges -->
                        <div class="mt-3">
                            <?php if (!empty($person_info['contact_no'])): ?>
                                <span class="contact-badge">
                                    <i class="bi bi-telephone-fill"></i>
                                    <?= safe_html($person_info['contact_no']) ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($person_info['email'])): ?>
                                <span class="contact-badge">
                                    <i class="bi bi-envelope-fill"></i>
                                    <?= safe_html($person_info['email']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Stats Column -->
                    <div class="col-md-3">
                        <div class="stats-box">
                            <div class="stats-number"><?= count($warnings) ?></div>
                            <div class="fs-5 fw-bold">Warning(s)</div>
                            <div class="mt-2">
                                <i class="bi bi-exclamation-triangle-fill" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (count($warnings) > 0): ?>
                <h4 class="mb-3">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>
                    Your Warnings
                </h4>
                
                <?php foreach ($warnings as $warning): ?>
                    <?php
                    $severity_class = strtolower(str_replace(' ', '-', $warning['severity']));
                    $severity_badge_class = $warning['severity'] === 'Minor' ? 'warning' : 
                                           ($warning['severity'] === 'Major' ? 'warning' : 'danger');
                    $severity_icon = $warning['severity'] === 'Minor' ? 'exclamation-circle' : 
                                    ($warning['severity'] === 'Major' ? 'exclamation-triangle' : 'exclamation-octagon');
                    ?>
                    <div class="warning-card <?= $severity_class ?>">
                        <div class="row">
                            <div class="col-md-9">
                                <div class="d-flex align-items-center mb-3 flex-wrap">
                                    <span class="badge bg-<?= $severity_badge_class ?> severity-badge me-2 mb-2">
                                        <i class="bi bi-<?= $severity_icon ?> me-1"></i>
                                        <?= safe_html($warning['severity']) ?> Warning
                                    </span>
                                    <span class="badge bg-secondary me-2 mb-2" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                        <i class="bi bi-calendar3 me-1"></i>
                                        <?= date('F d, Y', strtotime($warning['date'])) ?>
                                    </span>
                                    <?php if ($warning['reply_count'] > 0): ?>
                                        <span class="badge bg-info mb-2" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                            <i class="bi bi-chat-left-text me-1"></i>
                                            <?= $warning['reply_count'] ?> Response(s)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <h5 class="mb-3" style="color: #2c3e50;">
                                    <i class="bi bi-flag-fill text-danger me-2"></i>
                                    <?= safe_html($warning['violation_type']) ?>
                                </h5>
                                
                                <div class="mb-3 p-3" style="background: rgba(0,0,0,0.03); border-radius: 10px;">
                                    <strong style="color: #2c3e50;">
                                        <i class="bi bi-info-circle me-1"></i>Reason:
                                    </strong>
                                    <p class="mt-2 mb-0" style="line-height: 1.8;">
                                        <?= nl2br(safe_html($warning['reason'])) ?>
                                    </p>
                                </div>

                                <?php if (!empty($warning['description'])): ?>
                                <div class="mb-3 p-3" style="background: rgba(0,0,0,0.03); border-radius: 10px;">
                                    <strong style="color: #2c3e50;">
                                        <i class="bi bi-file-text me-1"></i>Additional Details:
                                    </strong>
                                    <p class="mt-2 mb-0" style="line-height: 1.8;">
                                        <?= nl2br(safe_html($warning['description'])) ?>
                                    </p>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-3">
                                <button type="button" 
                                        class="btn btn-primary w-100 mb-2 btn-animated" 
                                        onclick="toggleReply(<?= $warning['id'] ?>)"
                                        style="font-weight: 600;">
                                    <i class="bi bi-reply-fill me-2"></i>Submit Response
                                </button>
                                
                                <a href="user_view.php?id=<?= $person_info['id'] ?>" 
                                   class="btn btn-outline-info w-100 btn-animated">
                                    <i class="bi bi-eye-fill me-2"></i>View Full Profile
                                </a>
                                
                                <div id="reply-section-<?= $warning['id'] ?>" class="reply-section mt-3" style="display: none;">
                                    <form method="POST">
                                        <input type="hidden" name="warning_id" value="<?= $warning['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">
                                                <i class="bi bi-chat-square-text me-1"></i>Your Response:
                                            </label>
                                            <textarea class="form-control" 
                                                      name="reply_text" 
                                                      rows="5" 
                                                      placeholder="Explain your side of the story or acknowledge the warning..."
                                                      required></textarea>
                                        </div>
                                        <button type="submit" name="submit_reply" class="btn btn-success w-100 btn-animated">
                                            <i class="bi bi-send-fill me-2"></i>Submit Response
                                        </button>
                                        <button type="button" 
                                                class="btn btn-outline-secondary w-100 mt-2" 
                                                onclick="toggleReply(<?= $warning['id'] ?>)">
                                            <i class="bi bi-x-circle me-2"></i>Cancel
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-warnings">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    <h3 class="mt-3 text-success">Great News!</h3>
                    <p class="text-muted fs-5">No warnings have been issued against this CNIC.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-warnings">
                <i class="bi bi-search" style="font-size: 4rem;"></i>
                <h3 class="mt-3">No Records Found</h3>
                <p class="text-muted fs-5">
                    The CNIC number you entered was not found in our system.<br>
                    Please verify and try again.
                </p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Instructions Card -->
    <?php if (empty($search_cnic)): ?>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="instruction-card h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-1-circle-fill text-primary"></i>
                        <h5 class="mt-3 fw-bold">Enter Your CNIC</h5>
                        <p class="text-muted">Type your CNIC number in the correct format (XXXXX-XXXXXXX-X)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="instruction-card h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-2-circle-fill text-success"></i>
                        <h5 class="mt-3 fw-bold">View Warnings</h5>
                        <p class="text-muted">See all warnings issued against your CNIC with complete details</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="instruction-card h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-3-circle-fill text-info"></i>
                        <h5 class="mt-3 fw-bold">Submit Response</h5>
                        <p class="text-muted">Reply to warnings and explain your situation to the administration</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleReply(warningId) {
    const replySection = document.getElementById('reply-section-' + warningId);
    if (replySection.style.display === 'none') {
        replySection.style.display = 'block';
    } else {
        replySection.style.display = 'none';
    }
}

// Auto-format CNIC input
document.getElementById('cnic').addEventListener('input', function(e) {
    let value = e.target.value.replace(/[^0-9]/g, '');
    
    if (value.length > 5) {
        value = value.substr(0, 5) + '-' + value.substr(5);
    }
    if (value.length > 13) {
        value = value.substr(0, 13) + '-' + value.substr(13);
    }
    if (value.length > 15) {
        value = value.substr(0, 15);
    }
    
    e.target.value = value;
});
</script>

<?php include 'footer.php'; ?>

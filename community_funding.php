<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';

$page_title = 'Community Funding Contribution';
$is_public_page = true;
$step = isset($_GET['step']) ? $_GET['step'] : 'verify';
$cnic = isset($_GET['cnic']) ? preg_replace('/[^0-9]/', '', $_GET['cnic']) : '';
$person = null;
$error = '';
$success = false;

// Step 1: Fetch person data by CNIC
if ($step === 'verify' && !empty($cnic)) {
    try {
        $cnicFormatted = substr($cnic, 0, 5) . '-' . substr($cnic, 5, 7) . '-' . substr($cnic, 12, 1);
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                v.name AS village_name,
                MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
                TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age
            FROM persons p
            LEFT JOIN villages v ON p.village_id = v.id
            LEFT JOIN relatives rv ON rv.person_id = p.id
            WHERE p.cnic = ? OR p.cnic = ?
            GROUP BY p.id
        ");
        $stmt->execute([$cnic, $cnicFormatted]);
        $person = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$person) {
            $error = 'No record found with this CNIC. Please verify your CNIC number.';
        } else {
            // Get previous contributions
            $stmt = $pdo->prepare("
                SELECT funding_purpose, amount, status, created_at 
                FROM general_funding 
                WHERE person_id = ? 
                ORDER BY created_at DESC 
                LIMIT 5
            ");
            $stmt->execute([$person['id']]);
            $previous_contributions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $error = 'Database error. Please try again later.';
        error_log("Funding Verification Error: " . $e->getMessage());
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_funding'])) {
    try {
        $personId = (int)$_POST['person_id'];
        $fundingPurpose = $_POST['funding_purpose'];
        $amount = (float)$_POST['amount'];
        $paymentMethod = $_POST['payment_method'];
        $transactionReference = trim($_POST['transaction_reference']);
        $submissionType = $_POST['submission_type'] ?? 'self';
        $submitterName = !empty($_POST['submitter_name']) ? trim($_POST['submitter_name']) : null;
        $submitterContact = !empty($_POST['submitter_contact']) ? trim($_POST['submitter_contact']) : null;
        
        // Validation
        if ($amount <= 0) {
            throw new Exception('Please enter a valid amount greater than zero.');
        }
        
        if (empty($transactionReference)) {
            throw new Exception('Please enter transaction reference or receipt number.');
        }
        
        // Validate submission type fields
        if ($submissionType === 'on_behalf') {
            if (empty($submitterName)) {
                throw new Exception('Please enter the name of person submitting on behalf.');
            }
            if (empty($submitterContact)) {
                throw new Exception('Please enter the contact number of person submitting on behalf.');
            }
        }
        
        // Verify person exists
        $stmt = $pdo->prepare("SELECT * FROM persons WHERE id = ?");
        $stmt->execute([$personId]);
        $person = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$person) {
            throw new Exception('Invalid person record.');
        }
        
        // Handle file upload (optional but recommended)
        $uploadedFile = null;
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/funding/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileExtension = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                throw new Exception('Invalid file type. Only JPG, PNG, and PDF files are allowed.');
            }
            
            // Check file size (max 5MB)
            if ($_FILES['payment_proof']['size'] > 5 * 1024 * 1024) {
                throw new Exception('File size too large. Maximum 5MB allowed.');
            }
            
            $fileName = 'funding_' . $personId . '_' . time() . '.' . $fileExtension;
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $targetPath)) {
                $uploadedFile = 'uploads/funding/' . $fileName;
            } else {
                throw new Exception('Failed to upload file. Please try again.');
            }
        }
        
        // Insert funding record
        $stmt = $pdo->prepare("
            INSERT INTO general_funding 
            (person_id, submission_type, submitter_name, submitter_contact, funding_purpose, amount, payment_method, transaction_reference, payment_proof, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
        ");
        $stmt->execute([
            $personId,
            $submissionType,
            $submitterName,
            $submitterContact,
            $fundingPurpose,
            $amount,
            $paymentMethod,
            $transactionReference,
            $uploadedFile
        ]);
        
        $fundingId = $pdo->lastInsertId();
        
        // Log activity
        $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $activityDesc = "Funding contribution submitted by " . $person['full_name'] . 
                       " (CNIC: " . $person['cnic'] . ") - Purpose: $fundingPurpose, Amount: Rs. " . number_format($amount, 2);
        
        $logStmt = $pdo->prepare("
            INSERT INTO user_logs 
            (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
            VALUES (NULL, ?, 'create', ?, ?, ?, ?, ?, NOW())
        ");
        $logStmt->execute([
            $person['full_name'],
            $activityDesc,
            'community_funding.php',
            $userIp,
            $userAgent,
            session_id()
        ]);
        
        $success = true;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Funding Submission Error: " . $e->getMessage());
    }
}

include 'header.php';
?>

<style>
    body {
        background: #ffffff;
        min-height: 100vh;
        padding: 2rem 0;
    }
    .funding-card {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        overflow: hidden;
        margin: 2rem 0;
    }
    .funding-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2.5rem;
        text-align: center;
    }
    .funding-header h2 {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    .payment-options {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin: 2rem 0;
    }
    .payment-option {
        border: 2px solid #e0e0e0;
        border-radius: 0.75rem;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    .payment-option:hover {
        border-color: #667eea;
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }
    .payment-option.selected {
        border-color: #667eea;
        background: #f0f4ff;
    }
    .payment-option h4 {
        color: #667eea;
        font-weight: bold;
        margin-bottom: 0.75rem;
    }
    .account-details {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 0.5rem;
        margin-top: 0.5rem;
        font-size: 0.95rem;
    }
    .account-details strong {
        display: block;
        color: #333;
        margin-bottom: 0.25rem;
    }
    .purpose-selector {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin: 1.5rem 0;
    }
    .purpose-option {
        border: 2px solid #e0e0e0;
        border-radius: 0.5rem;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    .purpose-option:hover {
        border-color: #667eea;
        background: #f0f4ff;
    }
    .purpose-option.selected {
        border-color: #667eea;
        background: #667eea;
        color: white;
    }
    .purpose-option i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        display: block;
    }
    .btn-submit {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 0.75rem 2.5rem;
        font-size: 1.1rem;
        border-radius: 0.5rem;
        font-weight: bold;
        transition: all 0.3s ease;
    }
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        color: white;
    }
    .success-animation {
        text-align: center;
        padding: 3rem 2rem;
    }
    .success-animation i {
        font-size: 5rem;
        color: #28a745;
        animation: scaleIn 0.5s ease-in-out;
    }
    @keyframes scaleIn {
        0% { transform: scale(0); }
        50% { transform: scale(1.2); }
        100% { transform: scale(1); }
    }
    .cnic-search-box {
        background: white;
        border-radius: 1rem;
        padding: 2rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        max-width: 500px;
        margin: 2rem auto;
    }
    @media (max-width: 768px) {
        .payment-options {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            
            <?php if ($step === 'verify' && empty($person) && empty($cnic)): ?>
                <!-- CNIC Entry Form -->
                <div class="cnic-search-box">
                    <div class="text-center mb-4">
                        <?php if (file_exists('img/nk-logo.png')): ?>
                            <img src="img/nk-logo.png" alt="NawarKhel Logo" style="height: 80px; margin-bottom: 15px;">
                        <?php endif; ?>
                        <h3><i class="bi bi-cash-coin"></i> Community Funding</h3>
                        <p class="text-muted">Support our community initiatives</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="GET">
                        <input type="hidden" name="step" value="verify">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Enter Your CNIC Number</label>
                            <input type="text" 
                                   name="cnic" 
                                   class="form-control form-control-lg" 
                                   placeholder="e.g., 12345-1234567-1 or 1234512345671"
                                   required
                                   maxlength="15">
                            <small class="text-muted">Enter CNIC with or without dashes</small>
                        </div>
                        <button type="submit" class="btn btn-submit w-100">
                            <i class="bi bi-search"></i> Continue
                        </button>
                    </form>
                </div>
                
            <?php elseif ($step === 'verify' && $person): ?>
                <!-- Funding Submission Form -->
                <div class="funding-card">
                    <div class="funding-header">
                        <?php if (file_exists('img/nk-logo.png')): ?>
                            <img src="img/nk-logo.png" alt="NawarKhel Logo" style="height: 70px; margin-bottom: 15px;">
                        <?php endif; ?>
                        <h2><i class="bi bi-heart-fill"></i> Community Funding Contribution</h2>
                        <p class="mb-0">Support our community development initiatives</p>
                    </div>
                    
                    <div class="p-4">
                        <?php if ($success): ?>
                            <!-- Success Message -->
                            <div class="success-animation">
                                <i class="bi bi-check-circle-fill"></i>
                                <h3 class="text-success mt-3">Contribution Submitted Successfully!</h3>
                                <p class="lead">Thank you for your generous contribution!</p>
                                <p>Your funding submission is under review by our admin team.</p>
                                
                                <div class="alert alert-info mt-4">
                                    <strong>Contributor:</strong> <?= htmlspecialchars($person['full_name']) ?><br>
                                    <strong>CNIC:</strong> <?= htmlspecialchars($person['cnic']) ?><br>
                                    <strong>Date:</strong> <?= date('F j, Y g:i A') ?>
                                </div>
                                
                                <div class="mt-4">
                                    <a href="community_funding.php" class="btn btn-primary btn-lg">
                                        <i class="bi bi-plus-circle"></i> Make Another Contribution
                                    </a>
                                </div>
                            </div>
                            
                        <?php else: ?>
                            <!-- Contributor Information -->
                            <div class="alert alert-info">
                                <h5 class="mb-3"><i class="bi bi-person-circle"></i> Contributor Information</h5>
                                <div class="row">
                                    <div class="col-md-8">
                                        <strong>Name:</strong> <?= htmlspecialchars($person['full_name']) ?><br>
                                        <strong>CNIC:</strong> <?= htmlspecialchars($person['cnic']) ?><br>
                                        <strong>Father Name:</strong> <?= htmlspecialchars($person['father_name'] ?? 'N/A') ?><br>
                                        <strong>Age:</strong> <?= htmlspecialchars($person['age'] ?? 'N/A') ?> years<br>
                                        <strong>Village:</strong> <?= htmlspecialchars($person['village_name'] ?? 'N/A') ?>
                                        <div class="mt-2">
                                            <a href="community_funding.php" class="btn btn-sm btn-secondary">
                                                <i class="bi bi-arrow-left"></i> Change CNIC
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <?php if (!empty($person['photo_path']) && file_exists($person['photo_path'])): ?>
                                            <img src="<?= htmlspecialchars($person['photo_path']) ?>" 
                                                 alt="<?= htmlspecialchars($person['full_name']) ?>" 
                                                 class="img-fluid rounded border"
                                                 style="max-height: 150px; max-width: 150px; object-fit: cover; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center bg-light rounded border" 
                                                 style="height: 150px; width: 150px; margin: 0 auto;">
                                                <i class="bi bi-person-circle" style="font-size: 4rem; color: #6c757d;"></i>
                                            </div>
                                            <small class="text-muted d-block mt-2">No photo available</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($previous_contributions)): ?>
                                <div class="alert alert-success">
                                    <h6><i class="bi bi-star-fill"></i> Previous Contributions</h6>
                                    <ul class="mb-0">
                                        <?php foreach ($previous_contributions as $contrib): ?>
                                            <li>
                                                <strong><?= htmlspecialchars($contrib['funding_purpose']) ?></strong> - 
                                                Rs. <?= number_format($contrib['amount'], 2) ?> 
                                                <span class="badge bg-<?= $contrib['status'] == 'Approved' ? 'success' : ($contrib['status'] == 'Pending' ? 'warning' : 'danger') ?>">
                                                    <?= $contrib['status'] ?>
                                                </span>
                                                <small class="text-muted">(<?= date('M j, Y', strtotime($contrib['created_at'])) ?>)</small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data" id="fundingForm">
                                <input type="hidden" name="person_id" value="<?= $person['id'] ?>">
                                
                                <!-- Submission Type Selection -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold fs-5">
                                        <i class="bi bi-person-check"></i> Submission Type *
                                    </label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="submission_type" 
                                                   id="submission_self" value="self" checked>
                                            <label class="form-check-label" for="submission_self">
                                                <strong>For Self</strong> - I am contributing for myself
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="submission_type" 
                                                   id="submission_behalf" value="on_behalf">
                                            <label class="form-check-label" for="submission_behalf">
                                                <strong>On Behalf Of</strong> - I am submitting for someone else
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Conditional Fields for On Behalf Submission -->
                                <div id="behalfFields" style="display: none;">
                                    <div class="alert alert-info mb-3">
                                        <i class="bi bi-info-circle"></i>
                                        <strong>Submitting on behalf of:</strong> <?= htmlspecialchars($person['full_name']) ?> (CNIC: <?= htmlspecialchars($person['cnic']) ?>)
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">
                                                <i class="bi bi-person"></i> Your Name *
                                            </label>
                                            <input type="text" name="submitter_name" id="submitter_name" 
                                                   class="form-control" placeholder="Enter your full name">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">
                                                <i class="bi bi-telephone"></i> Your Contact Number *
                                            </label>
                                            <input type="text" name="submitter_contact" id="submitter_contact" 
                                                   class="form-control" placeholder="e.g., 03001234567">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Funding Purpose Selection -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold fs-5">
                                        <i class="bi bi-star"></i> Select Funding Purpose *
                                    </label>
                                    <div class="purpose-selector">
                                        <div class="purpose-option" data-purpose="Medical Camp">
                                            <i class="bi bi-hospital"></i>
                                            <div>Medical Camp</div>
                                        </div>
                                        <div class="purpose-option" data-purpose="Masjid">
                                            <i class="bi bi-building"></i>
                                            <div>Masjid</div>
                                        </div>
                                        <div class="purpose-option" data-purpose="Cleanliness Drive">
                                            <i class="bi bi-recycle"></i>
                                            <div>Cleanliness Drive</div>
                                        </div>
                                        <div class="purpose-option" data-purpose="Ramzan Package">
                                            <i class="bi bi-gift"></i>
                                            <div>Ramzan Package</div>
                                        </div>
                                        <div class="purpose-option" data-purpose="Zakat">
                                            <i class="bi bi-heart"></i>
                                            <div>Zakat</div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="funding_purpose" id="funding_purpose" required>
                                </div>
                                
                                <!-- Amount Entry -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold fs-5">
                                        <i class="bi bi-currency-exchange"></i> Enter Amount (in PKR) *
                                    </label>
                                    <input type="number" 
                                           name="amount" 
                                           class="form-control form-control-lg" 
                                           placeholder="e.g., 1000, 5000, 10000"
                                           min="1"
                                           step="0.01"
                                           required>
                                    <small class="text-muted">Minimum: Rs. 1</small>
                                </div>
                                
                                <!-- Payment Method Selection -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold fs-5">
                                        <i class="bi bi-credit-card"></i> Select Payment Method *
                                    </label>
                                    <div class="payment-options">
                                        <div class="payment-option" data-method="Bank of Khyber">
                                            <i class="bi bi-bank2" style="font-size: 2.5rem; color: #667eea;"></i>
                                            <h4>Bank Transfer</h4>
                                            <div class="account-details">
                                                <strong>Account Title:</strong> Jalal Ahmad Khan<br>
                                                <strong>Bank:</strong> Bank of Khyber<br>
                                                <strong>IBAN:</strong><br>
                                                <span style="font-family: monospace; font-size: 0.9rem;">
                                                    PK34KHYB5077003008093074
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="payment-option" data-method="EasyPaisa">
                                            <i class="bi bi-phone" style="font-size: 2.5rem; color: #00b140;"></i>
                                            <h4>EasyPaisa</h4>
                                            <div class="account-details">
                                                <strong>Account Title:</strong> Jalal Ahmad Khan<br>
                                                <strong>Account Number:</strong><br>
                                                <span style="font-size: 1.5rem; font-weight: bold; color: #00b140;">
                                                    03451939299
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="payment_method" id="payment_method" required>
                                </div>
                                
                                <!-- Transaction Reference -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-receipt"></i> Transaction Reference / Receipt Number *
                                    </label>
                                    <input type="text" 
                                           name="transaction_reference" 
                                           class="form-control form-control-lg" 
                                           placeholder="Enter transaction ID or reference number"
                                           required>
                                    <small class="text-muted">Enter the reference number from your payment receipt</small>
                                </div>
                                
                                <!-- Payment Proof Upload -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-cloud-upload"></i> Upload Payment Proof (Optional but Recommended)
                                    </label>
                                    <input type="file" 
                                           name="payment_proof" 
                                           class="form-control" 
                                           accept=".jpg,.jpeg,.png,.pdf">
                                    <small class="text-muted">JPG, PNG, or PDF (Max 5MB)</small>
                                </div>
                                
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <strong>Important:</strong> Please ensure you have completed the payment before submitting this form. 
                                    Your contribution will be verified by our admin team.
                                </div>
                                
                                <div class="text-center">
                                    <button type="submit" name="submit_funding" class="btn btn-submit" id="submitBtn" disabled>
                                        <i class="bi bi-send-fill"></i> Submit Contribution
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
            <?php endif; ?>
            
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Submission type toggle
    const submissionSelf = document.getElementById('submission_self');
    const submissionBehalf = document.getElementById('submission_behalf');
    const behalfFields = document.getElementById('behalfFields');
    const submitterName = document.getElementById('submitter_name');
    const submitterContact = document.getElementById('submitter_contact');
    
    if (submissionSelf && submissionBehalf && behalfFields) {
        submissionSelf.addEventListener('change', function() {
            if (this.checked) {
                behalfFields.style.display = 'none';
                if (submitterName) submitterName.removeAttribute('required');
                if (submitterContact) submitterContact.removeAttribute('required');
            }
        });
        
        submissionBehalf.addEventListener('change', function() {
            if (this.checked) {
                behalfFields.style.display = 'block';
                if (submitterName) submitterName.setAttribute('required', 'required');
                if (submitterContact) submitterContact.setAttribute('required', 'required');
            }
        });
    }
    
    // Purpose selection
    const purposeOptions = document.querySelectorAll('.purpose-option');
    const purposeInput = document.getElementById('funding_purpose');
    
    purposeOptions.forEach(option => {
        option.addEventListener('click', function() {
            purposeOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
            purposeInput.value = this.dataset.purpose;
            checkFormValidity();
        });
    });
    
    // Payment method selection
    const paymentOptions = document.querySelectorAll('.payment-option');
    const paymentInput = document.getElementById('payment_method');
    
    paymentOptions.forEach(option => {
        option.addEventListener('click', function() {
            paymentOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
            paymentInput.value = this.dataset.method;
            checkFormValidity();
        });
    });
    
    // Check form validity
    function checkFormValidity() {
        const submitBtn = document.getElementById('submitBtn');
        if (purposeInput.value && paymentInput.value) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }
    
    // Form submission confirmation
    const form = document.getElementById('fundingForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to submit this funding contribution? Please ensure you have completed the payment.')) {
                e.preventDefault();
            }
        });
    }
});
</script>

<?php include 'footer.php'; ?>

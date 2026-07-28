<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';

$page_title = 'Upload Payment Proof - Youth Convention 2025';
$is_public_page = true; // Flag to indicate this is a public page
$cnic = isset($_GET['cnic']) ? preg_replace('/[^0-9]/', '', $_GET['cnic']) : '';
$person = null;
$error = '';
$success = '';

// Fetch person data
if (!empty($cnic)) {
    try {
        // Search with both formats (with and without dashes)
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
            header('Location: youth_convention_register.php');
            exit;
        }
        
        // Check if already registered
        $stmt = $pdo->prepare("SELECT * FROM youth_convention_registrations WHERE person_id = ?");
        $stmt->execute([$person['id']]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            header('Location: youth_convention_register.php?step=status&cnic=' . urlencode($cnic));
            exit;
        }
    } catch (Exception $e) {
        $error = 'Database error. Please try again later.';
        error_log("Youth Convention Payment Error: " . $e->getMessage());
    }
} else {
    header('Location: youth_convention_register.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_registration'])) {
    try {
        // Handle file upload
        $uploadedFile = '';
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/youth_convention/';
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
            
            $fileName = 'payment_' . $person['id'] . '_' . time() . '.' . $fileExtension;
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $targetPath)) {
                $uploadedFile = 'uploads/youth_convention/' . $fileName;
            } else {
                throw new Exception('Failed to upload file. Please try again.');
            }
        } else {
            throw new Exception('Please upload payment proof.');
        }
        
        // Insert registration
        $stmt = $pdo->prepare("
            INSERT INTO youth_convention_registrations 
            (person_id, payment_proof, status, created_at) 
            VALUES (?, ?, 'Pending', NOW())
        ");
        $stmt->execute([$person['id'], $uploadedFile]);
        
        // Log activity to user_logs table
        $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $activityDesc = "Youth Convention registration submitted by " . $person['full_name'] . " (CNIC: " . $person['cnic'] . ")";
        
        $logStmt = $pdo->prepare("
            INSERT INTO user_logs 
            (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
            VALUES (NULL, ?, 'create', ?, ?, ?, ?, ?, NOW())
        ");
        $logStmt->execute([
            $person['full_name'],
            $activityDesc,
            'youth_convention_payment.php',
            $userIp,
            $userAgent,
            session_id()
        ]);
        
        $success = true;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Youth Convention Registration Error: " . $e->getMessage());
    }
}

// Include header
include 'header.php';
?>

<style>
    body {
        background: #f8f9fa;
        min-height: 100vh;
    }
    .convention-card {
        background: white;
        border-radius: 0.75rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,.075);
        overflow: hidden;
        margin: 2rem 0;
    }
    .convention-header {
        background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
        color: white;
        padding: 2rem;
        text-align: center;
    }
    .payment-section {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 0.5rem;
        margin: 1.5rem 0;
        border: 2px solid #198754;
    }
    .easypaisa-box {
        background: white;
        border: 3px solid #00a651;
        border-radius: 0.75rem;
        padding: 1.5rem;
        text-align: center;
        margin: 1.5rem 0;
    }
    .easypaisa-logo {
        font-size: 2.5rem;
        color: #00a651;
        font-weight: bold;
        margin-bottom: 15px;
    }
    .account-number {
        background: #00a651;
        color: white;
        padding: 15px;
        border-radius: 10px;
        font-size: 1.8rem;
        font-weight: bold;
        margin: 15px 0;
        letter-spacing: 2px;
    }
    .upload-area {
        border: 3px dashed #0d6efd;
        border-radius: 0.5rem;
        padding: 2rem;
        text-align: center;
        background: #f8f9ff;
        cursor: pointer;
        transition: all 0.3s;
    }
        .upload-area:hover {
            background: #e7f1ff;
            border-color: #0a58ca;
        }
        .upload-area i {
            font-size: 3rem;
            color: #0d6efd;
        }
        .btn-submit {
            background: linear-gradient(135deg, #198754 0%, #146c43 100%);
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 0.375rem;
            font-weight: bold;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #146c43 0%, #0f5132 100%);
            color: white;
        }
        .success-animation {
            text-align: center;
            padding: 2rem;
        }
        .success-animation i {
            font-size: 5rem;
            color: #198754;
            animation: scaleIn 0.5s ease-in-out;
        }
        @keyframes scaleIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
    </style>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="convention-card">
                <div class="convention-header">
                    <?php if (file_exists('img/nk-logo.png')): ?>
                        <img src="img/nk-logo.png" alt="NawarKhel Logo" style="height: 70px; margin-bottom: 15px;">
                    <?php endif; ?>
                    <h2><i class="bi bi-credit-card"></i> Payment Proof Upload</h2>
                    <p>NawarKhel Youth Convention 2025</p>
                </div>
                
                <div class="p-4">
                    <?php if ($success): ?>
                            <!-- Success Message -->
                            <div class="success-animation">
                                <i class="bi bi-check-circle-fill"></i>
                                <h3 class="text-success mt-3">Registration Submitted Successfully!</h3>
                                <p class="lead">Your registration has been submitted for admin approval.</p>
                                <p>You will be notified once your registration is approved.</p>
                                <p class="text-muted mt-3">
                                    Registered by: <strong><?= htmlspecialchars($person['full_name']) ?></strong><br>
                                    CNIC: <?= htmlspecialchars($person['cnic']) ?><br>
                                    Date: <?= date('F j, Y g:i A') ?>
                                </p>
                                
                                <div class="mt-4">
                                    <a href="youth_convention_register.php?step=verify&cnic=<?= urlencode($cnic) ?>" 
                                       class="btn btn-primary btn-lg">
                                        <i class="bi bi-clipboard-check"></i> View Registration Status
                                    </a>
                                </div>
                            </div>
                            
                        <?php else: ?>
                            <!-- Payment Upload Form -->
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="payment-section">
                                <h4 class="text-center mb-4">
                                    <i class="bi bi-cash-coin"></i> Participation Fee Payment
                                </h4>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle-fill"></i>
                                    <strong>Participant:</strong> <?= htmlspecialchars($person['full_name']) ?><br>
                                    <strong>CNIC:</strong> <?= htmlspecialchars($person['cnic']) ?>
                                </div>
                                
                                <div class="easypaisa-box">
                                    <div class="easypaisa-logo">
                                        <i class="bi bi-phone-fill"></i> EasyPaisa
                                    </div>
                                    <h4>Send Rs. 1000/- to:</h4>
                                    <div class="account-number">
                                        JALAL AHMED KHAN
										<BR>
										<h3>03451939299</3> 
                                    </div>
                                    <p class="text-muted mb-0">
                                        <i class="bi bi-shield-check"></i> EasyPaisa Account
                                    </p>
                                </div>
                                
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-circle"></i>
                                    <strong>Important Instructions:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Transfer exactly Rs. 1000/- to the above account</li>
                                        <li>Take a screenshot of the successful transaction</li>
                                        <li>Upload the screenshot below</li>
                                        <li>Accepted formats: JPG, PNG, PDF (max 5MB)</li>
                                    </ul>
                                </div>
                            </div>
                            
                            <form method="POST" enctype="multipart/form-data" id="paymentForm">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Upload Payment Proof (Screenshot/Receipt) *</label>
                                    <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                                        <i class="bi bi-cloud-upload mb-3"></i>
                                        <h5>Click to Upload Payment Proof</h5>
                                        <p class="text-muted mb-0">JPG, PNG, or PDF (Max 5MB)</p>
                                        <p id="fileName" class="text-success mt-2 fw-bold"></p>
                                    </div>
                                    <input type="file" 
                                           id="fileInput" 
                                           name="payment_proof" 
                                           accept=".jpg,.jpeg,.png,.pdf"
                                           style="display: none;"
                                           required>
                                </div>
                                
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i>
                                    By submitting this form, you confirm that you have transferred Rs. 1000/- 
                                    and uploaded valid payment proof. Your registration will be reviewed by the admin.
                                </div>
                                
                                <div class="text-center">
                                    <a href="youth_convention_register.php?cnic=<?= urlencode($cnic) ?>" 
                                       class="btn btn-secondary btn-lg me-2">
                                        <i class="bi bi-arrow-left"></i> Back
                                    </a>
                                    <button type="submit" name="submit_registration" class="btn btn-submit">
                                        <i class="bi bi-send-fill"></i> Submit Registration
                                    </button>
                                </div>
                            </form>
                            
                            <script>
                                document.getElementById('fileInput').addEventListener('change', function(e) {
                                    const fileName = e.target.files[0] ? e.target.files[0].name : '';
                                    document.getElementById('fileName').textContent = fileName ? '✓ ' + fileName : '';
                                });
                            </script>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

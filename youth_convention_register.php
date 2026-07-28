<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';

// This is a public page, no login required
$page_title = 'Youth Convention 2025 - Registration';
$is_public_page = true; // Flag to indicate this is a public page

$cnic = isset($_GET['cnic']) ? preg_replace('/[^0-9]/', '', $_GET['cnic']) : '';
$step = isset($_GET['step']) ? $_GET['step'] : 'search';
$person = null;
$registration = null;
$error = '';
$success = '';

// Search for person by CNIC
if (!empty($cnic) && $step === 'verify') {
    try {
        // Search with both formats (with and without dashes)
        $cnicFormatted = substr($cnic, 0, 5) . '-' . substr($cnic, 5, 7) . '-' . substr($cnic, 12, 1);
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                v.name AS village_name,
                MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
                MAX(CASE WHEN rv.relation = '3rd Generation  (Grandfather)' THEN rv.name END) AS grandfather_name,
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
            $error = 'No record found with this CNIC. Please register first in the main system.';
            $step = 'search';
        } else {
            // Check age
            if ($person['age'] > 45) {
                $error = 'Sorry, only individuals aged 45 or below are eligible for this convention.';
                $step = 'search';
            } else {
                // Check if already registered for Youth Convention
                $stmt = $pdo->prepare("SELECT * FROM youth_convention_registrations WHERE person_id = ?");
                $stmt->execute([$person['id']]);
                $registration = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Log guest activity
                $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                $activityDesc = "Guest searched for registration data - Name: " . $person['full_name'] . ", CNIC: " . $person['cnic'];
                
                $logStmt = $pdo->prepare("
                    INSERT INTO user_logs 
                    (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                    VALUES (NULL, ?, 'view', ?, ?, ?, ?, ?, NOW())
                ");
                $logStmt->execute([
                    $person['full_name'],
                    $activityDesc,
                    'youth_convention_register.php?step=verify&cnic=' . urlencode($cnic),
                    $userIp,
                    $userAgent,
                    session_id()
                ]);
            }
        }
    } catch (Exception $e) {
        $error = 'Database error. Please try again later.';
        error_log("Youth Convention Registration Error: " . $e->getMessage());
    }
} elseif (!empty($cnic) && $step === 'status') {
    try {
        $cnicFormatted = substr($cnic, 0, 5) . '-' . substr($cnic, 5, 7) . '-' . substr($cnic, 12, 1);
        $stmt = $pdo->prepare("
            SELECT 
                r.*,
                p.full_name,
                p.cnic,
                p.contact_no,
                p.photo_path,
                p.dob,
                v.name AS village_name,
                MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
                TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age
            FROM youth_convention_registrations r
            INNER JOIN persons p ON r.person_id = p.id
            LEFT JOIN villages v ON p.village_id = v.id
            LEFT JOIN relatives rv ON rv.person_id = p.id
            WHERE p.cnic = ? OR p.cnic = ?
            GROUP BY r.id
        ");
        $stmt->execute([$cnic, $cnicFormatted]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$registration) {
            $error = 'No registration found with this CNIC.';
            $step = 'search';
        } else {
            // Set person data from registration
            $person = $registration;
            
            // Log guest activity for status view
            $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $activityDesc = "Guest viewed registration status - Name: " . $person['full_name'] . ", CNIC: " . $person['cnic'] . ", Status: " . $person['status'];
            
            $logStmt = $pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                VALUES (NULL, ?, 'view', ?, ?, ?, ?, ?, NOW())
            ");
            $logStmt->execute([
                $person['full_name'],
                $activityDesc,
                'youth_convention_register.php?step=status&cnic=' . urlencode($cnic),
                $userIp,
                $userAgent,
                session_id()
            ]);
        }
    } catch (Exception $e) {
        $error = 'Database error. Please try again later.';
    }
}

// Handle agreement submission for new registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agree_proceed'])) {
    $agreeCnic = isset($_POST['cnic']) ? preg_replace('/[^0-9]/', '', $_POST['cnic']) : '';
    
    if (!empty($agreeCnic) && isset($_POST['agreement'])) {
        try {
            // Find the person
            $cnicFormatted = substr($agreeCnic, 0, 5) . '-' . substr($agreeCnic, 5, 7) . '-' . substr($agreeCnic, 12, 1);
            $stmt = $pdo->prepare("
                SELECT p.*, TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age
                FROM persons p
                WHERE p.cnic = ? OR p.cnic = ?
            ");
            $stmt->execute([$agreeCnic, $cnicFormatted]);
            $agreePerson = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$agreePerson) {
                $error = 'Person not found.';
            } elseif ($agreePerson['age'] > 45) {
                $error = 'Sorry, only individuals aged 45 or below are eligible for this convention.';
            } else {
                // Check if already registered
                $stmt = $pdo->prepare("SELECT id FROM youth_convention_registrations WHERE person_id = ?");
                $stmt->execute([$agreePerson['id']]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing) {
                    $error = 'You have already registered for the Youth Convention.';
                } else {
                    // Insert registration with Payment Pending status
                    $stmt = $pdo->prepare("
                        INSERT INTO youth_convention_registrations 
                        (person_id, status, created_at) 
                        VALUES (?, 'Payment Pending', NOW())
                    ");
                    $stmt->execute([$agreePerson['id']]);
                    
                    // Log activity to user_logs table
                    $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                    $activityDesc = "Youth Convention registration agreement submitted by " . $agreePerson['full_name'] . " (CNIC: " . $agreePerson['cnic'] . ")";
                    
                    $logStmt = $pdo->prepare("
                        INSERT INTO user_logs 
                        (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                        VALUES (NULL, ?, 'create', ?, ?, ?, ?, ?, NOW())
                    ");
                    $logStmt->execute([
                        $agreePerson['full_name'],
                        $activityDesc,
                        'youth_convention_register.php',
                        $userIp,
                        $userAgent,
                        session_id()
                    ]);
                    
                    $success = 'Agreement submitted successfully! Please upload your payment proof to complete registration.';
                    
                    // Redirect to the same page to show upload form
                    header('Location: youth_convention_register.php?step=verify&cnic=' . urlencode($agreePerson['cnic']));
                    exit;
                }
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
            error_log("Youth Convention Agreement Error: " . $e->getMessage());
        }
    } else {
        $error = 'Please check the agreement box to proceed.';
    }
}

// Handle payment proof upload for Payment Pending status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_payment'])) {
    $uploadCnic = isset($_POST['cnic']) ? preg_replace('/[^0-9]/', '', $_POST['cnic']) : '';
    
    if (!empty($uploadCnic)) {
        try {
            // Find the registration
            $cnicFormatted = substr($uploadCnic, 0, 5) . '-' . substr($uploadCnic, 5, 7) . '-' . substr($uploadCnic, 12, 1);
            $stmt = $pdo->prepare("
                SELECT r.*, p.full_name, p.cnic 
                FROM youth_convention_registrations r
                INNER JOIN persons p ON r.person_id = p.id
                WHERE (p.cnic = ? OR p.cnic = ?) AND r.status = 'Payment Pending'
            ");
            $stmt->execute([$uploadCnic, $cnicFormatted]);
            $uploadRegistration = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$uploadRegistration) {
                $error = 'No pending payment registration found for this CNIC.';
            } else {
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
                    
                    $fileName = 'payment_' . $uploadRegistration['person_id'] . '_' . time() . '.' . $fileExtension;
                    $targetPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $targetPath)) {
                        $uploadedFile = 'uploads/youth_convention/' . $fileName;
                    } else {
                        throw new Exception('Failed to upload file. Please try again.');
                    }
                } else {
                    throw new Exception('Please upload payment proof.');
                }
                
                // Update registration
                $stmt = $pdo->prepare("
                    UPDATE youth_convention_registrations 
                    SET payment_proof = ?, status = 'Pending', updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$uploadedFile, $uploadRegistration['id']]);
                
                // Log activity to user_logs table
                $userIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                $activityDesc = "Youth Convention payment proof uploaded by " . $uploadRegistration['full_name'] . " (CNIC: " . $uploadRegistration['cnic'] . ")";
                
                $logStmt = $pdo->prepare("
                    INSERT INTO user_logs 
                    (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id, created_at)
                    VALUES (NULL, ?, 'update', ?, ?, ?, ?, ?, NOW())
                ");
                $logStmt->execute([
                    $uploadRegistration['full_name'],
                    $activityDesc,
                    'youth_convention_register.php',
                    $userIp,
                    $userAgent,
                    session_id()
                ]);
                
                $success = 'Payment proof uploaded successfully! Your registration is now pending admin approval.';
                
                // Redirect to refresh the page
                header('Location: youth_convention_register.php?step=verify&cnic=' . urlencode($uploadRegistration['cnic']));
                exit;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
            error_log("Youth Convention Payment Upload Error: " . $e->getMessage());
        }
    }
}

// Include header
include 'header.php';
?>

<style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
    }
    .registration-container {
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        padding: 40px;
        margin-top: 50px;
        margin-bottom: 50px;
    }
    .logo-container {
        text-align: center;
        margin-bottom: 30px;
    }
    .logo-container img {
        max-width: 150px;
        height: auto;
    }
    .page-header {
        text-align: center;
        color: #0d6efd;
        margin-bottom: 30px;
    }
    .info-box {
        background: #f8f9fa;
        border-left: 4px solid #0d6efd;
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 5px;
    }
    .status-badge {
        font-size: 1.1em;
        padding: 8px 20px;
    }
    .cnic-input {
        font-size: 1.2em;
        padding: 12px;
    }
</style>

<div class="container">
    <div class="row justify-content-center">
        <div class="14">
            <div class="registration-container">
                <div class="logo-container">
                    <img src="img/nk-logo.png" alt="NawarKhel Logo">
                </div>
                
                <h1 class="page-header">
                    <i class="bi bi-calendar-event"></i> NawarKhel Youth Convention 2025
                </h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- About Convention -->
                <div class="info-box">
                    <h5><i class="bi bi-info-circle-fill text-primary"></i> About the Convention</h5>
                    <p class="mb-0" style="text-align: justify;">
The NawarKhel Youth Convention is a special gathering designed to bring together young members of our community to share ideas, promote unity, and encourage active participation in social development. It provides a platform for youth to connect, learn, and contribute toward building a stronger, more progressive NawarKhel.

The convention aims to highlight the potential and talent of our young generation, offering opportunities for leadership, learning, and collaboration. Every participant becomes part of a larger effort to strengthen community values and collective progress.
                        Join us for the NawarKhel Youth Convention 2025, a gathering of young minds from our community. 
                       <br> This event is open to all NawarKhel members aged <strong>45 years or below</strong>.
                        <br><strong>Event Date:</strong> 22nd November 2025
                        <br><strong>Venue:</strong> Nawar Khel Origin Community Center Ismaila
                    </p>
                </div>

                <!-- Registration Process -->
                <div class="info-box">
                    <h5><i class="bi bi-list-check text-success"></i> Registration Process</h5>
                    <ol class="mb-0">
                        <li>Search your record using CNIC</li>
                        <li>Verify your information</li>
                        <li>Wait for admin approval</li>
                        <li>Download your invitation letter after approval</li>
                        <li>Bring the invitation letter on the event day</li>
                    </ol>
                </div>

                <?php if ($step === 'search'): ?>
                        <!-- CNIC Search Form -->
        
                        <!-- CNIC Search Form -->
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-search"></i> Search for Participant</h5>
                            </div>
                            <div class="card-body">
                                <form method="GET" action="youth_convention_register.php">
                                    <input type="hidden" name="step" value="verify">
                                    <div class="mb-3">
                                        <label for="cnic" class="form-label">Enter Your CNIC</label>
                                        <input type="text" 
                                               class="form-control cnic-input" 
                                               id="cnic" 
                                               name="cnic" 
                                               placeholder="xxxxx-xxxxxxx-x" 
                                               maxlength="15"
                                               required
                                               onpaste="handlePaste(event)">
                                        <div class="form-text">Format: 12345-1234567-1 (with or without dashes)</div>
                                    </div>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bi bi-search"></i> Search
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    <?php elseif ($step === 'verify' && $person): ?>
                        <!-- Person Verification -->
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bi bi-person-check"></i> Verify Your Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 text-center mb-3">
                                        <?php if (!empty($person['photo_path']) && file_exists($person['photo_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($person['photo_path']); ?>" 
                                                 alt="Photo" 
                                                 class="img-fluid rounded border"
                                                 style="max-width: 150px;">
                                        <?php else: ?>
                                            <div class="border rounded p-4 bg-light" style="min-height: 150px; display: flex; align-items: center; justify-content: center;">
                                                <i class="bi bi-person-circle" style="font-size: 80px; color: #6c757d;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-9">
                                        <table class="table table-borderless">
                                            <tr>
                                                <th width="150">Full Name:</th>
                                                <td><?php echo htmlspecialchars($person['full_name']); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Father Name:</th>
                                                <td><?php echo htmlspecialchars($person['father_name'] ?? 'N/A'); ?></td>
                                            </tr>
                                            <tr>
                                                <th>CNIC:</th>
                                                <td><?php echo htmlspecialchars($person['cnic']); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Age:</th>
                                                <td><?php echo htmlspecialchars($person['age']); ?> years</td>
                                            </tr>
                                            <tr>
                                                <th>Village:</th>
                                                <td><?php echo htmlspecialchars($person['village_name'] ?? 'N/A'); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Contact:</th>
                                                <td><?php echo htmlspecialchars($person['contact_no'] ?? 'N/A'); ?></td>
                                            </tr>
                                            <?php if ($registration): ?>
                                            <tr>
                                                <th>Registration Status:</th>
                                                <td>
                                                    <?php if ($registration['status'] === 'Payment Pending'): ?>
                                                        <span class="badge bg-info text-dark">
                                                            <i class="bi bi-credit-card"></i> Payment Pending
                                                        </span>
                                                    <?php elseif ($registration['status'] === 'Pending' || $registration['status'] === 'Pending Approval'): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="bi bi-clock"></i> Pending
                                                        </span>
                                                    <?php elseif ($registration['status'] === 'Approved'): ?>
                                                        <span class="badge bg-success">
                                                            <i class="bi bi-check-circle"></i> Approved
                                                        </span>
                                                    <?php elseif ($registration['status'] === 'Rejected'): ?>
                                                        <span class="badge bg-danger">
                                                            <i class="bi bi-x-circle"></i> Rejected
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php if (($registration['status'] === 'Pending' || $registration['status'] === 'Pending Approval' || $registration['status'] === 'Approved') && !empty($registration['payment_proof'])): ?>
                                            <tr>
                                                <th>Payment Proof:</th>
                                                <td>
                                                    <a href="<?php echo htmlspecialchars($registration['payment_proof']); ?>" 
                                                       target="_blank" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> View Payment Proof
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endif; ?>
                                            <?php if ($registration['status'] === 'Pending' || $registration['status'] === 'Pending Approval'): ?>
                                            <tr>
                                                <th>Submitted On:</th>
                                                <td><?php echo date('F j, Y g:i A', strtotime($registration['created_at'])); ?></td>
                                            </tr>
                                            <?php elseif ($registration['status'] === 'Approved' || $registration['status'] === 'Rejected'): ?>
                                            <tr>
                                                <th>Submitted On:</th>
                                                <td><?php echo date('F j, Y g:i A', strtotime($registration['created_at'])); ?></td>
                                            </tr>
                                            <tr>
                                                <th><?php echo $registration['status'] === 'Approved' ? 'Approved On:' : 'Rejected On:'; ?></th>
                                                <td><?php echo date('F j, Y g:i A', strtotime($registration['approved_at'])); ?></td>
                                            </tr>
                                            <?php endif; ?>
                                            <?php endif; ?>
                                        </table>
                                    </div>
                                </div>
                                
                                <?php if ($registration): ?>
                                    <!-- Already Registered -->
                                    <?php if ($registration['status'] !== 'Pending' && $registration['status'] !== 'Pending Approval'): ?>
                                    <div class="alert alert-info mt-3">
                                        <i class="bi bi-info-circle"></i> 
                                        You have already registered for the Youth Convention 2025. Please upload your payment proof to complete the registration process.
                                    </div>
                                    
                                    <!-- EasyPaisa Payment Details -->
                                    <div class="card mt-3">
                                        <div class="card-header bg-success text-white">
                                            <h6 class="mb-0"><i class="bi bi-credit-card"></i> Payment Information</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="easypaisa-box" style="background: #f8f9fa; border: 2px solid #28a745; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 15px;">
                                                <div class="easypaisa-logo" style="font-size: 24px; color: #28a745; margin-bottom: 10px;">
                                                    <i class="bi bi-phone-fill"></i> EasyPaisa
                                                </div>
                                                <h5>Send Rs. 1000/- to:</h5>
                                                <div class="account-number" style="font-size: 18px; font-weight: bold; color: #28a745; margin: 10px 0;">
                                                    JALAL AHMED KHAN
                                                    <br>
                                                    <span style="font-size: 24px;">03451939299</span>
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
                                                    <li>Upload the screenshot using the button below</li>
                                                    <li>Accepted formats: JPG, PNG, PDF (max 5MB)</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3">
                                        <?php if ($registration['status'] === 'Payment Pending'): ?>
                                            Status-specific messages will be shown here based on registration status.
                                        <?php elseif ($registration['status'] === 'Pending' || $registration['status'] === 'Pending Approval'): ?>
                                            Your registration is currently under review. Please wait for admin approval.
                                        <?php elseif ($registration['status'] === 'Approved'): ?>
                                            Your registration has been approved! 
                                            <a href="youth_convention_invitation.php?id=<?php echo $registration['id']; ?>" class="btn btn-sm btn-primary ms-2">
                                                <i class="bi bi-download"></i> Download Invitation
                                            </a>
                                        <?php elseif ($registration['status'] === 'Rejected'): ?>
                                            Unfortunately, your registration was rejected.
                                            <?php if (!empty($registration['remarks'])): ?>
                                                <br><strong>Reason:</strong> <?php echo htmlspecialchars($registration['remarks']); ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($registration['status'] === 'Payment Pending'): ?>
                                        <!-- Payment Proof Upload Form -->
                                        <div class="mt-3">
                                            <h6><i class="bi bi-upload"></i> Upload Payment Proof</h6>
                                            <form method="POST" enctype="multipart/form-data">
                                                <input type="hidden" name="cnic" value="<?php echo htmlspecialchars($person['cnic']); ?>">
                                                <div class="mb-3">
                                                    <label for="payment_proof" class="form-label">Select Payment Proof File</label>
                                                    <input type="file" class="form-control" id="payment_proof" name="payment_proof" 
                                                           accept=".jpg,.jpeg,.png,.pdf" required>
                                                    <div class="form-text">Accepted formats: JPG, PNG, PDF. Maximum size: 5MB</div>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button type="submit" name="upload_payment" class="btn btn-success">
                                                        <i class="bi bi-upload"></i> Upload Payment Proof
                                                    </button>
                                                    <a href="youth_convention_register.php" class="btn btn-secondary">
                                                        <i class="bi bi-arrow-left"></i> Back
                                                    </a>
                                                </div>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex gap-2">
                                            <a href="youth_convention_register.php" class="btn btn-secondary">
                                                <i class="bi bi-arrow-left"></i> Back
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <!-- Not Registered Yet -->
                                    <div class="alert alert-info mt-3">
                                        <i class="bi bi-info-circle"></i> 
                                        If the above information is correct and you want to participate in the Youth Convention, please check the agreement box and press "I Agree & Proceed" button. Otherwise, contact the administrator.
                                    </div>

                                    <form method="POST">
                                        <input type="hidden" name="cnic" value="<?php echo htmlspecialchars($person['cnic']); ?>">
                                        <div class="mb-3 form-check">
                                            <input type="checkbox" class="form-check-input" id="agreement" name="agreement" required>
                                            <label class="form-check-label" for="agreement">
                                                I agree to participate in the NawarKhel Youth Convention 2025 and understand that registration fee is Rs. 1,000.
                                            </label>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="youth_convention_register.php" class="btn btn-secondary">
                                                <i class="bi bi-arrow-left"></i> Back
                                            </a>
                                            <button type="submit" name="agree_proceed" class="btn btn-success flex-grow-1">
                                                <i class="bi bi-arrow-right"></i> I Agree & Proceed
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                    <?php elseif ($step === 'status' && $registration): ?>
                        <!-- Registration Status -->
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Registration Status</h5>
                            </div>
                            <div class="card-body text-center">
                                <h4>Registration ID: YC-<?php echo str_pad($registration['id'], 5, '0', STR_PAD_LEFT); ?></h4>
                                <p class="mb-3">
                                    <strong>Name:</strong> <?php echo htmlspecialchars($registration['full_name'] ?? 'N/A'); ?><br>
                                    <strong>CNIC:</strong> <?php echo htmlspecialchars($registration['cnic'] ?? 'N/A'); ?>
                                </p>
                                
                                <?php if ($registration['status'] === 'Pending'): ?>
                                    <span class="status-badge badge bg-warning text-dark">
                                        <i class="bi bi-clock"></i> Pending
                                    </span>
                                    <p class="mt-3">Your registration is under review. Please wait for admin approval.</p>
                                
                                <?php elseif ($registration['status'] === 'Approved'): ?>
                                    <span class="status-badge badge bg-success">
                                        <i class="bi bi-check-circle"></i> Approved
                                    </span>
                                    <p class="mt-3">
                                        Congratulations! Your registration has been approved.<br>
                                        <strong>Approved on:</strong> <?php echo date('F j, Y', strtotime($registration['approved_at'])); ?>
                                    </p>
                                    <a href="youth_convention_invitation.php?id=<?php echo $registration['id']; ?>" 
                                       class="btn btn-primary btn-lg mt-3">
                                        <i class="bi bi-download"></i> Download Invitation Letter
                                    </a>
                                
                                <?php elseif ($registration['status'] === 'Rejected'): ?>
                                    <span class="status-badge badge bg-danger">
                                        <i class="bi bi-x-circle"></i> Rejected
                                    </span>
                                    <p class="mt-3">
                                        Unfortunately, your registration was not approved.<br>
                                        <?php if (!empty($registration['remarks'])): ?>
                                            <strong>Remarks:</strong> <?php echo htmlspecialchars($registration['remarks']); ?>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="mt-4">
                                    <a href="youth_convention_register.php" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left"></i> Back to Search
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Handle CNIC paste to support both formats
    function handlePaste(e) {
        e.preventDefault();
        const pastedData = e.clipboardData.getData('text');
        const cleanedData = pastedData.replace(/[^0-9]/g, '');
        
        if (cleanedData.length === 13) {
            const formatted = cleanedData.substring(0, 5) + '-' + 
                            cleanedData.substring(5, 12) + '-' + 
                            cleanedData.substring(12, 13);
            e.target.value = formatted;
        } else {
            e.target.value = pastedData;
        }
    }

    // Auto-format CNIC on typing
    document.getElementById('cnic')?.addEventListener('input', function(e) {
        let value = e.target.value.replace(/[^0-9-]/g, '');
        e.target.value = value;
    });
</script>

<?php include 'footer.php'; ?>

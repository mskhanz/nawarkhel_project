<?php

require_once __DIR__ . '/db.php';

require_permission('warnings.manage');

$page_title = 'Take Action on Warning';

include 'header.php';



$warning_id = isset($_GET['warning_id']) ? (int)$_GET['warning_id'] : 0;



if ($warning_id <= 0) {

    die("Invalid warning ID");

}



// Fetch warning details

$stmt = $pdo->prepare("SELECT w.*, p.full_name, p.cnic, vt.title as violation_title 

                       FROM warnings w

                       JOIN persons p ON w.person_id = p.id

                       JOIN violation_types vt ON w.violation_id = vt.violation_id

                       WHERE w.id = ?");

$stmt->execute([$warning_id]);

$warning = $stmt->fetch();



if (!$warning) {

    die("Warning not found");

}



// Fetch existing actions

$stmt = $pdo->prepare("SELECT * FROM actions WHERE warning_id = ? ORDER BY action_date DESC");

$stmt->execute([$warning_id]);

$actions = $stmt->fetchAll(PDO::FETCH_ASSOC);



$success = '';

$error = '';



// Handle form submission

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_action'])) {

    try {

        $action_taken = trim($_POST['action_taken']);

        $action_date = $_POST['action_date'];

        $remarks = trim($_POST['remarks']);

        

        // Handle file upload

        $file_path = null;

        if (!empty($_FILES['action_file']['name'])) {

            $upload_dir = __DIR__ . '/uploads/actions/';

            if (!is_dir($upload_dir)) {

                mkdir($upload_dir, 0777, true);

            }

            

            $file_ext = strtolower(pathinfo($_FILES['action_file']['name'], PATHINFO_EXTENSION));

            $allowed_exts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];

            

            if (in_array($file_ext, $allowed_exts)) {

                $file_name = 'action_' . $warning_id . '_' . time() . '.' . $file_ext;

                $target_path = $upload_dir . $file_name;

                

                if (move_uploaded_file($_FILES['action_file']['tmp_name'], $target_path)) {

                    $file_path = 'uploads/actions/' . $file_name;

                }

            }

        }

        

        // Insert action

        $stmt = $pdo->prepare("INSERT INTO actions (warning_id, action_taken, action_date, remarks, file_path) 

                               VALUES (?, ?, ?, ?, ?)");

        $stmt->execute([$warning_id, $action_taken, $action_date, $remarks, $file_path]);

        

        $success = "Action recorded successfully!";

        

        // Refresh actions list

        $stmt = $pdo->prepare("SELECT * FROM actions WHERE warning_id = ? ORDER BY action_date DESC");

        $stmt->execute([$warning_id]);

        $actions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        

    } catch (Exception $e) {

        $error = "Error: " . $e->getMessage();

    }

}

?>



<style>

    .warning-details-card {

        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);

        color: white;

        border-radius: 15px;

        padding: 2rem;

        margin-bottom: 2rem;

        box-shadow: 0 4px 20px rgba(0,0,0,0.1);

    }

    .action-form-card {

        background: white;

        border-radius: 15px;

        padding: 2rem;

        box-shadow: 0 4px 20px rgba(0,0,0,0.1);

        margin-bottom: 2rem;

    }

    .action-history-card {

        background: white;

        border-radius: 10px;

        padding: 1.5rem;

        box-shadow: 0 2px 10px rgba(0,0,0,0.05);

        margin-bottom: 1rem;

    }

    .timeline {

        position: relative;

        padding-left: 30px;

    }

    .timeline::before {

        content: '';

        position: absolute;

        left: 10px;

        top: 0;

        bottom: 0;

        width: 2px;

        background: #e5e7eb;

    }

    .timeline-item {

        position: relative;

        padding-bottom: 20px;

    }

    .timeline-item::before {

        content: '';

        position: absolute;

        left: -24px;

        top: 5px;

        width: 12px;

        height: 12px;

        border-radius: 50%;

        background: #10b981;

        border: 2px solid white;

        box-shadow: 0 0 0 2px #10b981;

    }

</style>



<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="mb-0">

            <i class="bi bi-clipboard-check text-success me-2"></i>Take Action on Warning

        </h2>

        <a href="warnings_list.php" class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>Back to List

        </a>

    </div>



    <?php if ($success): ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            <i class="bi bi-check-circle-fill me-2"></i>

            <?= htmlspecialchars($success) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>



    <?php if ($error): ?>

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <i class="bi bi-exclamation-triangle-fill me-2"></i>

            <?= htmlspecialchars($error) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>



    <!-- Warning Details -->

    <div class="warning-details-card">

        <div class="row">

            <div class="col-md-8">

                <h4 class="mb-3">Warning Details</h4>

                <p class="mb-2"><strong>Person:</strong> <?= htmlspecialchars($warning['full_name']) ?> (<?= htmlspecialchars($warning['cnic']) ?>)</p>

                <p class="mb-2"><strong>Violation:</strong> <?= htmlspecialchars($warning['violation_title']) ?></p>

                <p class="mb-2"><strong>Severity:</strong> 

                    <span class="badge bg-light text-dark"><?= htmlspecialchars($warning['severity']) ?></span>

                </p>

                <p class="mb-2"><strong>Date:</strong> <?= date('F d, Y', strtotime($warning['date'])) ?></p>

                <p class="mb-2"><strong>Reason:</strong> <?= htmlspecialchars($warning['reason']) ?></p>

            </div>

            <div class="col-md-4 text-end">

                <a href="warning_letter_pdf.php?id=<?= $warning_id ?>" class="btn btn-light btn-lg">

                    <i class="bi bi-file-pdf me-2"></i>View PDF

                </a>

            </div>

        </div>

    </div>



    <!-- Action Form -->

    <div class="action-form-card">

        <h5 class="mb-4">

            <i class="bi bi-plus-circle me-2"></i>Record New Action

        </h5>

        <form method="POST" action="" enctype="multipart/form-data">

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">Action Date <span class="text-danger">*</span></label>

                    <input type="date" name="action_date" class="form-control" 

                           value="<?= date('Y-m-d') ?>" required>

                </div>

                

                <div class="col-md-12">

                    <label class="form-label">Action Taken <span class="text-danger">*</span></label>

                    <textarea name="action_taken" class="form-control" rows="4" 

                              placeholder="Describe the corrective action taken..." required></textarea>

                </div>

                

                <div class="col-md-12">

                    <label class="form-label">Remarks / Additional Notes</label>

                    <textarea name="remarks" class="form-control" rows="3" 

                              placeholder="Any additional remarks or notes..."></textarea>

                </div>

                

                <div class="col-md-12">

                    <label class="form-label">Attach Supporting Document</label>

                    <input type="file" name="action_file" class="form-control" 

                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">

                    <small class="text-muted">Allowed: PDF, Images, Word documents (Max 5MB)</small>

                </div>

                

                <div class="col-md-12">

                    <button type="submit" name="save_action" class="btn btn-success btn-lg">

                        <i class="bi bi-save me-2"></i>Save Action

                    </button>

                </div>

            </div>

        </form>

    </div>



    <!-- Action History -->

    <?php if (!empty($actions)): ?>

        <div class="action-form-card">

            <h5 class="mb-4">

                <i class="bi bi-clock-history me-2"></i>Action History

            </h5>

            <div class="timeline">

                <?php foreach ($actions as $action): ?>

                    <div class="timeline-item">

                        <div class="action-history-card">

                            <div class="d-flex justify-content-between align-items-start mb-2">

                                <div>

                                    <h6 class="mb-1">

                                        <i class="bi bi-calendar3 me-1"></i>

                                        <?= date('F d, Y', strtotime($action['action_date'])) ?>

                                    </h6>

                                    <small class="text-muted">

                                        Recorded on: <?= date('M d, Y H:i', strtotime($action['created_at'])) ?>

                                    </small>

                                </div>

                                <?php if ($action['file_path']): ?>

                                    <a href="<?= htmlspecialchars($action['file_path']) ?>" 

                                       target="_blank" class="btn btn-sm btn-outline-primary">

                                        <i class="bi bi-paperclip me-1"></i>View File

                                    </a>

                                <?php endif; ?>

                            </div>

                            <hr>

                            <p class="mb-2"><strong>Action Taken:</strong></p>

                            <p class="mb-2"><?= nl2br(htmlspecialchars($action['action_taken'])) ?></p>

                            <?php if ($action['remarks']): ?>

                                <p class="mb-2"><strong>Remarks:</strong></p>

                                <p class="text-muted"><?= nl2br(htmlspecialchars($action['remarks'])) ?></p>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endif; ?>

</div>



<?php include 'footer.php'; ?>


<?php
/**
 * OPD Slip Preview/Print Page
 */

$page_title = "OPD Slip";
require_once __DIR__ . '/header.php';

// Get patient ID
$patientId = intval($_GET['id'] ?? 0);
$isNew = isset($_GET['new']);

if (!$patientId) {
    header('Location: opd_register.php?error=' . urlencode('Invalid patient ID'));
    exit;
}

// Fetch patient data
$stmt = $pdo->prepare("SELECT * FROM opd_patients WHERE id = ?");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

if (!$patient) {
    header('Location: opd_register.php?error=' . urlencode('Patient not found'));
    exit;
}
?>

<div class="container py-4">
    <?php if ($isNew): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i>
        Patient registered successfully! Patient Number: <strong><?= htmlspecialchars($patient['patient_number']) ?></strong>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <!-- Action Buttons -->
            <div class="d-flex justify-content-between mb-3 no-print">
                <a href="opd_register.php" class="btn btn-outline-primary">
                    <i class="bi bi-plus-circle me-1"></i> New Patient
                </a>
                <button onclick="window.print()" class="btn btn-success">
                    <i class="bi bi-printer me-1"></i> Print Slip
                </button>
            </div>

            <!-- OPD Slip Card -->
            <div class="card shadow slip-card" id="opdSlip">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h4 class="mb-1">NAWARKHEL CLINIC</h4>
                    <small>OPD Registration Slip</small>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="patient-number-box">
                            <small class="text-muted d-block">Patient Number</small>
                            <h3 class="mb-0 text-primary fw-bold"><?= htmlspecialchars($patient['patient_number']) ?></h3>
                        </div>
                    </div>

                    <?php if ($patient['patient_image']): ?>
                    <div class="text-center mb-3">
                        <a href="<?= htmlspecialchars($patient['patient_image']) ?>" target="_blank" title="Click to view full image">
                            <img src="<?= htmlspecialchars($patient['patient_image']) ?>" 
                                 alt="Patient Photo" class="patient-photo rounded clickable-img">
                        </a>
                    </div>
                    <?php endif; ?>

                    <hr>

                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted" style="width: 40%;">Name:</th>
                                <td class="fw-bold"><?= htmlspecialchars($patient['name']) ?></td>
                            </tr>
                            <?php if ($patient['father_husband_name']): ?>
                            <tr>
                                <th class="text-muted">F/H Name:</th>
                                <td><?= htmlspecialchars($patient['father_husband_name']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($patient['age']): ?>
                            <tr>
                                <th class="text-muted">Age:</th>
                                <td><?= htmlspecialchars($patient['age']) ?> years</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($patient['cnic']): ?>
                            <tr>
                                <th class="text-muted">CNIC:</th>
                                <td>
                                    <?= htmlspecialchars($patient['cnic']) ?>
                                    <?php if ($patient['cnic_image']): ?>
                                        <br><small class="text-muted">CNIC Image:</small><br>
                                        <a href="<?= htmlspecialchars($patient['cnic_image']) ?>" target="_blank" title="Click to view CNIC image">
                                            <img src="<?= htmlspecialchars($patient['cnic_image']) ?>" 
                                                 alt="CNIC" class="img-thumbnail clickable-img mt-1" style="max-width: 120px;">
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($patient['address']): ?>
                            <tr>
                                <th class="text-muted">Address:</th>
                                <td><?= htmlspecialchars($patient['address']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th class="text-muted">Date:</th>
                                <td><?= date('d M Y', strtotime($patient['created_at'])) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Time:</th>
                                <td><?= date('h:i A', strtotime($patient['created_at'])) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-center text-muted small py-2">
                    <i class="bi bi-c-circle me-1"></i> Copyright by Nawarkhel Welfare Trust, Swabi
                </div>
            </div>

            <!-- Action Buttons Bottom -->
            <div class="d-grid gap-2 mt-4 no-print">
                <a href="opd_register.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle me-2"></i>Register Another Patient
                </a>
                <a href="opd_list.php" class="btn btn-outline-secondary">
                    <i class="bi bi-list me-2"></i>View All Patients
                </a>
            </div>
        </div>
    </div>
</div>

<style>
/* Print styles */
@media print {
    .no-print {
        display: none !important;
    }
    
    body {
        background: white !important;
    }
    
    .container {
        max-width: 100% !important;
        padding: 0 !important;
    }
    
    .slip-card {
        box-shadow: none !important;
        border: 2px solid #333 !important;
    }
    
    .card-header {
        background: #333 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    @page {
        size: 80mm auto;
        margin: 5mm;
    }
}

/* Screen styles */
.patient-number-box {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1rem 2rem;
    border-radius: 10px;
    display: inline-block;
}

.patient-photo {
    max-width: 100px;
    max-height: 100px;
    object-fit: cover;
    border: 3px solid #dee2e6;
}

.clickable-img {
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.clickable-img:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.slip-card {
    border: none;
    border-radius: 15px;
    overflow: hidden;
}

.slip-card .card-header {
    border-radius: 0;
}

.table th {
    font-weight: 500;
    vertical-align: top;
}

@media (max-width: 576px) {
    .patient-number-box h3 {
        font-size: 1.25rem;
    }
    
    .btn-lg {
        padding: 0.75rem 1rem;
        font-size: 1rem;
    }
}
</style>

<?php require_once __DIR__ . '/footer.php'; ?>

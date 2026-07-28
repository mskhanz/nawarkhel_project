<?php

require_once __DIR__ . '/db.php';

require_permission('warnings.create');

$page_title = 'Issue Warning Letter';

include 'header.php';



// Fetch all persons for dropdown

$persons = [];

try {

    $stmt = $pdo->query("SELECT id, full_name, cnic FROM persons ORDER BY full_name");

    $persons = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $persons = [];

}



// Fetch all violation types for dropdown

$violationTypes = [];

try {

    $stmt = $pdo->query("SELECT violation_id, title FROM violation_types ORDER BY title");

    $violationTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $violationTypes = [];

}



$success = '';

$error = '';



// Handle form submission

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_warning'])) {

    try {

        $person_id = (int)$_POST['person_id'];

        $violation_id = (int)$_POST['violation_id'];

        $reason = trim($_POST['reason']);

        $description = trim($_POST['description']);

        $severity = $_POST['severity'];

        $issued_by = trim($_POST['issued_by']);

        $date = $_POST['date'];

        

        // Validate inputs

        if (empty($person_id) || empty($violation_id) || empty($reason) || empty($severity) || empty($issued_by) || empty($date)) {

            throw new Exception("All required fields must be filled.");

        }

        

        // Insert warning into database

        $stmt = $pdo->prepare("INSERT INTO warnings (person_id, violation_id, reason, description, severity, issued_by, date) 

                               VALUES (?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([$person_id, $violation_id, $reason, $description, $severity, $issued_by, $date]);

        

        $warningId = $pdo->lastInsertId();

        $success = "Warning letter created successfully! ID: #$warningId";

        

    } catch (Exception $e) {

        $error = "Error: " . $e->getMessage();

    }

}

?>



<style>

    .warning-form-card {

        background: white;

        border-radius: 15px;

        box-shadow: 0 4px 20px rgba(0,0,0,0.1);

        padding: 2rem;

        margin-bottom: 2rem;

    }

    .form-section-title {

        font-size: 1.1rem;

        font-weight: 600;

        color: #dc3545;

        margin-bottom: 1rem;

        padding-bottom: 0.5rem;

        border-bottom: 2px solid #dc3545;

    }

    .severity-badge {

        display: inline-block;

        padding: 0.5rem 1rem;

        border-radius: 25px;

        font-weight: 500;

        margin: 0.25rem;

        cursor: pointer;

        transition: all 0.3s;

    }

    .severity-badge input[type="radio"] {

        display: none;

    }

    .severity-badge input[type="radio"]:checked + label {

        transform: scale(1.1);

        box-shadow: 0 4px 15px rgba(0,0,0,0.2);

    }

    .severity-minor { background-color: #ffc107; color: #000; }

    .severity-major { background-color: #ff9800; color: #fff; }

    .severity-final { background-color: #dc3545; color: #fff; }

    .btn-preview {

        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);

        border: none;

        color: white;

    }

    .btn-preview:hover {

        transform: translateY(-2px);

        box-shadow: 0 8px 20px rgba(0,0,0,0.2);

    }

</style>



<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="mb-0">

            <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Issue Warning Letter

        </h2>

        <div>

            <a href="warnings_list.php" class="btn btn-outline-primary me-2">

                <i class="bi bi-list-ul me-1"></i>View All Warnings

            </a>

            <a href="dashboard.php" class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-1"></i>Back to Dashboard

            </a>

        </div>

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



    <div class="warning-form-card">

        <form method="POST" action="warning_letter.php" id="warningForm">

            <div class="form-section-title">

                <i class="bi bi-person-fill me-2"></i>Person Information

            </div>

            

            <div class="row g-3 mb-4">

                <div class="col-md-6">

                    <label class="form-label">Select Person <span class="text-danger">*</span></label>

                    <select name="person_id" id="person_id" class="form-select" required>

                        <option value="">-- Select Person --</option>

                        <?php foreach ($persons as $person): ?>

                            <option value="<?= $person['id'] ?>">

                                <?= htmlspecialchars($person['full_name']) ?> 

                                (CNIC: <?= htmlspecialchars($person['cnic']) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                

                <div class="col-md-6">

                    <label class="form-label">Violation Type <span class="text-danger">*</span></label>

                    <select name="violation_id" id="violation_id" class="form-select" required>

                        <option value="">-- Select Violation Type --</option>

                        <?php foreach ($violationTypes as $type): ?>

                            <option value="<?= $type['violation_id'] ?>">

                                <?= htmlspecialchars($type['title']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>



            <div class="form-section-title">

                <i class="bi bi-file-text-fill me-2"></i>Warning Details

            </div>



            <div class="row g-3 mb-4">

                <div class="col-md-6">

                    <label class="form-label">Date of Warning <span class="text-danger">*</span></label>

                    <input type="date" name="date" id="date" class="form-control" 

                           value="<?= date('Y-m-d') ?>" required>

                </div>

                

                <div class="col-md-6">

                    <label class="form-label">Issued By <span class="text-danger">*</span></label>

                    <input type="text" name="issued_by" id="issued_by" class="form-control" 

                           placeholder="Name of the person issuing the warning" required>

                </div>



                <div class="col-md-12">

                    <label class="form-label">Severity Level <span class="text-danger">*</span></label>

                    <div class="d-flex gap-2">

                        <div class="severity-badge severity-minor">

                            <input type="radio" name="severity" value="Minor" id="severity_minor" required>

                            <label for="severity_minor">⚠️ Minor Warning</label>

                        </div>

                        <div class="severity-badge severity-major">

                            <input type="radio" name="severity" value="Major" id="severity_major">

                            <label for="severity_major">🔴 Major Warning</label>

                        </div>

                        <div class="severity-badge severity-final">

                            <input type="radio" name="severity" value="Final Warning" id="severity_final">

                            <label for="severity_final">🚨 Final Warning</label>

                        </div>

                    </div>

                </div>



                <div class="col-md-12">

                    <label class="form-label">Reason for Warning <span class="text-danger">*</span></label>

                    <textarea name="reason" id="reason" class="form-control" rows="3" 

                              placeholder="Brief description of the reason for this warning" required></textarea>

                </div>



                <div class="col-md-12">

                    <label class="form-label">Detailed Description</label>

                    <textarea name="description" id="description" class="form-control" rows="5" 

                              placeholder="Provide detailed information about the incident or violation"></textarea>

                </div>

            </div>



            <div class="d-flex gap-2 justify-content-end">

                <button type="button" class="btn btn-preview btn-lg" onclick="previewWarning()">

                    <i class="bi bi-eye me-2"></i>Preview & Download PDF

                </button>

                <button type="submit" name="save_warning" class="btn btn-danger btn-lg">

                    <i class="bi bi-save me-2"></i>Save Warning Letter

                </button>

            </div>

        </form>

    </div>

</div>



<script>

// Handle severity badge selection

document.querySelectorAll('.severity-badge').forEach(badge => {

    badge.addEventListener('click', function() {

        const radio = this.querySelector('input[type="radio"]');

        radio.checked = true;

        

        // Remove active class from all badges

        document.querySelectorAll('.severity-badge').forEach(b => {

            b.style.transform = 'scale(1)';

            b.style.boxShadow = 'none';

        });

        

        // Add active class to selected badge

        this.style.transform = 'scale(1.1)';

        this.style.boxShadow = '0 4px 15px rgba(0,0,0,0.2)';

    });

});



// Preview warning function

function previewWarning() {

    const form = document.getElementById('warningForm');

    

    // Validate required fields

    if (!form.checkValidity()) {

        form.reportValidity();

        return;

    }

    

    // Get form data

    const formData = new FormData(form);

    formData.append('preview', '1');

    

    // Open PDF in new window

    const params = new URLSearchParams(formData).toString();

    window.open('warning_letter_pdf.php?' + params, '_blank');

}

</script>



<?php include 'footer.php'; ?>


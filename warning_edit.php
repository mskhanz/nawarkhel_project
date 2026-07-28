<?php

require_once __DIR__ . '/db.php';

require_permission('warnings.edit');



$warning_id = $_GET['id'] ?? null;

if (!$warning_id) {

    header('Location: warnings_list.php');

    exit;

}



// Handle form submission

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $stmt = $pdo->prepare("UPDATE warnings SET 

                              person_id = ?,

                              violation_id = ?,

                              severity = ?,

                              description = ?,

                              date = ?

                              WHERE id = ?");

        

        $stmt->execute([

            $_POST['person_id'],

            $_POST['violation_id'],

            $_POST['severity'],

            $_POST['description'],

            $_POST['date'],

            $warning_id

        ]);

        

        $_SESSION['message'] = "Warning updated successfully!";

        header('Location: warnings_list.php');

        exit;

    } catch (Exception $e) {

        $error = "Error updating warning: " . $e->getMessage();

    }

}



// Fetch warning data

try {

    $stmt = $pdo->prepare("SELECT * FROM warnings WHERE id = ?");

    $stmt->execute([$warning_id]);

    $warning = $stmt->fetch(PDO::FETCH_ASSOC);

    

    if (!$warning) {

        header('Location: warnings_list.php');

        exit;

    }

} catch (Exception $e) {

    die("Error: " . $e->getMessage());

}



// Fetch persons

try {

    $stmt = $pdo->query("SELECT id, first_name, last_name, father_name, cnic FROM persons ORDER BY first_name");

    $persons = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $persons = [];

}



// Fetch violation types

try {

    $stmt = $pdo->query("SELECT violation_id, title FROM violation_types ORDER BY title");

    $violation_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $violation_types = [];

}



$page_title = 'Edit Warning';

include 'header.php';

?>



<style>

    .form-card {

        background: white;

        border-radius: 15px;

        padding: 2rem;

        box-shadow: 0 4px 15px rgba(0,0,0,0.1);

    }

</style>



<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="mb-0">

            <i class="bi bi-pencil-square text-warning me-2"></i>Edit Warning #<?= htmlspecialchars($warning_id) ?>

        </h2>

        <a href="warnings_list.php" class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-1"></i>Back to List

        </a>

    </div>



    <?php if (isset($error)): ?>

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>



    <div class="form-card">

        <form method="POST" id="editWarningForm">

            <div class="row g-3">

                <!-- Person Selection -->

                <div class="col-md-6">

                    <label for="person_id" class="form-label">Person <span class="text-danger">*</span></label>

                    <select class="form-select" id="person_id" name="person_id" required>

                        <option value="">Select Person</option>

                        <?php foreach ($persons as $person): ?>

                            <option value="<?= $person['id'] ?>" <?= $person['id'] == $warning['person_id'] ? 'selected' : '' ?>>

                                <?= htmlspecialchars($person['first_name'] . ' ' . $person['last_name']) ?>

                                (<?= htmlspecialchars($person['cnic']) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>



                <!-- Violation Type -->

                <div class="col-md-6">

                    <label for="violation_id" class="form-label">Violation Type <span class="text-danger">*</span></label>

                    <select class="form-select" id="violation_id" name="violation_id" required>

                        <option value="">Select Violation Type</option>

                        <?php foreach ($violation_types as $vt): ?>

                            <option value="<?= $vt['violation_id'] ?>" <?= $vt['violation_id'] == $warning['violation_id'] ? 'selected' : '' ?>>

                                <?= htmlspecialchars($vt['title']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>



                <!-- Severity -->

                <div class="col-md-6">

                    <label for="severity" class="form-label">Severity Level <span class="text-danger">*</span></label>

                    <select class="form-select" id="severity" name="severity" required>

                        <option value="">Select Severity</option>

                        <option value="Minor" <?= $warning['severity'] == 'Minor' ? 'selected' : '' ?>>

                            Minor Warning

                        </option>

                        <option value="Major" <?= $warning['severity'] == 'Major' ? 'selected' : '' ?>>

                            Major Warning

                        </option>

                        <option value="Final Warning" <?= $warning['severity'] == 'Final Warning' ? 'selected' : '' ?>>

                            Final Warning

                        </option>

                    </select>

                </div>



                <!-- Date -->

                <div class="col-md-6">

                    <label for="date" class="form-label">Warning Date <span class="text-danger">*</span></label>

                    <input type="date" class="form-control" id="date" name="date" 

                           value="<?= htmlspecialchars($warning['date']) ?>" required>

                </div>



                <!-- Description -->

                <div class="col-md-12">

                    <label for="description" class="form-label">Description <span class="text-danger">*</span></label>

                    <textarea class="form-control" id="description" name="description" 

                              rows="6" required><?= htmlspecialchars($warning['description']) ?></textarea>

                    <small class="text-muted">Provide detailed information about the violation</small>

                </div>



                <!-- Buttons -->

                <div class="col-md-12">

                    <hr class="my-4">

                    <button type="submit" class="btn btn-warning btn-lg px-5">

                        <i class="bi bi-check-circle me-2"></i>Update Warning

                    </button>

                    <a href="warnings_list.php" class="btn btn-outline-secondary btn-lg px-5 ms-2">

                        Cancel

                    </a>

                </div>

            </div>

        </form>

    </div>

</div>



<?php include 'footer.php'; ?>


<?php
require __DIR__ . '/db.php';

function post($key, $default=null){ return $_POST[$key] ?? $default; }

// Check for CNIC duplicate before processing
$cnic = post('cnic');
if (!empty($cnic)) {
    $stmt = $pdo->prepare("SELECT id FROM persons WHERE cnic = ?");
    $stmt->execute([$cnic]);
    $existingPerson = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingPerson) {
        // CNIC already exists, redirect to the existing record
        header("Location: user_view.php?id=" . $existingPerson['id']);
        exit;
    }
}

$pdo->beginTransaction();
try {
    // Handle file upload for photo
    $photoPath = null;
    if (!empty($_FILES['photo']['name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) throw new RuntimeException("Invalid photo format.");
        if ($_FILES['photo']['size'] > 5 * 1024 * 1024) throw new RuntimeException("Photo too large (max 5MB).");
        $fname = uniqid('photo_', true) . '.' . $ext;
        $dest = UPLOAD_DIR . '/' . $fname;
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) throw new RuntimeException("Failed to save photo.");
        $photoPath = 'uploads/' . $fname;
    }

    // Insert into persons table
    $stmt = $pdo->prepare("INSERT INTO persons (full_name, father_name, grandfather_name, dob, place_of_birth, cnic, gender, blood_group, religion_sect, marital_status, village_id, current_address, contact_no, email, photo_path)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([post('full_name'), post('father_name'), post('grandfather_name'), post('dob') ?: null, post('pob'), post('cnic'), post('gender') ?: 'Male', post('blood_group'), post('religion_sect'), post('marital_status') ?: null, post('village_id') ?: null, post('current_address'), post('contact_no'), post('email'), $photoPath]);
    $personId = (int)$pdo->lastInsertId();

    // Insert into education_levels table
    if (isset($_POST['education_levels'])) {
        foreach ($_POST['education_levels'] as $educationLevelId) {
            $stmt = $pdo->prepare("INSERT INTO person_education (person_id, education_level_id) VALUES (?, ?)");
            $stmt->execute([$personId, $educationLevelId]);
        }
    }

    // Insert into specialization table
    if (!empty($_POST['specialization_id'])) {
        $specializationId = $_POST['specialization_id'];
        $stmt = $pdo->prepare("INSERT INTO person_specialization (person_id, specialization_id) VALUES (?, ?)");
        $stmt->execute([$personId, $specializationId]);
    }

    if (!empty($_POST['person_specialization'])) {
        $specializationOther = $_POST['person_specialization'];
        $stmt = $pdo->prepare("INSERT INTO person_specialization (person_id,other_text) VALUES (?, ?)");
        $stmt->execute([$personId, $specializationOther]);
    }

    // Insert into occupations table
    if (isset($_POST['occupations'])) {
        foreach ($_POST['occupations'] as $occupationId) {
            $stmt = $pdo->prepare("INSERT INTO person_occupations (person_id, occupation_id) VALUES (?, ?)");
            $stmt->execute([$personId, $occupationId]);
        }
    }

    if (!empty($_POST['occupation_other'])) {
        $occupationOther = $_POST['occupation_other'];
        $stmt = $pdo->prepare("INSERT INTO person_occupations (person_id, other_text) VALUES (?, ?)");
        $stmt->execute([$personId, $occupationOther]);
    }

    // Insert children information
    if (isset($_POST['children'])) {
        foreach ($_POST['children']['name'] as $key => $name) {
            $gender = $_POST['children']['gender'][$key] ?? null;
            $dob = $_POST['children']['dob'][$key] ?? null;
            $ageGroup = $_POST['children']['age_group'][$key] ?? null;
            $education = $_POST['children']['education'][$key] ?? null;
            $occupation = $_POST['children']['occupation'][$key] ?? null;
            $maritalStatus = $_POST['children']['marital_status'][$key] ?? null;

            $stmt = $pdo->prepare("INSERT INTO children (person_id, name, gender, dob, age_group, education, occupation, marital_status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$personId, $name, $gender, $dob, $ageGroup, $education, $occupation, $maritalStatus]);
        }
    }
// Lineage (generic)
  if (!empty($_POST['lineage']) && is_array($_POST['lineage'])) {
    $ins = $pdo->prepare("INSERT INTO relatives (person_id, relation, name, village_id) VALUES (?,?,?,?)");
    foreach ($_POST['lineage'] as $relation => $data) {
      $name = trim($data['name'] ?? '');
      $villageId = !empty($data['village_id']) ? (int)$data['village_id'] : null;
      if ($name !== '') {
        $ins->execute([$personId, $relation, $name, $villageId]);
      }
    }
  }

    // Insert spouse information
    if (!empty($_POST['sp_full_name'])) {
        $stmt = $pdo->prepare("INSERT INTO spouses (person_id, full_name, father_name, dob, education, occupation, marriage_date, sp_village) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([ $personId, post('sp_full_name'), post('sp_father_name'), post('sp_dob'), post('sp_education'), post('sp_occupation'), post('sp_marriage_date'), post('sp_village') ]);
    }

    // Insert property information
   // Insert property information into person_properties table
if (!empty($_POST['agri_has']) || !empty($_POST['house_has']) || !empty($_POST['shop_has']) || !empty($_POST['other_property'])) {
    // Agriculture property
    if (!empty($_POST['agri_has'])) {
        $stmt = $pdo->prepare("INSERT INTO properties (person_id, type, has_property, area_value, area_unit, location_details, details) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $personId, 
            'Agricultural Land', 
            post('agri_has'), 
            post('agri_area'), 
            post('agri_unit'), 
            null, 
            null
        ]);
    }

    // House property
    if (!empty($_POST['house_has'])) {
        $stmt = $pdo->prepare("INSERT INTO properties (person_id, type, has_property, area_value, area_unit, location_details, details) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $personId, 
            'House', 
            post('house_has'), 
            null, 
            null, 
            post('house_loc'), 
            null
        ]);
    }

    // Shop/Business property
    if (!empty($_POST['shop_has'])) {
        $stmt = $pdo->prepare("INSERT properties (person_id, type, has_property, area_value, area_unit, location_details, details) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $personId, 
            'Shop/Business', 
            post('shop_has'), 
            null, 
            null, 
            post('shop_details'), 
            null
        ]);
    }

    // Other property
    if (!empty($_POST['other_property'])) {
        $stmt = $pdo->prepare("INSERT INTO properties (person_id, type, has_property, area_value, area_unit, location_details, details) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $personId, 
            'Other Property', 
            1,  // Assuming '1' means true or that the person has the property
            null, 
            null, 
            null, 
            post('other_property')
        ]);
    }
}


    // Insert lineage information
    if (isset($_POST['lineage'])) {
        foreach ($_POST['lineage'] as $relation => $data) {
            if (!empty($data['name']) && !empty($data['village_id'])) {
                $stmt = $pdo->prepare("INSERT INTO person_lineage (person_id, relation, name, village_id) 
                                       VALUES (?, ?, ?, ?)");
                $stmt->execute([$personId, $relation, $data['name'], $data['village_id']]);
            }
        }
    }

    // Insert health information
    if (!empty($_POST['hereditary_diseases'])) {
        $stmt = $pdo->prepare("INSERT INTO health_records (person_id, hereditary_diseases, disease_details, consanguinity, general_health) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$personId, post('hereditary_diseases'), post('disease_details'), post('consanguinity'), post('general_health')]);
    }

    // Insert community contribution
    if (!empty($_POST['jirga_participation'])) {
        $stmt = $pdo->prepare("INSERT INTO community_contrib (person_id, jirga_participation, political_affiliation, social_work) 
                               VALUES (?, ?, ?, ?)");
        $stmt->execute([$personId, post('jirga_participation'), post('political_affiliation'), post('social_work')]);
    }

    // Insert verification & signatures information
    $stmt = $pdo->prepare("INSERT INTO verifications (person_id, applicant_signature, application_date, verified_by, signature_stamp) 
                           VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$personId, post('applicant_signature'), post('application_date'), post('verified_by'), post('signature_stamp')]);

    // Commit transaction
    $pdo->commit();

    // Display success message
    echo "<!doctype html><html><head><meta charset='utf-8'><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'><title>Submitted</title></head><body class='bg-light'>
    <div class='container py-5'>
        <div class='alert alert-success'>
            <h4 class='alert-heading'>Saved!</h4>
            <p>Application ID: <strong>#{$personId}</strong> has been recorded.</p><hr>
            <a class='btn btn-primary' href='index.php'>Submit another</a>
        </div>
    </div></body></html>";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo "<pre style='white-space:pre-wrap;color:#b00;'>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
?>

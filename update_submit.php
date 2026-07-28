<?php
require __DIR__ . '/db.php';
// Removed permission check - person editing now open to all authenticated users

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("Invalid ID");

function post($k){ return $_POST[$k] ?? null; }

try {
    $pdo->beginTransaction();

    // Handle photo update
    $photoPath = null;
    if (!empty($_FILES['photo']['name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $fname = uniqid('photo_',true).'.'.$ext;
        $dest = UPLOAD_DIR.'/'.$fname;
        move_uploaded_file($_FILES['photo']['tmp_name'],$dest);
        $photoPath = 'uploads/'.$fname;
    }

    $sql = "UPDATE persons SET full_name=?, father_name=?, grandfather_name=?, dob=?, place_of_birth=?, cnic=?, gender=?, blood_group=?, religion_sect=?, marital_status=?, village_id=?, current_address=?, contact_no=?, email=?".($photoPath?", photo_path=?":"")." WHERE id=?";
    $data = [post('full_name'),post('father_name'),post('grandfather_name'),post('dob'),post('pob'),post('cnic'),post('gender'),post('blood_group'),post('religion_sect'),post('marital_status'),post('village_id'),post('current_address'),post('contact_no'),post('email')];
    if ($photoPath) $data[]=$photoPath;
    $data[]=$id;
    $pdo->prepare($sql)->execute($data);

    // Update education
    $pdo->prepare("DELETE FROM person_education WHERE person_id=?")->execute([$id]);
    if (!empty($_POST['education_levels'])) {
        $stmt = $pdo->prepare("INSERT INTO person_education (person_id,education_level_id) VALUES (?,?)");
        foreach($_POST['education_levels'] as $eid){
            $stmt->execute([$id,$eid]);
        }
    }

    // Update occupations
    $pdo->prepare("DELETE FROM person_occupations WHERE person_id=?")->execute([$id]);
    if (!empty($_POST['occupations'])) {
        $stmt = $pdo->prepare("INSERT INTO person_occupations (person_id,occupation_id) VALUES (?,?)");
        foreach($_POST['occupations'] as $oid){
            $stmt->execute([$id,$oid]);
        }
    }

    // Update spouse information
    // First check if spouse record exists
    $spouseCheck = $pdo->prepare("SELECT person_id FROM spouses WHERE person_id=?");
    $spouseCheck->execute([$id]);
    $spouseExists = $spouseCheck->fetch();

    // Update spouse information if provided
    if (!empty(post('spouse_full_name'))) {
        $spouseData = [
            post('spouse_full_name'),
            post('spouse_father_name'),
            post('spouse_dob'),
            post('spouse_education'),
            post('spouse_occupation'),
            post('spouse_marriage_date'),
            post('spouse_village'),
            $id
        ];

        if ($spouseExists) {
            // Update existing spouse record
            $sql = "UPDATE spouses SET 
                    full_name=?, 
                    father_name=?, 
                    dob=?, 
                    education=?, 
                    occupation=?, 
                    marriage_date=?, 
                    sp_village=? 
                    WHERE person_id=?";
        } else {
            // Insert new spouse record
            $sql = "INSERT INTO spouses 
                    (full_name, father_name, dob, education, occupation, marriage_date, sp_village, person_id) 
                    VALUES (?,?,?,?,?,?,?,?)";
        }
        $pdo->prepare($sql)->execute($spouseData);
    }

    // Update community contributions
    $communityCheck = $pdo->prepare("SELECT person_id FROM community_contrib WHERE person_id=?");
    $communityCheck->execute([$id]);
    $communityExists = $communityCheck->fetch();

    $communityData = [
        post('jirga_participation'),
        post('political_affiliation'),
        post('social_work'),
        $id
    ];

    if ($communityExists) {
        // Update existing community record
        $sql = "UPDATE community_contrib SET 
                jirga_participation=?, 
                political_affiliation=?, 
                social_work=? 
                WHERE person_id=?";
    } else {
        // Insert new community record
        $sql = "INSERT INTO community_contrib 
                (jirga_participation, political_affiliation, social_work, person_id) 
                VALUES (?,?,?,?)";
    }
    $pdo->prepare($sql)->execute($communityData);

    // Update verification information
    $verificationCheck = $pdo->prepare("SELECT person_id FROM verifications WHERE person_id=?");
    $verificationCheck->execute([$id]);
    $verificationExists = $verificationCheck->fetch();

    if (!empty(post('application_date')) || !empty(post('verified_by')) || !empty(post('signature_stamp'))) {
        $verificationData = [
            post('application_date'),
            post('verified_by'),
            post('signature_stamp'),
            $id
        ];

        if ($verificationExists) {
            // Update existing verification record
            $sql = "UPDATE verifications SET 
                    application_date=?, 
                    verified_by=?, 
                    signature_stamp=? 
                    WHERE person_id=?";
        } else {
            // Insert new verification record
            $sql = "INSERT INTO verifications 
                    (application_date, verified_by, signature_stamp, person_id) 
                    VALUES (?,?,?,?)";
        }
        $pdo->prepare($sql)->execute($verificationData);
    }

    $pdo->commit();
    header("Location: confirm.php?id=".$id);
} catch(Throwable $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: ".htmlspecialchars($e->getMessage());
}
?>

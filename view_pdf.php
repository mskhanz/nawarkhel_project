<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("Invalid ID");

// Fetch person with Father and Grandfather from relatives
$stmt = $pdo->prepare("SELECT 
  p.*,
  MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS Father,
  MAX(CASE WHEN rv.relation = '3rd Generation  (Grandfather)' THEN rv.name END) AS GrandFather,
  v.name AS village
FROM persons p
LEFT JOIN villages v ON p.village_id = v.id
LEFT JOIN relatives rv ON rv.person_id = p.id
WHERE p.id =?
GROUP BY p.id;");
$stmt->execute([$id]);
$person = $stmt->fetch();
if (!$person) die("Record not found");

// Fetch education, specialization and occupation
$education = $pdo->prepare("SELECT 
  p.*,
  GROUP_CONCAT(DISTINCT el.name ORDER BY el.name SEPARATOR ', ') AS education_levels,
  GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ', ') AS specializations,
  GROUP_CONCAT(DISTINCT o.`name` ORDER BY o.name SEPARATOR ', ') AS occupations,
  op.`other_text`
FROM persons p
LEFT JOIN person_education pe ON p.id = pe.person_id
LEFT JOIN education_levels el ON pe.education_level_id = el.id
LEFT JOIN person_specialization sp ON p.id = sp.person_id
LEFT JOIN specializations s ON s.id = sp.specialization_id
LEFT JOIN `person_occupations` op ON p.id = op.person_id
LEFT JOIN occupations o ON o.id = op.`occupation_id`
WHERE p.id =?
GROUP BY p.id;");
$education->execute([$id]);
$education = $education->fetch();

// Fetch spouse, children, etc.
$spouse = $pdo->prepare("SELECT * FROM spouses WHERE person_id=?");
$spouse->execute([$id]);
$spouse = $spouse->fetch();

$children = $pdo->prepare("SELECT * FROM children WHERE person_id=?");
$children->execute([$id]);
$children = $children->fetchAll();

$relatives = $pdo->prepare("SELECT r.*, v.name as village_name FROM relatives r LEFT JOIN villages v ON r.village_id=v.id WHERE person_id=?");
$relatives->execute([$id]);
$relatives = $relatives->fetchAll();

$background = $pdo->prepare("SELECT * FROM family_background WHERE person_id=?");
$background->execute([$id]);
$background = $background->fetch();

$health = $pdo->prepare("SELECT * FROM health_records WHERE person_id=?");
$health->execute([$id]);
$health = $health->fetch();

$contrib = $pdo->prepare("SELECT * FROM community_contrib WHERE person_id=?");
$contrib->execute([$id]);
$contrib = $contrib->fetch();

$verify = $pdo->prepare("SELECT * FROM verifications WHERE person_id=?");
$verify->execute([$id]);
$verify = $verify->fetch();

// Calculate age from DOB
function calculateAge($dob) {
    if (empty($dob)) return '';
    $dobDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($dobDate)->y;
    return $age;
}

// Calculate years since marriage
function calculateMarriageYears($marriageDate) {
    if (empty($marriageDate)) return '';
    $mDate = new DateTime($marriageDate);
    $today = new DateTime();
    $years = $today->diff($mDate)->y;
    return $years;
}


// --- PDF Generation ---
$pdf = new FPDF();
$pdf->AddPage();

// Header
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Nawarkhel Family Record',0,1,'C');
$pdf->Ln(5);

// Personal Information Section
$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(230, 230, 230);
$pdf->Cell(0,8,'Personal Information',0,1,'L',true);
$pdf->Ln(2);

// Add photo if exists
if (!empty($person['photo_path']) && file_exists($person['photo_path'])) {
    $pdf->Image($person['photo_path'], 10, $pdf->GetY(), 30, 38);
    $pdf->SetX(45);
}

$pdf->SetFont('Arial','',11);
$age = calculateAge($person['dob']);
$ageText = $age ? " (Age: $age years)" : "";

$personalInfo = "Name: {$person['full_name']}\n";
$personalInfo .= "Father: {$person['Father']}\n";
$personalInfo .= "Grandfather: {$person['GrandFather']}\n";
$personalInfo .= "DOB: {$person['dob']}{$ageText}\n";
$personalInfo .= "Village: {$person['village']}\n";
$personalInfo .= "Contact: {$person['contact_no']}\n";
$personalInfo .= "Email: {$person['email']}";

$pdf->MultiCell(0,6,$personalInfo);
$pdf->Ln(5);

// Education Section
if ($education && ($education['education_levels'] || $education['specializations'] || $education['occupations'])) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Education & Occupation',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',11);
    
    $eduInfo = "";
    if ($education['education_levels']) {
        $eduInfo .= "Qualification: {$education['education_levels']}\n";
    }
    if ($education['specializations']) {
        $eduInfo .= "Specialization Area: {$education['specializations']}\n";
    }
    if ($education['occupations']) {
        $eduInfo .= "Occupation: {$education['occupations']}";
        if ($education['other_text']) {
            $eduInfo .= " - {$education['other_text']}";
        }
    }
    
    if ($eduInfo) {
        $pdf->MultiCell(0,6,$eduInfo);
    }
    $pdf->Ln(5);
}

// Spouse Section
if ($spouse) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Spouse',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',11);
    
    $spouseAge = calculateAge($spouse['dob']);
    $spouseAgeText = $spouseAge ? " (Age: $spouseAge years)" : "";
    
    $marriageYears = calculateMarriageYears($spouse['marriage_date']);
    $marriageText = $marriageYears ? " (Married since $marriageYears years ago)" : "";
    
    $spouseInfo = "Name: {$spouse['full_name']}\n";
    $spouseInfo .= "Father: {$spouse['father_name']}\n";
    $spouseInfo .= "DOB: {$spouse['dob']}{$spouseAgeText}\n";
    $spouseInfo .= "Marriage Date: {$spouse['marriage_date']}{$marriageText}\n";
    $spouseInfo .= "Education: {$spouse['education']}\n";
    $spouseInfo .= "Occupation: {$spouse['occupation']}\n";
    $spouseInfo .= "Village/Town of Origin: {$spouse['sp_village']}";
    
    $pdf->MultiCell(0,6,$spouseInfo);
    $pdf->Ln(5);
}

// Children Section
if ($children) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Children',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',10);
    
    // Table header
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(35,6,'Name',1);
    $pdf->Cell(15,6,'Gender',1);
    $pdf->Cell(25,6,'DOB',1);
    $pdf->Cell(25,6,'Age Group',1);
    $pdf->Cell(35,6,'Education',1);
    $pdf->Cell(30,6,'Occupation',1);
    $pdf->Cell(25,6,'Status',1);
    $pdf->Ln();
    
    // Table content
    $pdf->SetFont('Arial','',9);
    foreach ($children as $c) {
        $pdf->Cell(35,6,$c['name'],1);
        $pdf->Cell(15,6,$c['gender'],1);
        $pdf->Cell(25,6,$c['dob'],1);
        $pdf->Cell(25,6,$c['age_group'],1);
        $pdf->Cell(35,6,$c['education'],1);
        $pdf->Cell(30,6,$c['occupation'],1);
        $pdf->Cell(25,6,$c['marital_status'],1);
        $pdf->Ln();
    }
    $pdf->Ln(5);
}

// Family Lineage Section
if ($relatives) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Family Lineage',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',10);
    
    // Table header
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(60,6,'Relation',1);
    $pdf->Cell(130,6,'Name',1);
   // $pdf->Cell(60,6,'Village',1);
    $pdf->Ln();
    
    // Table content
    $pdf->SetFont('Arial','',9);
    foreach ($relatives as $r) {
        $pdf->Cell(60,6,$r['relation'],1);
        $pdf->Cell(130,6,$r['name'],1);
        //$pdf->Cell(60,6,$r['village_name'] ?? '',1);
        $pdf->Ln();
    }
    $pdf->Ln(5);
}

// Family Background Section
if ($background) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Family Background',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',11);
    
    $bgInfo = "";
    if ($background['customs']) {
        $bgInfo .= "Customs: {$background['customs']}\n";
    }
    if ($background['migration_history']) {
        $bgInfo .= "Migration: {$background['migration_history']}\n";
    }
    if ($background['clan_branch']) {
        $bgInfo .= "Clan/Branch: {$background['clan_branch']}";
    }
    
    if ($bgInfo) {
        $pdf->MultiCell(0,6,$bgInfo);
    }
    $pdf->Ln(5);
}

// Health Section
if ($health) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Health',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',11);
    
    $healthInfo = "Hereditary Diseases: " . ($health['hereditary_diseases'] ? 'Yes' : 'No') . "\n";
    if ($health['disease_details']) {
        $healthInfo .= "Details: {$health['disease_details']}\n";
    }
    $healthInfo .= "Blood Relation Marriages: " . ($health['consanguinity'] ? 'Yes' : 'No') . "\n";
    if ($health['general_health']) {
        $healthInfo .= "General Health: {$health['general_health']}";
    }
    
    $pdf->MultiCell(0,6,$healthInfo);
    $pdf->Ln(5);
}

// Community Contributions Section
if ($contrib) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Community Contributions',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',11);
    
    $contribInfo = "Jirga/Local Council: " . ($contrib['jirga_participation'] ? 'Yes' : 'No') . "\n";
    if ($contrib['political_affiliation']) {
        $contribInfo .= "Political Affiliation: {$contrib['political_affiliation']}\n";
    }
    if ($contrib['social_work']) {
        $contribInfo .= "Social Work: {$contrib['social_work']}";
    }
    
    $pdf->MultiCell(0,6,$contribInfo);
    $pdf->Ln(5);
}

// Verification Section
if ($verify) {
    $pdf->SetFont('Arial','B',12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(0,8,'Verification',0,1,'L',true);
    $pdf->Ln(2);
    $pdf->SetFont('Arial','',11);
    
    $verifyInfo = "";
    if ($verify['verified_by']) {
        $verifyInfo .= "Verified by: {$verify['verified_by']}\n";
    }
    if ($verify['signature_stamp']) {
        $verifyInfo .= "Mobile No: {$verify['signature_stamp']}\n";
    }
    if ($verify['application_date']) {
        $verifyInfo .= "Date: {$verify['application_date']}";
    }
    
    if ($verifyInfo) {
        $pdf->MultiCell(0,6,$verifyInfo);
    }
}

$pdf->Output("D","record_{$id}.pdf");

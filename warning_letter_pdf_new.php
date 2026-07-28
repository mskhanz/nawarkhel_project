<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';

require_once __DIR__ . '/lib/fpdf/fpdf.php';



// Get warning details

$warningId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$preview = isset($_GET['preview']) ? true : false;



// If preview mode, get data from GET parameters

if ($preview) {

    $person_id = isset($_GET['person_id']) ? (int)$_GET['person_id'] : 0;

    $violation_id = isset($_GET['violation_id']) ? (int)$_GET['violation_id'] : 0;

    $reason = isset($_GET['reason']) ? $_GET['reason'] : '';

    $description = isset($_GET['description']) ? $_GET['description'] : '';

    $severity = isset($_GET['severity']) ? $_GET['severity'] : '';

    $issued_by = isset($_GET['issued_by']) ? $_GET['issued_by'] : '';

    $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

    

    // Fetch person details

    $stmt = $pdo->prepare("SELECT full_name, cnic, current_address FROM persons WHERE id = ?");

    $stmt->execute([$person_id]);

    $person = $stmt->fetch();

    

    // Fetch violation type

    $stmt = $pdo->prepare("SELECT title FROM violation_types WHERE violation_id = ?");

    $stmt->execute([$violation_id]);

    $violation = $stmt->fetch();

    

} else {

    // Fetch from database

    if ($warningId <= 0) die("Invalid warning ID");

    

    $stmt = $pdo->prepare("SELECT w.*, p.full_name, p.cnic, p.current_address, vt.title as violation_title 

                           FROM warnings w

                           JOIN persons p ON w.person_id = p.id

                           JOIN violation_types vt ON w.violation_id = vt.violation_id

                           WHERE w.id = ?");

    $stmt->execute([$warningId]);

    $warning = $stmt->fetch();

    

    if (!$warning) die("Warning not found");

    

    $person = [

        'full_name' => $warning['full_name'],

        'cnic' => $warning['cnic'],

        'current_address' => $warning['current_address']

    ];

    $violation = ['title' => $warning['violation_title']];

    $reason = $warning['reason'];

    $description = $warning['description'];

    $severity = $warning['severity'];

    $issued_by = $warning['issued_by'];

    $date = $warning['date'];

}



// Extended PDF class with Urdu/UTF-8 support

class WarningLetterPDF extends FPDF {

    

    function Header() {

        // Logo or header

        $this->SetFont('Arial', 'B', 20);

        $this->SetTextColor(220, 53, 69);

        $this->Cell(0, 15, 'OFFICIAL WARNING LETTER', 0, 1, 'C');

        $this->SetTextColor(0, 0, 0);

        $this->Ln(5);

    }

    

    function Footer() {

        $this->SetY(-15);

        $this->SetFont('Arial', 'I', 8);

        $this->SetTextColor(128, 128, 128);

        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');

    }

    

    // Detect if text contains Urdu/Arabic characters

    function isUrduText($text) {

        // Check for Arabic/Urdu Unicode range (U+0600 to U+06FF)

        return preg_match('/[\x{0600}-\x{06FF}]/u', $text);

    }

    

    // MultiCell with automatic font switching for Urdu support

    function WriteText($w, $h, $txt, $border=0, $align='L', $fill=false) {

        if ($this->isUrduText($txt)) {

            // Use DejaVu Sans for Urdu/Arabic text

            $this->AddFont('DejaVu','','dejavusans.php');

            $this->SetFont('DejaVu','',11);

            // Note: For proper RTL display, text should be pre-processed

            // For now, we'll display it as-is with UTF-8 support

            $this->MultiCell($w, $h, $txt, $border, $align, $fill);

        } else {

            // Use Arial for English text

            $this->SetFont('Arial','',11);

            $this->MultiCell($w, $h, $txt, $border, $align, $fill);

        }

    }

    

    // Simple MultiCell wrapper for mixed content

    function WriteMultiCell($w, $h, $txt, $border=0, $align='L', $fill=false) {

        // Add UTF-8 font support

        $this->AddFont('DejaVu','','dejavusans.php');

        $this->SetFont('DejaVu','',11);

        $this->MultiCell($w, $h, $txt, $border, $align, $fill);

    }

}



$pdf = new WarningLetterPDF();

$pdf->AddPage();

$pdf->SetAutoPageBreak(true, 20);



// Add DejaVu font for UTF-8 support

$pdf->AddFont('DejaVu','','dejavusans.php');



// Date

$pdf->SetFont('Arial', '', 11);

$pdf->Cell(0, 8, 'Date: ' . date('F d, Y', strtotime($date)), 0, 1, 'R');

$pdf->Ln(5);



// Recipient Information

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(0, 8, 'To:', 0, 1);

$pdf->SetFont('Arial', '', 11);

$pdf->Cell(0, 6, $person['full_name'], 0, 1);

$pdf->Cell(0, 6, 'CNIC: ' . $person['cnic'], 0, 1);

$pdf->MultiCell(0, 6, 'Address: ' . $person['current_address']);

$pdf->Ln(5);



// Subject

$pdf->SetFont('Arial', 'B', 12);

$pdf->Cell(0, 8, 'Subject: ' . strtoupper($severity), 0, 1);

$pdf->Ln(3);



// Severity Badge

$pdf->SetFont('Arial', 'B', 11);

if ($severity === 'Minor') {

    $pdf->SetFillColor(255, 193, 7);

    $pdf->SetTextColor(0, 0, 0);

} elseif ($severity === 'Major') {

    $pdf->SetFillColor(255, 152, 0);

    $pdf->SetTextColor(255, 255, 255);

} else {

    $pdf->SetFillColor(220, 53, 69);

    $pdf->SetTextColor(255, 255, 255);

}

$pdf->Cell(50, 8, $severity, 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);

$pdf->Ln(3);



// Violation Type

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(50, 7, 'Violation Type:', 0, 0);

$pdf->SetFont('Arial', '', 11);

$pdf->MultiCell(0, 7, $violation['title']);

$pdf->Ln(3);



// Body

$pdf->SetFont('Arial', '', 11);

$pdf->MultiCell(0, 6, "Dear " . $person['full_name'] . ",");

$pdf->Ln(3);



$pdf->MultiCell(0, 6, "This letter serves as an official " . strtolower($severity) . " regarding the following matter:");

$pdf->Ln(3);



// Reason for Warning - WITH URDU SUPPORT

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(0, 7, 'Reason for Warning:', 0, 1);

$pdf->WriteMultiCell(0, 6, $reason);

$pdf->Ln(3);



// Detailed Description - WITH URDU SUPPORT

if (!empty($description)) {

    $pdf->SetFont('Arial', 'B', 11);

    $pdf->Cell(0, 7, 'Detailed Description:', 0, 1);

    $pdf->WriteMultiCell(0, 6, $description);

    $pdf->Ln(3);

}



// Consequences

$pdf->SetFont('Arial', '', 11);

if ($severity === 'Final Warning') {

    $pdf->MultiCell(0, 6, "This is your FINAL WARNING. Any further violations will result in immediate action including potential termination of membership or privileges.");

} elseif ($severity === 'Major') {

    $pdf->MultiCell(0, 6, "This is a serious matter. Repeated violations will result in more severe consequences, including a final warning or termination of membership.");

} else {

    $pdf->MultiCell(0, 6, "We expect this matter to be resolved immediately. Further violations may result in more serious disciplinary action.");

}

$pdf->Ln(5);



// Closing

$pdf->MultiCell(0, 6, "We trust that you will take immediate steps to address this matter and prevent future occurrences.");

$pdf->Ln(5);



$pdf->MultiCell(0, 6, "Sincerely,");

$pdf->Ln(3);



// Signature

$pdf->SetFont('Arial', 'B', 11);

$pdf->Cell(0, 6, $issued_by, 0, 1);

$pdf->SetFont('Arial', '', 10);

$pdf->Cell(0, 6, 'Authorized Signatory', 0, 1);

$pdf->Ln(10);



// Footer note

$pdf->SetFont('Arial', 'I', 9);

$pdf->SetTextColor(128, 128, 128);

$pdf->MultiCell(0, 5, "This is an official warning letter. Please acknowledge receipt and take necessary corrective actions. For any queries, please contact the administration office.");



// Output PDF

if ($preview) {

    $pdf->Output('I', 'warning_preview.pdf');

} else {

    $pdf->Output('D', 'warning_letter_' . $warningId . '.pdf');

}

?>


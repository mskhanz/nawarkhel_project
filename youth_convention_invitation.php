<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';

$registrationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($registrationId <= 0) {
    die("Invalid registration ID");
}

// Fetch registration details
try {
    $stmt = $pdo->prepare("
        SELECT 
            r.*,
            p.full_name,
            p.cnic,
            p.contact_no,
            p.photo_path,
            p.current_address,
            p.dob,
            v.name AS village_name,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
            MAX(CASE WHEN rv.relation = '3rd Generation  (Grandfather)' THEN rv.name END) AS grandfather_name,
            TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age
        FROM youth_convention_registrations r
        INNER JOIN persons p ON r.person_id = p.id
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN relatives rv ON rv.person_id = p.id
        WHERE r.id = ?
        GROUP BY r.id
    ");
    $stmt->execute([$registrationId]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$registration) {
        die("Registration not found");
    }
    
    if ($registration['status'] !== 'Approved') {
        die("This registration has not been approved yet");
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

class InvitationPDF extends FPDF {
    function Header() {
        // Add border
        $this->SetLineWidth(0.8);
        $this->SetDrawColor(91, 115, 232);
        $this->Rect(5, 5, 200, 287, 'D');
        
        // Logo
        if (file_exists('img/nk-logo.png')) {
            $this->Image('img/nk-logo.png', 85, 10, 35);
        }
        
        $this->Ln(35);
        
        // Title
        $this->SetFont('Arial', 'B', 20);
        $this->SetTextColor(91, 115, 232);
        $this->Cell(0, 8, 'NawarKhel Youth Convention 2025', 0, 1, 'C');
        
        $this->Ln(3);
        
        // Decorative line
        $this->SetDrawColor(16, 185, 129);
        $this->SetLineWidth(0.5);
        $this->Line(40, $this->GetY(), 170, $this->GetY());
        
        $this->Ln(8);
    }
    
    function Footer() {
        $this->SetY(-20);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 4, 'NawarKhel Community - Building Unity, Empowering Youth', 0, 1, 'C');
        $this->Cell(0, 4, 'For inquiries, contact: 03005159939', 0, 0, 'C');
    }
    
    function InvitationBody($data) {
        // Invitation heading
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, 'OFFICIAL INVITATION', 0, 1, 'C');
        
        $this->Ln(3);
        
        // Invitation text
        $this->SetFont('Arial', '', 12);
        $this->SetTextColor(60, 60, 60);
        $this->MultiCell(0, 4.5, 'This is to certify that the following individual has been officially registered and approved to participate in the NawarKhel Youth Convention 2025.', 0, 'C');
        
        $this->Ln(5);
        
        // Participant Details Box
        $this->SetFillColor(248, 249, 250);
        $this->SetDrawColor(200, 200, 200);
        $boxHeight = 48;
        $this->Rect(20, $this->GetY(), 170, $boxHeight, 'FD');
        
        $boxY = $this->GetY() + 4;
        $this->SetY($boxY);
        
        // Photo
        if (!empty($data['photo_path']) && file_exists($data['photo_path'])) {
            $this->Image($data['photo_path'], 25, $boxY, 20, 25);
        }
        
        // Details
        $this->SetX(50);
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(42, 5.5, 'Participant Name:', 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, $this->cleanText($data['full_name']), 0, 1);
        
        $this->SetX(50);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(42, 5.5, 'Father Name:', 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, $this->cleanText($data['father_name'] ?? 'N/A'), 0, 1);
        
        $this->SetX(50);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(42, 5.5, 'CNIC:', 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, $data['cnic'], 0, 1);
        
        $this->SetX(50);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(42, 5.5, 'Age:', 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, $data['age'] . ' years', 0, 1);
        
        $this->SetX(50);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(42, 5.5, 'Village:', 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, $this->cleanText($data['village_name'] ?? 'N/A'), 0, 1);
        
        $this->SetX(50);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(42, 5.5, 'Contact:', 0, 0);
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5.5, $data['contact_no'] ?? 'N/A', 0, 1);
        
        $this->Ln(7);
        
        $this->Ln(5);
        
        
        
        // Event Details
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(91, 115, 232);
        $this->Cell(0, 7, 'Event Details', 0, 1, 'L');
        
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        
        $this->SetFillColor(91, 115, 232);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(50, 7, '  Event Date:', 1, 0, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, '  22nd October 2025', 1, 1);
        
        $this->SetFillColor(91, 115, 232);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(50, 7, '  Venue:', 1, 0, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, '  Nawar Khel Origin Community Center Ismaila', 1, 1);
        
        $this->SetFillColor(91, 115, 232);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(50, 7, '  Contact person:', 1, 0, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, '  Umair Khan (0316-0085033)', 1, 1);
       
	   // $this->Cell(0, 7, '  YC-' . str_pad($data['id'], 5, '0', STR_PAD_LEFT), 1, 1);
        
        $this->SetFillColor(91, 115, 232);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(50, 7, '  Approved Date:', 1, 0, 'L', true);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, '  ' . date('F j, Y', strtotime($data['approved_at'])), 1, 1);
        
        $this->Ln(6);
		
        
        // Important Note
        $this->SetFillColor(255, 243, 205);
        $this->SetDrawColor(252, 211, 77);
        $this->SetLineWidth(0.5);
        $noteHeight = 20;
        $this->Rect(20, $this->GetY(), 170, $noteHeight, 'FD');
         
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(146, 64, 14);
        $this->Cell(0, 10, 'IMPORTANT NOTE:', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->MultiCell(0, 4, 'Please bring this invitation letter with you on the event day. 
		Entry will be granted only to registered participants. For any queries, contact the organizing committee.', 0, 'C');
        
        $this->Ln(6);
        
        // Signature section
        $this->SetFont('Arial', 'I', 9);
        $this->SetTextColor(0, 0, 0);
		
        $this->Cell(0, 10, 'This is an electronically generated document and does not require a signature.', 0, 1, 'C');
        
        $this->Ln(3);
        
        // Official stamp/seal area
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(91, 115, 232);
        $this->Cell(0, 6, 'NawarKhel Youth Convention Committee', 0, 1, 'C');
    }
    
    function cleanText($text) {
        return iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    }
}

// Create PDF
$pdf = new InvitationPDF('P', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 25);

// Add invitation content
$pdf->InvitationBody($registration);

// Output PDF
$filename = 'Youth_Convention_Invitation_' . $registration['full_name'] . '_' . date('Y-m-d') . '.pdf';
$filename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
$pdf->Output('D', $filename);

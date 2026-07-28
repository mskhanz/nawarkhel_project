<?php
/**
 * Jirga Panel Members List PDF
 * Generates a PDF with member photos and basic information
 * 4 members per row in grid format
 */

require __DIR__ . '/db.php';
require __DIR__ . '/lib/fpdf/fpdf.php';
require_role(['admin', 'editor']);

// Get filter parameter
$villageFilter = isset($_GET['village']) ? $_GET['village'] : 'all';

// Build query based on filter
$query = "
    SELECT 
        jp.id,
        jp.designation,
        jp.is_active,
        p.full_name,
        p.father_name,
        p.cnic,
        p.contact_no,
        p.photo_path,
        v.name AS village_name
    FROM jirga_panel jp
    INNER JOIN persons p ON jp.person_id = p.id
    LEFT JOIN villages v ON p.village_id = v.id
    WHERE jp.is_active = 1
";

if ($villageFilter !== 'all') {
    $query .= " AND v.name = ?";
    $stmt = $pdo->prepare($query . " ORDER BY p.full_name ASC");
    $stmt->execute([$villageFilter]);
} else {
    $stmt = $pdo->query($query . " ORDER BY v.name ASC, p.full_name ASC");
}

$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($members)) {
    die('No active members found');
}

// Custom PDF class
class MembersGridPDF extends FPDF
{
    private $logoPath;
    
    public function __construct($logoPath = '')
    {
        parent::__construct('L', 'mm', 'A4'); // Landscape orientation
        $this->logoPath = $logoPath;
    }
    
    // Header
    function Header()
    {
        // Logo
        if ($this->logoPath && file_exists($this->logoPath)) {
            $this->Image($this->logoPath, 15, 10, 25, 25);
        }
        
        // Title
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 10, 'NAWARKHEL - JIRGA PANEL MEMBERS', 0, 1, 'C');
        
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 6, 'Official Directory of Verified Panel Members', 0, 1, 'C');
        
        // Date
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5, 'Generated on: ' . date('F d, Y'), 0, 1, 'C');
        
        // Line
        $this->SetDrawColor(218, 165, 32);
        $this->SetLineWidth(0.5);
        $this->Line(15, 38, 282, 38);
        
        $this->Ln(8);
    }
    
    // Footer
    function Footer()
    {
        $this->SetY(-15);
        $this->SetDrawColor(200, 200, 200);
        $this->SetLineWidth(0.3);
        $this->Line(15, $this->GetY(), 282, $this->GetY());
        
        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 5, 'Nawarkhel Jirga Panel - Page ' . $this->PageNo(), 0, 0, 'C');
    }
    
    // Member card in grid
    function MemberCard($member, $x, $y)
    {
        $cardWidth = 60;
        $cardHeight = 68;
        
        // Card border
        $this->SetDrawColor(200, 200, 200);
        $this->SetLineWidth(0.3);
        $this->Rect($x, $y, $cardWidth, $cardHeight);
        
        // Light background
        $this->SetFillColor(250, 250, 250);
        $this->Rect($x, $y, $cardWidth, $cardHeight, 'F');
        
        // Photo section
        $photoWidth = 32;
        $photoHeight = 36;
        $photoX = $x + ($cardWidth - $photoWidth) / 2;
        $photoY = $y + 2;
        
        // Photo background
        $this->SetFillColor(240, 240, 240);
        $this->Rect($photoX, $photoY, $photoWidth, $photoHeight, 'F');
        
        // Add photo if exists
        $photoPath = !empty($member['photo_path']) ? __DIR__ . '/' . $member['photo_path'] : '';
        if ($photoPath && file_exists($photoPath)) {
            try {
                $this->Image($photoPath, $photoX, $photoY, $photoWidth, $photoHeight);
            } catch (Exception $e) {
                // If photo fails, show placeholder icon
                $this->SetFont('Arial', 'B', 20);
                $this->SetTextColor(180, 180, 180);
                $this->SetXY($photoX, $photoY + 15);
                $this->Cell($photoWidth, 10, chr(128), 0, 0, 'C'); // Person icon placeholder
            }
        } else {
            // No photo - show placeholder
            $this->SetFont('Arial', 'B', 12);
            $this->SetTextColor(150, 150, 150);
            $this->SetXY($photoX, $photoY + 15);
            $this->Cell($photoWidth, 10, 'No Photo', 0, 0, 'C');
        }
        
        // Photo border
        $this->SetDrawColor(200, 200, 200);
        $this->Rect($photoX, $photoY, $photoWidth, $photoHeight);
        
        // Member info section
        $infoY = $photoY + $photoHeight + 2;
        
        // Name
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(0, 51, 102);
        $this->SetXY($x + 2, $infoY);
        $name = $member['full_name'];
        if (strlen($name) > 25) {
            $name = substr($name, 0, 25) . '...';
        }
        $this->Cell($cardWidth - 4, 4, $name, 0, 1, 'C');
        
        // Father name
        if (!empty($member['father_name'])) {
            $this->SetFont('Arial', 'I', 9);
            $this->SetTextColor(100, 100, 100);
            $this->SetX($x + 2);
            $fatherName = 'S/O: ' . $member['father_name'];
            if (strlen($fatherName) > 30) {
                $fatherName = substr($fatherName, 0, 30) . '...';
            }
            $this->Cell($cardWidth - 4, 3.5, $fatherName, 0, 1, 'C');
        }
        
        // Village
        if (!empty($member['village_name'])) {
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($x + 2);
            $this->Cell($cardWidth - 4, 3.5, 'Village: ' . $member['village_name'], 0, 1, 'C');
        }
        
        // Contact
        if (!empty($member['contact_no'])) {
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($x + 2);
            $this->Cell($cardWidth - 4, 3.5, 'Contact: ' . $member['contact_no'], 0, 1, 'C');
        }
        
        // CNIC
        if (!empty($member['cnic'])) {
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(80, 80, 80);
            $this->SetX($x + 2);
           // $this->Cell($cardWidth - 4, 3.5, 'CNIC: ' . $member['cnic'], 0, 1, 'C');
        }
        
        // Designation badge if exists
        if (!empty($member['designation'])) {
            $this->SetFont('Arial', 'B', 11);
            $this->SetTextColor(255, 255, 255);
            $this->SetFillColor(40, 167, 69); // Green
            $this->SetXY($x + 5, $y + $cardHeight - 12);
            $this->Cell($cardWidth - 10, 4, strtoupper($member['designation']), 0, 0, 'C', true);
        }
    }
}

// Create PDF
$logoPath = __DIR__ . '/img/nk-logo.png';
$pdf = new MembersGridPDF($logoPath);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

// Grid settings
$startX = 15;
$startY = 40;
$cardWidth = 60;
$cardHeight = 58;
$spacingX = 8;
$spacingY = 14;
$membersPerRow = 4;
$membersPerPage = 8; // 2 rows x 4 columns

// Render members in grid
$currentX = $startX;
$currentY = $startY;
$count = 0;
$pageCount = 0;

foreach ($members as $member) {
    // Check if we need a new page (after 8 members)
    if ($count > 0 && $count % $membersPerPage === 0) {
        $pdf->AddPage();
        $currentX = $startX;
        $currentY = $startY;
        $pageCount++;
    }
    // Check if we need a new row (after 4 members in current page)
    elseif ($count > 0 && ($count % $membersPerPage) % $membersPerRow === 0) {
        $currentX = $startX;
        $currentY += $cardHeight + $spacingY;
    }
    
    // Draw member card
    $pdf->MemberCard($member, $currentX, $currentY);
    
    // Move to next position
    $currentX += $cardWidth + $spacingX;
    $count++;
}

// Add summary at the end
$pdf->Ln(10);
$pdf->SetY(-25);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, 'Total Members: ' . count($members) . ' | Filter: ' . ($villageFilter === 'all' ? 'All Villages' : $villageFilter), 0, 0, 'C');

// Output PDF
$filename = 'Jirga_Panel_Members_' . ($villageFilter === 'all' ? 'All' : str_replace(' ', '_', $villageFilter)) . '_' . date('Y-m-d') . '.pdf';
$pdf->Output('D', $filename);

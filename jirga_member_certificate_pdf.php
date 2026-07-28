<?php
/**
 * Jirga Panel Member Certificate PDF
 * Generates an official certificate for verified jirga panel members
 */

require __DIR__ . '/db.php';
require __DIR__ . '/lib/fpdf/fpdf.php';
require_role(['admin', 'editor']);

// Get member ID
$memberId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$memberId) {
    die('Invalid member ID');
}

// Fetch member details
$stmt = $pdo->prepare("
    SELECT 
        jp.id,
        jp.designation,
        jp.created_at,
        p.full_name,
        p.father_name,
        p.contact_no,
        p.cnic,
        p.photo_path,
        v.name AS village_name
    FROM jirga_panel jp
    INNER JOIN persons p ON jp.person_id = p.id
    LEFT JOIN villages v ON p.village_id = v.id
    WHERE jp.id = ? AND jp.is_active = 1
");
$stmt->execute([$memberId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die('Member not found or inactive');
}

// Custom PDF class for certificate
class CertificatePDF extends FPDF
{
    private $logoPath;
    private $memberPhoto;
    private $angle = 0;
    
    public function __construct($logoPath = '', $memberPhoto = '')
    {
        parent::__construct('P', 'mm', 'A4');
        $this->logoPath = $logoPath;
        $this->memberPhoto = $memberPhoto;
    }
    
    // Rotation method for watermark
    function Rotate($angle, $x = -1, $y = -1)
    {
        if ($x == -1)
            $x = $this->x;
        if ($y == -1)
            $y = $this->y;
        if ($this->angle != 0)
            $this->_out('Q');
        $this->angle = $angle;
        if ($angle != 0) {
            $angle *= M_PI / 180;
            $c = cos($angle);
            $s = sin($angle);
            $cx = $x * $this->k;
            $cy = ($this->h - $y) * $this->k;
            $this->_out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm 1 0 0 1 %.2F %.2F cm', $c, $s, -$s, $c, $cx, $cy, -$cx, -$cy));
        }
    }
    
    function _endpage()
    {
        if ($this->angle != 0) {
            $this->angle = 0;
            $this->_out('Q');
        }
        parent::_endpage();
    }
    
    // Certificate border
    function CertificateBorder()
    {
        // Outer border - Gold color
        $this->SetDrawColor(218, 165, 32); // Gold
        $this->SetLineWidth(1.5);
        $this->Rect(10, 10, 190, 277, 'D');
        
        // Inner border - Darker gold
        $this->SetDrawColor(184, 134, 11); // Dark gold
        $this->SetLineWidth(0.5);
        $this->Rect(13, 13, 184, 271, 'D');
        
        // Decorative corner elements
        $this->SetDrawColor(218, 165, 32);
        $this->SetLineWidth(0.8);
        
        // Top left corner
        $this->Line(15, 20, 30, 20);
        $this->Line(15, 20, 15, 35);
        
        // Top right corner
        $this->Line(185, 20, 170, 20);
        $this->Line(185, 20, 185, 35);
        
        // Bottom left corner
        $this->Line(15, 277, 30, 277);
        $this->Line(15, 277, 15, 262);
        
        // Bottom right corner
        $this->Line(185, 277, 170, 277);
        $this->Line(185, 277, 185, 262);
    }
    
    // Header
    function CertificateHeader()
    {
        // Logo
        if ($this->logoPath && file_exists($this->logoPath)) {
            $this->Image($this->logoPath, 85, 25, 40, 40);
        }
        
        // Organization name
        $this->SetY(70);
        $this->SetFont('Arial', 'B', 22);
        $this->SetTextColor(0, 51, 102); // Dark blue
        $this->Cell(0, 10, 'NAWARKHEL', 0, 1, 'C');
        
        // Subtitle
        $this->SetFont('Arial', 'I', 12);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 8, 'Jirga Panel Member Verification', 0, 1, 'C');
        
        // Decorative line
        $this->SetDrawColor(218, 165, 32);
        $this->SetLineWidth(0.5);
        $this->Line(60, 93, 150, 93);
    }
    
    // Certificate title
    function CertificateTitle()
    {
        $this->Ln(15);
        $this->SetFont('Arial', 'B', 26);
        $this->SetTextColor(184, 134, 11); // Dark gold
        $this->Cell(0, 15, 'CERTIFICATE', 0, 1, 'C');
        
        $this->SetFont('Arial', 'I', 14);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 8, 'of Official Verification', 0, 1, 'C');
    }
    
    // Member photo
    function MemberPhoto()
    {
        if ($this->memberPhoto && file_exists($this->memberPhoto)) {
            // Photo frame background
            $this->SetFillColor(240, 240, 240);
            $this->RoundedRect(145, 125, 45, 55, 3, 'F');
            
            // Photo
            $this->Image($this->memberPhoto, 147, 127, 41, 51);
            
            // Photo border
            $this->SetDrawColor(218, 165, 32);
            $this->SetLineWidth(0.5);
            $this->RoundedRect(145, 125, 45, 55, 3, 'D');
        }
    }
    
    // Logo watermark (background)
    function LogoWatermark()
    {
        if ($this->logoPath && file_exists($this->logoPath)) {
            // Create light watermark effect using fill rectangles
            // Draw a grid pattern to lighten the logo
            $this->SetFillColor(255, 255, 255);
            
            // Place logo first
            $this->Image($this->logoPath, 55, 120, 100, 100);
            
            // Overlay with semi-transparent white rectangles to lighten
            for ($i = 0; $i < 100; $i += 2) {
                $this->Rect(55 + $i, 120, 1, 100, 'F');
            }
            for ($i = 0; $i < 100; $i += 2) {
                $this->Rect(55, 120 + $i, 100, 1, 'F');
            }
        }
    }
    
    // Rounded rectangle
    function RoundedRect($x, $y, $w, $h, $r, $style = 'D')
    {
        $k = $this->k;
        $hp = $this->h;
        $op = ($style == 'F') ? 'f' : 'S';
        
        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        
        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_Arc($xc + $r * 0.4142, $yc - $r, $xc + $r, $yc - $r * 0.4142, $xc + $r, $yc);
        
        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * 0.4142, $xc + $r * 0.4142, $yc + $r, $xc, $yc + $r);
        
        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * 0.4142, $yc + $r, $xc - $r, $yc + $r * 0.4142, $xc - $r, $yc);
        
        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', ($x) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * 0.4142, $xc - $r * 0.4142, $yc - $r, $xc, $yc - $r);
        
        $this->_out($op);
    }
    
    function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1 * $this->k, ($h - $y1) * $this->k,
            $x2 * $this->k, ($h - $y2) * $this->k, $x3 * $this->k, ($h - $y3) * $this->k));
    }
}

// Create PDF
$logoPath = __DIR__ . '/img/nk-logo.png';
$memberPhotoPath = !empty($member['photo_path']) ? __DIR__ . '/' . $member['photo_path'] : '';

$pdf = new CertificatePDF($logoPath, $memberPhotoPath);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

// Draw border
$pdf->CertificateBorder();

// Header with logo
$pdf->CertificateHeader();

// Certificate title
$pdf->CertificateTitle();

// Member photo
$pdf->MemberPhoto();

// Certification text
$pdf->Ln(10);
$pdf->SetFont('Arial', '', 13);
$pdf->SetTextColor(50, 50, 50);

$certText = "This is to certify that";
$pdf->Cell(0, 10, $certText, 0, 1, 'C');

// Member name - highlighted
$pdf->SetFont('Arial', 'B', 18);
$pdf->SetTextColor(0, 51, 102);
$pdf->Cell(0, 12, strtoupper($member['full_name']), 0, 1, 'C');

// Father's name
if (!empty($member['father_name'])) {
    $pdf->SetFont('Arial', 'I', 11);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->Cell(0, 7, 'S/O: ' . $member['father_name'], 0, 1, 'C');
}

$pdf->Ln(5);

// Main certification paragraph - adjusted width to avoid photo overlap
$pdf->SetFont('Arial', '', 12);
$pdf->SetTextColor(50, 50, 50);
$pdf->SetX(30);
$pdf->MultiCell(110, 7, 
    "is an officially verified and recognized member of the Jirga Panel for Nawarkhel. " .
    "This individual has been duly appointed and authorized to serve in the capacity of " .
    "dispute resolution and community justice proceedings.",
    0, 'L');

$pdf->Ln(8);

// Member details box
$pdf->SetFillColor(245, 245, 245);
$pdf->SetDrawColor(200, 200, 200);
$pdf->SetLineWidth(0.3);
$pdf->RoundedRect(30, $pdf->GetY(), 85, 45, 2, 'FD');

$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0, 51, 102);
$pdf->SetXY(35, $pdf->GetY() + 5);
$pdf->Cell(75, 6, 'MEMBER DETAILS', 0, 1, 'C');

$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(60, 60, 60);
$pdf->SetX(35);

// CNIC
if (!empty($member['cnic'])) {
    $pdf->Cell(30, 6, 'CNIC:', 0, 0);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(45, 6, $member['cnic'], 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetX(35);
}

// Contact
if (!empty($member['contact_no'])) {
    $pdf->Cell(30, 6, 'Contact:', 0, 0);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(45, 6, $member['contact_no'], 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetX(35);
}

// Village
if (!empty($member['village_name'])) {
    $pdf->Cell(30, 6, 'Village:', 0, 0);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(45, 6, $member['village_name'], 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetX(35);
}

// Designation
if (!empty($member['designation'])) {
    $pdf->Cell(30, 6, 'Designation:', 0, 0);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(45, 6, $member['designation'], 0, 1);
}

// Issue date
$pdf->Ln(15);
$pdf->SetFont('Arial', 'I', 10);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 6, 'Issued on: ' . date('F d, Y'), 0, 1, 'C');

// Footer section - Signature and seal area
$pdf->SetY(250);

// Signature line
$pdf->SetDrawColor(100, 100, 100);
$pdf->SetLineWidth(0.3);
$pdf->Line(130, 255, 180, 255);

$pdf->SetY(256);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0, 51, 102);
$pdf->Cell(0, 5, 'Authorized Signature', 0, 1, 'R');
$pdf->SetX(10);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(0, 5, 'Nawarkhel Administration', 0, 1, 'R');

// Document ID at bottom
$pdf->SetY(270);
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(150, 150, 150);
$pdf->Cell(0, 4, 'Certificate ID: NJPM-' . str_pad($member['id'], 5, '0', STR_PAD_LEFT), 0, 0, 'C');

// Output PDF
$filename = 'Jirga_Member_Certificate_' . str_replace(' ', '_', $member['full_name']) . '.pdf';
$pdf->Output('D', $filename);

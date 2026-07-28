<?php
/**
 * Youth Convention Attendance Sheet PDF
 * Generates an attendance sheet with photos, personal info, table number and signature
 */

date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/general_db.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';

// Get filter parameter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'approved';

// Build where clause based on filter
$whereClause = '';
if ($filter === 'payment_pending') {
    $whereClause = "WHERE r.status = 'Payment Pending'";
} elseif ($filter === 'pending') {
    $whereClause = "WHERE r.status = 'Pending'";
} elseif ($filter === 'approved') {
    $whereClause = "WHERE r.status = 'Approved'";
} elseif ($filter === 'rejected') {
    $whereClause = "WHERE r.status = 'Rejected'";
}

try {
    $query = "
        SELECT 
            r.*,
            p.full_name,
            p.cnic,
            p.contact_no,
            p.photo_path,
            v.name AS village_name,
            l.`name` AS education_name,
            s.name AS occupation_name,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS father_name,
            TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age
        FROM youth_convention_registrations r
        INNER JOIN persons p ON r.person_id = p.id
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN `person_education` e ON p.id = e.person_id
        LEFT JOIN `education_levels` l ON l.`id`= e.`education_level_id` 
        LEFT JOIN  `person_specialization` sl ON p.`id`= sl.`person_id`
        LEFT JOIN  `specializations` s ON sl.`specialization_id`= s.`id`
        
               
        LEFT JOIN relatives rv ON rv.person_id = p.id
        $whereClause
        GROUP BY r.id
        ORDER BY village_name ASC, p.full_name ASC";
    $registrations = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die('Error fetching registrations: ' . $e->getMessage());
}

if (empty($registrations)) {
    die('No registrations found for attendance sheet');
}

// Custom PDF class for attendance sheet
class AttendancePDF extends FPDF
{
    private $logoPath;
    
    public function __construct($logoPath = '')
    {
        parent::__construct('P', 'mm', 'A4');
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
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 8, 'NAWARKHEL YOUTH CONVENTION', 0, 1, 'C');
        
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(184, 134, 11);
        $this->Cell(0, 7, 'ATTENDANCE SHEET', 0, 1, 'C');
        
        // Date
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, 'Date: November 22, 2025', 0, 1, 'C');
        
        // Line
        $this->SetDrawColor(218, 165, 32);
        $this->SetLineWidth(0.5);
        $this->Line(15, 40, 195, 40);
        
        $this->Ln(5);
    }
    
    // Footer
    function Footer()
    {
        $this->SetY(-15);
        $this->SetDrawColor(200, 200, 200);
        $this->SetLineWidth(0.3);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        
        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 5, 'Nawarkhel Youth Convention - Attendance Sheet - Page ' . $this->PageNo(), 0, 0, 'C');
    }
    
    // Table header
    function AttendanceTableHeader()
    {
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(0, 51, 102);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(10, 51, 102);
        $this->SetLineWidth(0.3);
        
        // Column headers
        $this->Cell(15, 8, 'S#', 1, 0, 'C', true);
        $this->Cell(25, 8, 'Photo', 1, 0, 'C', true);
        $this->Cell(75, 8, 'Participant Details', 1, 0, 'C', true);
        $this->Cell(20, 8, 'Table #', 1, 0, 'C', true);
        $this->Cell(50, 8, 'Signature', 1, 1, 'C', true);
        
        $this->SetTextColor(0, 0, 0);
    }
    
    // Resize image to reduce file size
    function ResizeImage($imagePath, $maxWidth, $maxHeight)
    {
        // Check if GD library is available
        if (!extension_loaded('gd') || !function_exists('imagecreatefromjpeg')) {
            return $imagePath; // Return original if GD not available
        }
        
        // Get image info
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) {
            return $imagePath; // Return original if can't get info
        }
        
        list($width, $height, $type) = $imageInfo;
        
        // Calculate new dimensions
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        if ($ratio >= 1) {
            return $imagePath; // Don't upscale, return original
        }
        
        $newWidth = (int)($width * $ratio);
        $newHeight = (int)($height * $ratio);
        
        // Create new image based on type
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($imagePath);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($imagePath);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($imagePath);
                break;
            default:
                return $imagePath; // Unsupported type
        }
        
        if (!$source) {
            return $imagePath;
        }
        
        // Create resized image
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG
        if ($type == IMAGETYPE_PNG) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }
        
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Save to temp file
        $tempPath = sys_get_temp_dir() . '/thumb_' . basename($imagePath);
        
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($resized, $tempPath, 75); // 75% quality
                break;
            case IMAGETYPE_PNG:
                imagepng($resized, $tempPath, 6); // Compression level 6
                break;
            case IMAGETYPE_GIF:
                imagegif($resized, $tempPath);
                break;
        }
        
        imagedestroy($source);
        imagedestroy($resized);
        
        return $tempPath;
    }
    
    // Attendance row
    function AttendanceRow($sno, $participant, $photoPath)
    {
        $startY = $this->GetY();
        $rowHeight = 35;
        
        // Check if we need a new page
        if ($startY + $rowHeight > 270) {
            $this->AddPage();
            $this->AttendanceTableHeader();
            $startY = $this->GetY();
        }
        
        $this->SetDrawColor(200, 200, 200);
        $this->SetLineWidth(0.2);
        
        $startX = 15; // Starting X position
        
        // Draw all cell borders first
        $this->Rect($startX, $startY, 10, $rowHeight); // S# box
        $this->Rect($startX + 10, $startY, 25, $rowHeight); // Photo box
        $this->Rect($startX + 35, $startY, 85, $rowHeight); // Details box
        $this->Rect($startX + 120, $startY, 20, $rowHeight); // Table # box
        $this->Rect($startX + 140, $startY, 40, $rowHeight); // Signature box
        
        // S# column - centered text
        $this->SetXY($startX, $startY);
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(15, $rowHeight, $sno, -5, 0, 'C');
        
        // Photo column
        $photoX = $startX + 10;
        $photoY = $startY;
        
        // Add photo if exists
        if (!empty($photoPath) && file_exists(__DIR__ . '/' . $photoPath)) {
            try {
                // Resize image for smaller file size (max 300x450 pixels)
                $resizedPath = $this->ResizeImage(__DIR__ . '/' . $photoPath, 300, 450);
                // Use full column width (25mm - 2mm padding = 23mm) and height (35mm - 4mm padding = 31mm)
                $this->Image($resizedPath, $photoX + 1, $photoY + 2, 23, 31);
                // Clean up temp file if created
                if ($resizedPath != __DIR__ . '/' . $photoPath && file_exists($resizedPath)) {
                    @unlink($resizedPath);
                }
            } catch (Exception $e) {
                // Photo failed to load
                $this->SetFont('Arial', '', 7);
                $this->SetTextColor(150, 150, 150);
                $this->SetXY($photoX, $photoY + 14);
                $this->Cell(25, 5, 'No Photo', 0, 0, 'C');
                $this->SetTextColor(0, 0, 0);
            }
        } else {
            // No photo placeholder
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(150, 150, 150);
            $this->SetXY($photoX, $photoY + 14);
            $this->Cell(25, 5, 'No Photo', 0, 0, 'C');
            $this->SetTextColor(0, 0, 0);
        }
        
        // Participant details column
        $detailsX = $startX + 35;
        $detailsY = $startY;
        
        // Write participant details inside the cell
        $this->SetXY($detailsX + 2, $detailsY + 2);
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(0, 51, 102);
        
        // Name on first line
        $name = strlen($participant['full_name']) > 38 ? substr($participant['full_name'], 0, 38) . '...' : $participant['full_name'];
        $this->Cell(81, 4, $name, 0, 1);
        
        $currentY = $this->GetY();
        
        // Father name on second line
        if (!empty($participant['father_name'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(80, 80, 80);
            $fatherName = strlen($participant['father_name']) > 38 ? substr($participant['father_name'], 0, 38) . '...' : $participant['father_name'];
            $this->Cell(81, 4, 'S/O: ' . $fatherName, 0, 1);
            $currentY = $this->GetY();
        }
        
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(60, 60, 60);
        
        if (!empty($participant['cnic'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $this->Cell(81, 4, 'CNIC: ' . $participant['cnic'], 0, 1);
            $currentY = $this->GetY();
        }
        
        if (!empty($participant['contact_no'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $this->Cell(81, 4, 'Contact: ' . $participant['contact_no'], 0, 1);
            $currentY = $this->GetY();
        }
        
        if (!empty($participant['village_name'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $village = strlen($participant['village_name']) > 38 ? substr($participant['village_name'], 0, 38) . '...' : $participant['village_name'];
            $this->Cell(81, 4, 'Village: ' . $village, 0, 1);
            $currentY = $this->GetY();
        }
        
        if (!empty($participant['age'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $this->Cell(81, 4, 'Age: ' . $participant['age'] . ' years', 0, 1);
            $currentY = $this->GetY();
        }
        
        if (!empty($participant['education_name'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $education = strlen($participant['education_name']) > 38 ? substr($participant['education_name'], 0, 38) . '...' : $participant['education_name'];
            $this->Cell(81, 4, 'Education: ' . $education, 0, 1);
            $currentY = $this->GetY();
        }
        
        if (!empty($participant['occupation_name'])) {
            $this->SetXY($detailsX + 2, $currentY);
            $occupation = strlen($participant['occupation_name']) > 38 ? substr($participant['occupation_name'], 0, 38) . '...' : $participant['occupation_name'];
            $this->Cell(81, 4, 'Area of Study: ' . $occupation, 0, 0);
        }
        
        $this->SetTextColor(0, 0, 0);
        
        // Table number column - centered
        $tableX = $startX + 120;
        $this->SetXY($tableX, $startY);
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 102, 204);
        $tableNum = !empty($participant['table_number']) ? $participant['table_number'] : '-';
        $this->Cell(20, $rowHeight, $tableNum, 0, 0, 'C');
        $this->SetTextColor(0, 0, 0);
        
        // Signature column (empty - just the box drawn above)
        
        // Move to next row
        $this->SetXY($startX, $startY + $rowHeight);
    }
}

// Create PDF
$logoPath = __DIR__ . '/img/nk-logo.png';
$pdf = new AttendancePDF($logoPath);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();
$pdf->AttendanceTableHeader();

// Add each registration
$sno = 1;
foreach ($registrations as $reg) {
    $pdf->AttendanceRow($sno, $reg, $reg['photo_path']);
    $sno++;
}

// Add summary
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(0, 51, 102);
$pdf->Cell(0, 6, 'Total Participants: ' . count($registrations), 0, 1, 'L');

// Output PDF
$filterName = ucfirst(str_replace('_', ' ', $filter));
$filename = 'Youth_Convention_Attendance_Sheet_' . $filterName . '_' . date('Y-m-d') . '.pdf';
$pdf->Output('D', $filename);

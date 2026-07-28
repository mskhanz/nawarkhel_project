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

class AppreciationPDF extends FPDF {
    function Header() {
        // Add decorative border
        $this->SetLineWidth(1);
        $this->SetDrawColor(184, 134, 11); // Gold
        $this->Rect(5, 5, 200, 287, 'D');
        
        // Inner border
        $this->SetLineWidth(0.3);
        $this->SetDrawColor(218, 180, 32); // Light gold
        $this->Rect(8, 8, 194, 281, 'D');
        
        // Logo
        if (file_exists('img/nk-logo.png')) {
            $this->Image('img/nk-logo.png', 85, 12, 35);
        }
        
        $this->Ln(38);
        
        // Title
        $this->SetFont('Arial', 'B', 22);
        $this->SetTextColor(184, 134, 11);
        $this->Cell(0, 10, 'CERTIFICATE OF APPRECIATION', 0, 1, 'C');
        
        $this->Ln(2);
        
        // Decorative line
        $this->SetDrawColor(16, 185, 129);
        $this->SetLineWidth(0.5);
        $this->Line(40, $this->GetY(), 170, $this->GetY());
        
        $this->Ln(8);
    }
    
    function Footer() {
        $this->SetY(-40);
        
        // Signature line
        $this->SetDrawColor(100, 100, 100);
        $this->SetLineWidth(0.3);
        $this->Line(150, $this->GetY(), 200, $this->GetY());
        
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 4, 'Authorized Signature', 0, 1, 'R');
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 4, 'Nawar Khel Youth Convention Committee', 0, 1, 'R');
        
        $this->SetY(-20);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 4, 'Nawar Khel Community - Building Unity, Empowering Youth', 0, 1, 'C');
        $this->Cell(0, 4, 'Issued on: November 22, 2025 ' , 0, 0, 'C');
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
        $tempPath = sys_get_temp_dir() . '/thumb_cert_' . basename($imagePath);
        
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
    
    function AppreciationBody($data) {
        // Appreciation heading
        $this->SetFont('Arial', '', 13);
        $this->SetTextColor(0, 51, 102);
        $this->MultiCell(0, 6, 'This Certificate is Proudly Presented to', 0, 'C');
        
        $this->Ln(3);
        
        // Participant Details Box
        $this->SetFillColor(248, 249, 300);
        $this->SetDrawColor(218, 165, 32);
        $this->SetLineWidth(0.5);
        $boxHeight = 70;
        $this->Rect(20, $this->GetY(), 170, $boxHeight, 'FD');
        
        $boxY = $this->GetY() + 4;
        $this->SetY($boxY);
        
        // Photo - resized for smaller file size
        if (!empty($data['photo_path']) && file_exists($data['photo_path'])) {
            // Resize image (max 165x200 pixels for 17x22mm display)
            $resizedPath = $this->ResizeImage($data['photo_path'], 165, 200);
            $this->Image($resizedPath, 27, $boxY, 17, 22);
            // Clean up temp file if created
            if ($resizedPath != $data['photo_path'] && file_exists($resizedPath)) {
                @unlink($resizedPath);
            }
        }
        
        // Details
        $this->SetX(52);
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 7, $this->cleanText($data['full_name']), 0, 1);
        
        $this->SetX(52);
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(0, 5.5, 'S/O: ' . $this->cleanText($data['father_name'] ?? 'N/A'), 0, 1);
        
        $this->SetX(52);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(60, 60, 60);
        $this->Cell(50, 5, 'Village: ' . $this->cleanText($data['village_name'] ?? 'N/A'), 0, 0);
        $this->Cell(0, 5, 'CNIC: ' . $data['cnic'], 0, 1);
        
        $this->SetX(52);
        $this->Cell(50, 5, 'Age: ' . $data['age'] . ' years', 0, 0);
        $this->Cell(0, 5, 'Contact: ' . ($data['contact_no'] ?? 'N/A'), 0, 1);
        
        $this->Ln(8);
        
        // Appreciation text
        $this->SetFont('Arial', '', 12);
        $this->SetTextColor(50, 50, 50);
        $this->SetX(20);
        $this->MultiCell(170, 6, 
            "For your valuable participation and active contribution to the Nawar Khel Youth Convention 2025. " .
            "Your presence, enthusiasm, and dedication have played a significant role in making this event a grand success. " .
            "We deeply appreciate your commitment to the community and your efforts in promoting unity, " .
            "youth empowerment, and social development.", 
            0, 'J');
        
        $this->Ln(8);
        
        // Recognition statement
        $this->SetFont('Arial', 'I', 11);
        $this->SetTextColor(0, 102, 204);
        $this->SetX(20);
        $this->MultiCell(170, 6, 
            "We acknowledge your contribution as a testament to the bright future of our community and " .
            "recognize you as a valued member of the Nawar Khel youth leadership.",
            0, 'C');
        
        $this->Ln(10);
        
        // Event Details Badge
        $this->SetFillColor(0, 51, 102);
        $this->SetDrawColor(0, 51, 102);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 10);
        
        $badgeY = $this->GetY();
        $this->RoundedRect(50, $badgeY, 110, 25, 3, 'FD');
        
        $this->SetXY(55, $badgeY + 4);
        $this->Cell(100, 5, 'YOUTH CONVENTION 2025', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 9);
        $this->SetX(55);
        $this->Cell(100, 5, 'Nawar Khel Community Youth Empowerment Program', 0, 1, 'C');
        
        $this->SetFont('Arial', 'I', 8);
        $this->SetX(55);
        $this->Cell(100, 4, 'Building Bridges, Creating Opportunities', 0, 0, 'C');
        
        $this->Ln(15);
        
        // Table number if assigned
        if (!empty($data['table_number'])) {
            $this->SetFont('Arial', '', 9);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 5, 'Assigned Table: ' . $data['table_number'], 0, 1, 'C');
        }
    }
    
    function RoundedRect($x, $y, $w, $h, $r, $style = 'D')
    {
        $k = $this->k;
        $hp = $this->h;
        $op = ($style == 'F') ? 'f' : (($style == 'FD' || $style == 'DF') ? 'B' : 'S');
        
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
    
    function cleanText($text) {
        // Remove special characters that may cause issues with FPDF
        $text = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
        return $text;
    }
}

// Generate PDF
$pdf = new AppreciationPDF();
$pdf->AddPage();
$pdf->AppreciationBody($registration);
$pdf->Output('I', 'Youth_Convention_Appreciation_' . str_replace(' ', '_', $registration['full_name']) . '.pdf');

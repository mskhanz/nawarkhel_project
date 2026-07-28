<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';
require_permission('reports.view');

// Get marital status filter
$maritalStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$validStatuses = ['Married', 'Single', 'Widower'];

// Get village filter (optional)
$villageId = isset($_GET['village']) ? (int)$_GET['village'] : 0;

// Get village name for display
$villageName = '';
if ($villageId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT name FROM villages WHERE id = ?");
        $stmt->execute([$villageId]);
        $village = $stmt->fetch();
        if ($village) {
            $villageName = $village['name'];
        }
    } catch (Exception $e) {
        $villageName = '';
    }
}

// Fetch records based on filters
$rows = [];
try {
    $query = "
        SELECT 
            p.*,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS Father,
            MAX(CASE WHEN rv.relation = '3rd Generation  (Grandfather)' THEN rv.name END) AS GrandFather,
            v.name AS village
        FROM persons p
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN relatives rv ON rv.person_id = p.id
    ";
    
    $params = [];
    $whereConditions = [];
    
    // Filter by marital status
    if (!empty($maritalStatus) && in_array($maritalStatus, $validStatuses)) {
        $whereConditions[] = "p.marital_status = ?";
        $params[] = $maritalStatus;
    }
    
    // Filter by village
    if ($villageId > 0) {
        $whereConditions[] = "p.village_id = ?";
        $params[] = $villageId;
    }
    
    // Add WHERE clause if there are conditions
    if (!empty($whereConditions)) {
        $query .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    $query .= " GROUP BY p.id ORDER BY p.full_name";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Exception $e) {
    $rows = [];
}

class PDF extends FPDF {
    private $reportTitle = '';
    private $filterInfo = '';
    
    function __construct($orientation = 'L', $unit = 'mm', $size = 'A4') {
        parent::__construct($orientation, $unit, $size);
    }
    
    function setReportInfo($title, $filter) {
        $this->reportTitle = $title;
        $this->filterInfo = $filter;
    }

    function Header() {
        // Add logo
        if (file_exists('img/nk-logo.png')) {
            $this->Image('img/nk-logo.png', 10, 10, 15);
        }
        
        // Title
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(30); // Move past the logo
        $this->Cell(0, 10, $this->reportTitle, 0, 1, 'C');
        
        // Filter info
        if (!empty($this->filterInfo)) {
            $this->SetFont('Arial', 'I', 11);
            $this->Cell(0, 8, $this->filterInfo, 0, 1, 'C');
        }
        
        // Date
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Generated: ' . date('F j, Y g:i A'), 0, 1, 'C');
        $this->Ln(3);

        // Column Headers
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(52, 73, 94); // Dark blue
        $this->SetTextColor(255, 255, 255); // White text
        
        $this->Cell(10, 8, '#', 1, 0, 'C', true);
        $this->Cell(50, 8, 'Name', 1, 0, 'L', true);
        $this->Cell(40, 8, 'Father', 1, 0, 'L', true);
        $this->Cell(40, 8, 'Grandfather', 1, 0, 'L', true);
        $this->Cell(15, 8, 'Age', 1, 0, 'C', true);
        $this->Cell(40, 8, 'Village', 1, 0, 'L', true);
        $this->Cell(30, 8, 'Contact', 1, 0, 'C', true);
        $this->Cell(25, 8, 'Status', 1, 1, 'C', true);
        
        $this->SetTextColor(0, 0, 0); // Reset to black
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function ReportTable($data) {
        $this->SetFont('Arial', '', 8);
        $fill = false;
        
        foreach ($data as $index => $row) {
            $this->SetFillColor(240, 240, 240); // Light gray for alternating rows
            
            // Calculate age
            $age = 'N/A';
            if (!empty($row['dob'])) {
                try {
                    $dob = new DateTime($row['dob']);
                    $today = new DateTime();
                    $age = $today->diff($dob)->y;
                } catch (Exception $e) {
                    $age = 'N/A';
                }
            }
            
            // Clean text for PDF
            $name = $this->cleanText($row['full_name']);
            $father = $this->cleanText($row['Father'] ?? 'N/A');
            $grandfather = $this->cleanText($row['GrandFather'] ?? 'N/A');
            $village = $this->cleanText($row['village'] ?? 'N/A');
            $contact = $this->cleanText($row['contact_no'] ?? 'N/A');
            $status = $this->cleanText($row['marital_status']);
            
            // Check if we need a page break
            if ($this->GetY() > 180) {
                $this->AddPage();
            }
            
            $this->Cell(10, 7, $index + 1, 1, 0, 'C', $fill);
            $this->Cell(50, 7, $name, 1, 0, 'L', $fill);
            $this->Cell(40, 7, $father, 1, 0, 'L', $fill);
            $this->Cell(40, 7, $grandfather, 1, 0, 'L', $fill);
            $this->Cell(15, 7, $age, 1, 0, 'C', $fill);
            $this->Cell(40, 7, $village, 1, 0, 'L', $fill);
            $this->Cell(30, 7, $contact, 1, 0, 'C', $fill);
            $this->Cell(25, 7, $status, 1, 1, 'C', $fill);
            
            $fill = !$fill;
        }
    }
    
    function cleanText($text) {
        // Remove special characters that FPDF can't handle
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        return $text;
    }
    
    function AddSummary($total, $statusBreakdown) {
        $this->Ln(10);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'Summary Statistics:', 0, 1, 'L');
        
        $this->SetFont('Arial', '', 10);
        $this->Cell(80, 7, 'Total Records:', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 7, number_format($total), 0, 1, 'L');
        
        // Status breakdown if showing all statuses
        if (!empty($statusBreakdown) && count($statusBreakdown) > 1) {
            $this->Ln(3);
            $this->SetFont('Arial', 'B', 11);
            $this->Cell(0, 7, 'Marital Status Breakdown:', 0, 1, 'L');
            
            $this->SetFont('Arial', '', 10);
            foreach ($statusBreakdown as $status => $count) {
                $this->Cell(80, 6, '  ' . $status . ':', 0, 0, 'L');
                $this->Cell(0, 6, number_format($count), 0, 1, 'L');
            }
        }
    }
}

// Calculate status breakdown
$statusBreakdown = [];
foreach ($rows as $row) {
    $status = $row['marital_status'];
    if (!isset($statusBreakdown[$status])) {
        $statusBreakdown[$status] = 0;
    }
    $statusBreakdown[$status]++;
}

// Create PDF instance - Landscape for more columns
$pdf = new PDF('L', 'mm', 'A4');
$pdf->AliasNbPages();

// Build title and filter info
$title = 'Marital Status Report';
$filterParts = [];
if (!empty($maritalStatus)) {
    $filterParts[] = 'Status: ' . $maritalStatus;
}
if (!empty($villageName)) {
    $filterParts[] = 'Village: ' . $villageName;
}
$filterInfo = !empty($filterParts) ? implode(' | ', $filterParts) : 'All Records';

$pdf->setReportInfo($title, $filterInfo);
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

if (empty($rows)) {
    $pdf->SetFont('Arial', 'I', 12);
    $pdf->Cell(0, 10, 'No records found matching the selected filters.', 0, 1, 'C');
} else {
    // Add the table
    $pdf->ReportTable($rows);
    
    // Add summary statistics
    $pdf->AddSummary(count($rows), $statusBreakdown);
}

// Output the PDF
$filename = 'Marital_Status_Report_' . date('Y-m-d_His') . '.pdf';
$pdf->Output('D', $filename);

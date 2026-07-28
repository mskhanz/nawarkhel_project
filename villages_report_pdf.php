<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';
require_permission('reports.view');

// Village-wise member counts
$villageDetails = [];
$villageTotals = ['married' => 0, 'single' => 0, 'total' => 0];
try {
    $stmt = $pdo->query("SELECT 
                            v.`id`,
                            v.`name`, 
                            COUNT(p.`id`) AS Total_Members,
                            SUM(CASE WHEN p.`marital_status` = 'Married' THEN 1 ELSE 0 END) AS Married_People,
                            SUM(CASE WHEN p.`marital_status` = 'Single' THEN 1 ELSE 0 END) AS Single_People
                         FROM `villages` v 
                         LEFT JOIN `persons` p ON v.`id`=p.`village_id`
                         GROUP BY v.`id`, v.`name`
                         ORDER BY v.`name`");
    $villageDetails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    foreach ($villageDetails as $village) {
        $villageTotals['married'] += (int)$village['Married_People'];
        $villageTotals['single'] += (int)$village['Single_People'];
        $villageTotals['total'] += (int)$village['Total_Members'];
    }
} catch (Exception $e) {
    $villageDetails = [];
}

class PDF extends FPDF {
    // Define column widths for the table
    private $columnWidths = [80, 35, 35, 35];

    function Header() {
        // Add logo - small size for better layout
        if (file_exists('img/nk-logo.png')) {
            $this->Image('img/nk-logo.png', 10, 10, 15);
        }
        
        // Title
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(30); // Move past the logo
        $this->Cell(0, 10, 'Village-wise Total People Report', 0, 1, 'C');
        $this->Ln(5);
        
        // Date
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 8, 'Generated: ' . date('F j, Y g:i A'), 0, 1, 'C');
        $this->Ln(5);

        // Column Headers
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(52, 73, 94); // Dark blue
        $this->SetTextColor(255, 255, 255); // White text
        
        $this->Cell($this->columnWidths[0], 10, 'Village Name', 1, 0, 'L', true);
        $this->Cell($this->columnWidths[1], 10, 'Married', 1, 0, 'C', true);
        $this->Cell($this->columnWidths[2], 10, 'Single', 1, 0, 'C', true);
        $this->Cell($this->columnWidths[3], 10, 'Total People', 1, 1, 'C', true);
        
        $this->SetTextColor(0, 0, 0); // Reset to black
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    function VillageTable($data, $totals) {
        $this->SetFont('Arial', '', 10);
        $fill = false;
        
        foreach ($data as $row) {
            $this->SetFillColor(240, 240, 240); // Light gray for alternating rows
            
            $this->Cell($this->columnWidths[0], 8, utf8_decode($row['name']), 1, 0, 'L', $fill);
            $this->Cell($this->columnWidths[1], 8, number_format($row['Married_People']), 1, 0, 'C', $fill);
            $this->Cell($this->columnWidths[2], 8, number_format($row['Single_People']), 1, 0, 'C', $fill);
            $this->Cell($this->columnWidths[3], 8, number_format($row['Total_Members']), 1, 1, 'C', $fill);
            
            $fill = !$fill;
        }
        
        // Add totals row
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(52, 152, 219); // Blue background
        $this->SetTextColor(255, 255, 255); // White text
        
        $this->Cell($this->columnWidths[0], 10, 'TOTAL', 1, 0, 'L', true);
        $this->Cell($this->columnWidths[1], 10, number_format($totals['married']), 1, 0, 'C', true);
        $this->Cell($this->columnWidths[2], 10, number_format($totals['single']), 1, 0, 'C', true);
        $this->Cell($this->columnWidths[3], 10, number_format($totals['total']), 1, 1, 'C', true);
        
        $this->SetTextColor(0, 0, 0); // Reset to black
    }

    function AddSummary($totals) {
        $this->Ln(10);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'Summary Statistics:', 0, 1, 'L');
        
        $this->SetFont('Arial', '', 10);
        $this->Cell(80, 7, 'Total Married People:', 0, 0, 'L');
        $this->Cell(0, 7, number_format($totals['married']), 0, 1, 'L');
        
        $this->Cell(80, 7, 'Total Single People:', 0, 0, 'L');
        $this->Cell(0, 7, number_format($totals['single']), 0, 1, 'L');
        
        $this->Cell(80, 7, 'Total People:', 0, 0, 'L');
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 7, number_format($totals['total']), 0, 1, 'L');
        
        // Calculate percentages
        if ($totals['total'] > 0) {
            $marriedPercent = ($totals['married'] / $totals['total']) * 100;
            $singlePercent = ($totals['single'] / $totals['total']) * 100;
            
            $this->Ln(5);
            $this->SetFont('Arial', '', 10);
            $this->Cell(80, 7, 'Married Percentage:', 0, 0, 'L');
            $this->Cell(0, 7, number_format($marriedPercent, 2) . '%', 0, 1, 'L');
            
            $this->Cell(80, 7, 'Single Percentage:', 0, 0, 'L');
            $this->Cell(0, 7, number_format($singlePercent, 2) . '%', 0, 1, 'L');
        }
    }
}

// Create PDF instance
$pdf = new PDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

// Add the table
$pdf->VillageTable($villageDetails, $villageTotals);

// Add summary statistics
$pdf->AddSummary($villageTotals);

// Output the PDF
$filename = 'Villages_Report_' . date('Y-m-d_His') . '.pdf';
$pdf->Output('D', $filename);

<?php

require_once __DIR__ . '/db.php';

require_permission('warnings.manage');



$format = $_GET['format'] ?? 'csv';



// Fetch all warnings with related data

try {

    $stmt = $pdo->query("SELECT 

                            w.id,

                            w.date,

                            CONCAT(p.first_name, ' ', p.last_name) as person_name,

                            p.cnic,

                            vt.title as violation_type,

                            w.severity,

                            w.description,

                            (SELECT COUNT(*) FROM actions WHERE warning_id = w.id) as action_count

                          FROM warnings w

                          JOIN persons p ON w.person_id = p.id

                          JOIN violation_types vt ON w.violation_id = vt.violation_id

                          ORDER BY w.date DESC");

    $warnings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    die("Error fetching data: " . $e->getMessage());

}



if ($format === 'csv') {

    // CSV Export

    header('Content-Type: text/csv');

    header('Content-Disposition: attachment; filename="warnings_report_' . date('Y-m-d') . '.csv"');

    

    $output = fopen('php://output', 'w');

    

    // Headers

    fputcsv($output, ['ID', 'Date', 'Person Name', 'CNIC', 'Violation Type', 'Severity', 'Description', 'Actions Taken']);

    

    // Data

    foreach ($warnings as $warning) {

        fputcsv($output, [

            $warning['id'],

            $warning['date'],

            $warning['person_name'],

            $warning['cnic'],

            $warning['violation_type'],

            $warning['severity'],

            $warning['description'],

            $warning['action_count']

        ]);

    }

    

    fclose($output);

    exit;

}



if ($format === 'excel') {

    // Simple Excel export using HTML table

    header('Content-Type: application/vnd.ms-excel');

    header('Content-Disposition: attachment; filename="warnings_report_' . date('Y-m-d') . '.xls"');

    

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';

    echo '<head><meta charset="UTF-8"></head>';

    echo '<body>';

    echo '<table border="1">';

    echo '<tr style="background-color: #4472C4; color: white; font-weight: bold;">';

    echo '<th>ID</th><th>Date</th><th>Person Name</th><th>CNIC</th><th>Violation Type</th><th>Severity</th><th>Description</th><th>Actions Taken</th>';

    echo '</tr>';

    

    foreach ($warnings as $warning) {

        echo '<tr>';

        echo '<td>' . htmlspecialchars($warning['id']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['date']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['person_name']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['cnic']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['violation_type']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['severity']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['description']) . '</td>';

        echo '<td>' . htmlspecialchars($warning['action_count']) . '</td>';

        echo '</tr>';

    }

    

    echo '</table>';

    echo '</body></html>';

    exit;

}



if ($format === 'pdf') {

    // PDF Export using FPDF

    require_once __DIR__ . '/lib/fpdf/fpdf.php';

    

    class WarningReportPDF extends FPDF {

        function Header() {

            $this->SetFont('Arial', 'B', 16);

            $this->Cell(0, 10, 'Warning Report', 0, 1, 'C');

            $this->SetFont('Arial', '', 10);

            $this->Cell(0, 5, 'Generated on: ' . date('F d, Y'), 0, 1, 'C');

            $this->Ln(5);

            

            // Table header

            $this->SetFont('Arial', 'B', 9);

            $this->SetFillColor(68, 114, 196);

            $this->SetTextColor(255, 255, 255);

            $this->Cell(15, 7, 'ID', 1, 0, 'C', true);

            $this->Cell(25, 7, 'Date', 1, 0, 'C', true);

            $this->Cell(45, 7, 'Person Name', 1, 0, 'C', true);

            $this->Cell(35, 7, 'CNIC', 1, 0, 'C', true);

            $this->Cell(45, 7, 'Violation Type', 1, 0, 'C', true);

            $this->Cell(25, 7, 'Severity', 1, 1, 'C', true);

            

            $this->SetTextColor(0, 0, 0);

        }

        

        function Footer() {

            $this->SetY(-15);

            $this->SetFont('Arial', 'I', 8);

            $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');

        }

    }

    

    $pdf = new WarningReportPDF('L', 'mm', 'A4');

    $pdf->AddPage();

    $pdf->SetFont('Arial', '', 8);

    

    foreach ($warnings as $warning) {

        $pdf->Cell(15, 6, $warning['id'], 1, 0, 'C');

        $pdf->Cell(25, 6, $warning['date'], 1, 0, 'C');

        $pdf->Cell(45, 6, substr($warning['person_name'], 0, 25), 1, 0, 'L');

        $pdf->Cell(35, 6, $warning['cnic'], 1, 0, 'C');

        $pdf->Cell(45, 6, substr($warning['violation_type'], 0, 25), 1, 0, 'L');

        $pdf->Cell(25, 6, $warning['severity'], 1, 1, 'C');

    }

    

    $pdf->Output('D', 'warnings_report_' . date('Y-m-d') . '.pdf');

    exit;

}

?>


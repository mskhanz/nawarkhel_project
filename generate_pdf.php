<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/db.php';
require_role(['admin','editor']);
require_once __DIR__ . '/lib/fpdf/fpdf.php';

class PDF extends FPDF {
    private $reportType;
    private $pageTitle;

    function __construct($reportType = 'people') {
        parent::__construct();
        $this->reportType = $reportType;
        $this->pageTitle = $this->getPageTitle();
    }

    // Helper function to normalize and truncate text
    function normalizeText($text, $length = 30) {
        $text = strip_tags(trim($text));
        if (mb_strlen($text) > $length) {
            $text = mb_substr($text, 0, $length - 3) . '...';
        }
        return $text;
    }

    private function getPageTitle() {
        switch($this->reportType) {
            case 'people':
                return 'Nawarkhel Family Record';
            case 'blood_groups':
                return 'Blood Groups Distribution';
            case 'education':
                return 'Education Levels Report';
            case 'specialization':
                return 'Specialization Areas Report';
            default:
                return 'Nawarkhel Report';
        }
    }

    // Page header
    function Header() {
        // Logo
        if(file_exists(__DIR__ . '/img/nk-logo.png')) {
            $this->Image(__DIR__ . '/img/nk-logo.png', 10, 6, 20);
            $this->Cell(20); // Move to the right of logo
        }
        
        $this->SetFont('Arial','B',14);
        $this->Cell(0,10, $this->pageTitle,0,1,'C');
        $this->Ln(3);

        // Table header based on report type
        $this->SetFont('Arial','B',10);
        switch($this->reportType) {
            case 'people':
                $this->Cell(12,10,'S.No',1,0,'C');
                $this->Cell(15,10,'ID',1,0,'C');
                $this->Cell(40,10,'Full Name',1,0,'C');
                $this->Cell(38,10,'Father Name',1,0,'C');
                $this->Cell(30,10,'Village',1,0,'C');
                $this->Cell(15,10,'Age',1,0,'C');
                $this->Cell(30,10,'Contact No',1,1,'C');
                break;
            case 'blood_groups':
                $this->Cell(40,10,'Blood Group',1,0,'C');
                $this->Cell(40,10,'Count',1,0,'C');
                $this->Cell(110,10,'Description',1,1,'C');
                break;
            case 'education':
                $this->Cell(80,10,'Education Level',1,0,'C');
                $this->Cell(40,10,'Count',1,0,'C');
                $this->Cell(70,10,'Percentage',1,1,'C');
                break;
            case 'specialization':
                $this->Cell(80,10,'Specialization',1,0,'C');
                $this->Cell(40,10,'Count',1,0,'C');
                $this->Cell(70,10,'Details',1,1,'C');
                break;
        }
    }

    // Page footer
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
        $this->Cell(0,10,'Generated on: ' . date('Y-m-d H:i:s'),0,0,'R');
    }
}

// Get report type from URL
$type = isset($_GET['type']) ? $_GET['type'] : 'people';

// Initialize PDF with report type
$pdf = new PDF($type);
$pdf->AliasNbPages();
$pdf->AddPage();

// Prepare SQL based on report type
switch($type) {
    case 'people':
        $sql = "SELECT 
            p.*,
            TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age,
            MAX(CASE WHEN rv.relation = '2nd Generation (Father)' THEN rv.name END) AS Father,
            MAX(CASE WHEN rv.relation = '3rd Generation (Grandfather)' THEN rv.name END) AS GrandFather,
            v.name AS village
        FROM persons p
        LEFT JOIN villages v ON p.village_id = v.id
        LEFT JOIN relatives rv ON rv.person_id = p.id
        GROUP BY p.id
        ORDER BY p.id";
        break;
        
    case 'blood_groups':
        $sql = "SELECT 
            blood_group,
            COUNT(*) as count,
            CONCAT(COUNT(*), ' people') as description
        FROM persons 
        WHERE blood_group IS NOT NULL AND blood_group != ''
        GROUP BY blood_group 
        ORDER BY blood_group";
        break;
        
    case 'education':
        $sql = "SELECT 
            e.name,
            COUNT(pe.person_id) as count,
            CONCAT(ROUND(COUNT(pe.person_id) * 100.0 / (SELECT COUNT(*) FROM persons), 2), '%') as percentage
        FROM education_levels e
        LEFT JOIN person_education pe ON e.id = pe.education_level_id
        GROUP BY e.id, e.name
        ORDER BY e.id";
        break;
        
    case 'specialization':
        $sql = "SELECT 
            s.name,
            COUNT(ps.person_id) as count,
            CONCAT(COUNT(ps.person_id), ' specialists') as details
        FROM specializations s
        LEFT JOIN person_specialization ps ON s.id = ps.specialization_id
        GROUP BY s.id, s.name
        ORDER BY s.id";
        break;
        
    default:
        die("Invalid report type");
}

$rows = $pdo->query($sql)->fetchAll();

$pdf->SetFont('Arial','',9);

// Generate report based on type
switch($type) {
    case 'people':
        $sno = 1;
        foreach($rows as $r){
            // Set font for data
            $pdf->SetFont('Arial', '', 9);
            
            $pdf->Cell(12,10,$sno++,1,0,'C'); // Serial Number
            $pdf->Cell(15,10,$r['id'],1,0,'C'); // ID
            $pdf->Cell(40,10,$pdf->normalizeText($r['full_name'], 25),1,0,'L');
            $pdf->Cell(38,10,$pdf->normalizeText($r['Father'], 24),1,0,'L');
            $pdf->Cell(30,10,$pdf->normalizeText($r['village'], 18),1,0,'L');
            $pdf->Cell(15,10,$r['age'] ? $r['age'] : 'N/A',1,0,'C'); // Age
            $pdf->Cell(30,10,$r['contact_no'],1,1,'C');
        }
        break;

    case 'blood_groups':
        foreach($rows as $r){
            $pdf->Cell(40,10,$r['blood_group'],1,0,'C');
            $pdf->Cell(40,10,$r['count'],1,0,'C');
            $pdf->Cell(110,10,$r['description'],1,1,'L');
        }
        break;

    case 'education':
        foreach($rows as $r){
            $pdf->Cell(80,10,$r['name'],1,0,'L');
            $pdf->Cell(40,10,$r['count'],1,0,'C');
            $pdf->Cell(70,10,$r['percentage'],1,1,'C');
        }
        break;

    case 'specialization':
        foreach($rows as $r){
            $pdf->Cell(80,10,$r['name'],1,0,'L');
            $pdf->Cell(40,10,$r['count'],1,0,'C');
            $pdf->Cell(70,10,$r['details'],1,1,'L');
        }
        break;
}

// Generate filename based on report type
$filename = 'nawarkhel_' . $type . '_report_' . date('Y-m-d') . '.pdf';

// Output the PDF
$pdf->Output('D', $filename);
exit;
?>

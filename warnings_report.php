<?php

require_once __DIR__ . '/db.php';

require_permission('warnings.reports');

$page_title = 'Warning Reports';

include 'header.php';



// Get current month and year

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');



// Fetch monthly statistics

$monthly_stats = [];

try {

    $stmt = $pdo->prepare("SELECT 

                            MONTH(date) as month,

                            YEAR(date) as year,

                            COUNT(*) as total_warnings,

                            SUM(CASE WHEN severity = 'Minor' THEN 1 ELSE 0 END) as minor_count,

                            SUM(CASE WHEN severity = 'Major' THEN 1 ELSE 0 END) as major_count,

                            SUM(CASE WHEN severity = 'Final Warning' THEN 1 ELSE 0 END) as final_count

                          FROM warnings

                          WHERE YEAR(date) = ?

                          GROUP BY YEAR(date), MONTH(date)

                          ORDER BY month");

    $stmt->execute([$selected_year]);

    $monthly_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $monthly_stats = [];

}



// Fetch violation type statistics

$violation_stats = [];

try {

    $stmt = $pdo->query("SELECT vt.title, COUNT(w.id) as count

                         FROM violation_types vt

                         LEFT JOIN warnings w ON vt.violation_id = w.violation_id

                         GROUP BY vt.violation_id, vt.title

                         ORDER BY count DESC");

    $violation_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $violation_stats = [];

}



// Fetch severity statistics

$severity_stats = [];

try {

    $stmt = $pdo->query("SELECT severity, COUNT(*) as count

                         FROM warnings

                         GROUP BY severity");

    $severity_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $severity_stats = [];

}



// Calculate totals

$total_warnings = array_sum(array_column($severity_stats, 'count'));

?>



<style>

    .stat-card {

        background: white;

        border-radius: 15px;

        padding: 1.5rem;

        box-shadow: 0 4px 15px rgba(0,0,0,0.1);

        text-align: center;

        transition: all 0.3s;

    }

    .stat-card:hover {

        transform: translateY(-5px);

        box-shadow: 0 8px 25px rgba(0,0,0,0.15);

    }

    .stat-icon {

        font-size: 3rem;

        margin-bottom: 1rem;

    }

    .stat-number {

        font-size: 2.5rem;

        font-weight: bold;

        margin-bottom: 0.5rem;

    }

    .chart-container {

        background: white;

        border-radius: 15px;

        padding: 2rem;

        box-shadow: 0 4px 15px rgba(0,0,0,0.1);

        margin-bottom: 2rem;

    }

</style>



<!-- Include Chart.js -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>



<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="mb-0">

            <i class="bi bi-graph-up text-info me-2"></i>Warning Reports & Analytics

        </h2>

        <div>

            <a href="warnings_list.php" class="btn btn-outline-primary me-2">

                <i class="bi bi-list-ul me-1"></i>View Warnings

            </a>

            <button onclick="window.print()" class="btn btn-outline-secondary me-2">

                <i class="bi bi-printer me-1"></i>Print

            </button>

            <div class="btn-group">

                <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">

                    <i class="bi bi-download me-1"></i>Export

                </button>

                <ul class="dropdown-menu">

                    <li><a class="dropdown-item" href="warning_export.php?format=pdf">

                        <i class="bi bi-file-pdf me-2"></i>PDF

                    </a></li>

                    <li><a class="dropdown-item" href="warning_export.php?format=excel">

                        <i class="bi bi-file-excel me-2"></i>Excel

                    </a></li>

                    <li><a class="dropdown-item" href="warning_export.php?format=csv">

                        <i class="bi bi-file-csv me-2"></i>CSV

                    </a></li>

                </ul>

            </div>

        </div>

    </div>



    <!-- Year Selector -->

    <div class="mb-4">

        <form method="GET" class="row g-2 align-items-center">

            <div class="col-auto">

                <label class="col-form-label">Year:</label>

            </div>

            <div class="col-auto">

                <select name="year" class="form-select" onchange="this.form.submit()">

                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>

                        <option value="<?= $y ?>" <?= $y == $selected_year ? 'selected' : '' ?>><?= $y ?></option>

                    <?php endfor; ?>

                </select>

            </div>

        </form>

    </div>



    <!-- Summary Statistics -->

    <div class="row g-4 mb-4">

        <div class="col-md-3">

            <div class="stat-card" style="border-left: 4px solid #6c757d;">

                <div class="stat-icon">📊</div>

                <div class="stat-number"><?= number_format($total_warnings) ?></div>

                <div class="text-muted">Total Warnings</div>

            </div>

        </div>

        <?php foreach ($severity_stats as $stat): ?>

            <?php

            $color = $stat['severity'] === 'Minor' ? '#ffc107' : 

                    ($stat['severity'] === 'Major' ? '#ff9800' : '#dc3545');

            ?>

            <div class="col-md-3">

                <div class="stat-card" style="border-left: 4px solid <?= $color ?>;">

                    <div class="stat-icon">

                        <?= $stat['severity'] === 'Minor' ? '⚠️' : 

                           ($stat['severity'] === 'Major' ? '🔴' : '🚨') ?>

                    </div>

                    <div class="stat-number"><?= number_format($stat['count']) ?></div>

                    <div class="text-muted"><?= htmlspecialchars($stat['severity']) ?></div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>



    <!-- Charts Row -->

    <div class="row g-4 mb-4">

        <!-- Monthly Trend -->

        <div class="col-md-8">

            <div class="chart-container">

                <h5 class="mb-3">Monthly Trend - <?= $selected_year ?></h5>

                <canvas id="monthlyTrendChart"></canvas>

            </div>

        </div>



        <!-- Severity Distribution -->

        <div class="col-md-4">

            <div class="chart-container">

                <h5 class="mb-3">Severity Distribution</h5>

                <canvas id="severityChart"></canvas>

            </div>

        </div>

    </div>



    <!-- Violation Types Chart -->

    <div class="row g-4 mb-4">

        <div class="col-md-12">

            <div class="chart-container">

                <h5 class="mb-3">Warnings by Violation Type</h5>

                <canvas id="violationChart"></canvas>

            </div>

        </div>

    </div>



    <!-- Detailed Table -->

    <div class="chart-container">

        <h5 class="mb-3">Monthly Breakdown</h5>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead class="table-light">

                    <tr>

                        <th>Month</th>

                        <th class="text-center">Total</th>

                        <th class="text-center">Minor</th>

                        <th class="text-center">Major</th>

                        <th class="text-center">Final Warning</th>

                    </tr>

                </thead>

                <tbody>

                    <?php

                    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

                    $monthly_data = array_column($monthly_stats, null, 'month');

                    

                    for ($m = 1; $m <= 12; $m++):

                        $data = $monthly_data[$m] ?? null;

                    ?>

                        <tr>

                            <td><?= $months[$m-1] ?> <?= $selected_year ?></td>

                            <td class="text-center">

                                <strong><?= $data ? number_format($data['total_warnings']) : '0' ?></strong>

                            </td>

                            <td class="text-center"><?= $data ? number_format($data['minor_count']) : '0' ?></td>

                            <td class="text-center"><?= $data ? number_format($data['major_count']) : '0' ?></td>

                            <td class="text-center"><?= $data ? number_format($data['final_count']) : '0' ?></td>

                        </tr>

                    <?php endfor; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>



<script>

// Prepare data for charts

const monthlyData = <?= json_encode($monthly_stats) ?>;

const violationData = <?= json_encode($violation_stats) ?>;

const severityData = <?= json_encode($severity_stats) ?>;



// Monthly Trend Chart

const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const monthlyValues = new Array(12).fill(0);

const minorValues = new Array(12).fill(0);

const majorValues = new Array(12).fill(0);

const finalValues = new Array(12).fill(0);



monthlyData.forEach(item => {

    const idx = item.month - 1;

    monthlyValues[idx] = parseInt(item.total_warnings);

    minorValues[idx] = parseInt(item.minor_count);

    majorValues[idx] = parseInt(item.major_count);

    finalValues[idx] = parseInt(item.final_count);

});



new Chart(document.getElementById('monthlyTrendChart'), {

    type: 'line',

    data: {

        labels: monthLabels,

        datasets: [{

            label: 'Minor',

            data: minorValues,

            borderColor: '#ffc107',

            backgroundColor: 'rgba(255, 193, 7, 0.1)',

            tension: 0.4

        }, {

            label: 'Major',

            data: majorValues,

            borderColor: '#ff9800',

            backgroundColor: 'rgba(255, 152, 0, 0.1)',

            tension: 0.4

        }, {

            label: 'Final Warning',

            data: finalValues,

            borderColor: '#dc3545',

            backgroundColor: 'rgba(220, 53, 69, 0.1)',

            tension: 0.4

        }]

    },

    options: {

        responsive: true,

        plugins: {

            legend: { position: 'top' }

        }

    }

});



// Severity Pie Chart

new Chart(document.getElementById('severityChart'), {

    type: 'doughnut',

    data: {

        labels: severityData.map(item => item.severity),

        datasets: [{

            data: severityData.map(item => parseInt(item.count)),

            backgroundColor: ['#ffc107', '#ff9800', '#dc3545']

        }]

    },

    options: {

        responsive: true,

        plugins: {

            legend: { position: 'bottom' }

        }

    }

});



// Violation Types Bar Chart

new Chart(document.getElementById('violationChart'), {

    type: 'bar',

    data: {

        labels: violationData.map(item => item.title),

        datasets: [{

            label: 'Number of Warnings',

            data: violationData.map(item => parseInt(item.count)),

            backgroundColor: 'rgba(102, 126, 234, 0.8)',

            borderColor: 'rgba(102, 126, 234, 1)',

            borderWidth: 1

        }]

    },

    options: {

        responsive: true,

        scales: {

            y: {

                beginAtZero: true,

                ticks: {

                    stepSize: 1

                }

            }

        }

    }

});

</script>



<?php include 'footer.php'; ?>


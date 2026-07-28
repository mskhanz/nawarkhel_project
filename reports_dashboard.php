<?php
/**
 * Dispute Reports Dashboard
 * Statistics and analytics for dispute management
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor', 'viewer']);

$page_title = "Dispute Reports & Statistics";

// Date filters
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get overall statistics
$stats = [];

// Total disputes
$stmt = $pdo->query("SELECT COUNT(*) FROM disputes");
$stats['total'] = $stmt->fetchColumn();

// Status breakdown
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count
    FROM disputes
    GROUP BY status
");
while ($row = $stmt->fetch()) {
    $stats['by_status'][$row['status']] = $row['count'];
}

// Disputes in date range
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM disputes 
    WHERE submitted_at BETWEEN ? AND ?
");
$stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
$stats['in_range'] = $stmt->fetchColumn();

// Average resolution time (in days)
$stmt = $pdo->query("
    SELECT AVG(DATEDIFF(resolved_at, submitted_at)) as avg_days
    FROM disputes
    WHERE status = 'Resolved' AND resolved_at IS NOT NULL
");
$stats['avg_resolution_days'] = round($stmt->fetchColumn(), 1);

// Total jirga panel members
$stmt = $pdo->query("SELECT COUNT(*) FROM jirga_panel WHERE is_active = 1");
$stats['active_panel_members'] = $stmt->fetchColumn();

// Total hearings
$stmt = $pdo->query("SELECT COUNT(*) FROM jirga_hearings");
$stats['total_hearings'] = $stmt->fetchColumn();

// Upcoming hearings
$stmt = $pdo->query("
    SELECT COUNT(*) 
    FROM jirga_hearings 
    WHERE status = 'Scheduled' AND hearing_date >= CURDATE()
");
$stats['upcoming_hearings'] = $stmt->fetchColumn();

// Recent disputes (last 10)
$stmt = $pdo->prepare("
    SELECT 
        d.id,
        d.tracking_no,
        d.status,
        d.submitted_at,
        p.full_name AS complainant_name
    FROM disputes d
    INNER JOIN persons p ON d.person_id = p.id
    WHERE d.submitted_at BETWEEN ? AND ?
    ORDER BY d.submitted_at DESC
    LIMIT 10
");
$stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
$recent_disputes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly trend (last 6 months)
$stmt = $pdo->query("
    SELECT 
        DATE_FORMAT(submitted_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM disputes
    WHERE submitted_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(submitted_at, '%Y-%m')
    ORDER BY month ASC
");
$monthly_trend = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row mb-3">
        <div class="col">
            <h2><i class="bi bi-graph-up"></i> Dispute Reports & Statistics</h2>
        </div>
        <div class="col-auto">
            <a href="admin_disputes.php" class="btn btn-outline-primary">
                <i class="bi bi-list"></i> View All Disputes
            </a>
        </div>
    </div>

    <!-- Date Range Filter -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-filter"></i> Apply Filter
                    </button>
                    <a href="reports_dashboard.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h6 class="card-title">Total Disputes</h6>
                    <h2 class="mb-0"><?= $stats['total'] ?></h2>
                    <small>All time</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h6 class="card-title">Resolved</h6>
                    <h2 class="mb-0"><?= $stats['by_status']['Resolved'] ?? 0 ?></h2>
                    <small>
                        <?= $stats['total'] > 0 ? round(($stats['by_status']['Resolved'] ?? 0) / $stats['total'] * 100, 1) : 0 ?>% of total
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h6 class="card-title">Pending</h6>
                    <h2 class="mb-0">
                        <?= ($stats['by_status']['Submitted'] ?? 0) + 
                            ($stats['by_status']['Under Review'] ?? 0) + 
                            ($stats['by_status']['Approved'] ?? 0) ?>
                    </h2>
                    <small>Awaiting action</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h6 class="card-title">Avg Resolution Time</h6>
                    <h2 class="mb-0"><?= $stats['avg_resolution_days'] ?? 'N/A' ?></h2>
                    <small>Days</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Breakdown -->
    <div class="row mb-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-pie-chart"></i> Disputes by Status</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th class="text-end">Count</th>
                                    <th class="text-end">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['by_status'] as $status => $count): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($status) ?></td>
                                        <td class="text-end"><strong><?= $count ?></strong></td>
                                        <td class="text-end">
                                            <?= $stats['total'] > 0 ? round($count / $stats['total'] * 100, 1) : 0 ?>%
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-graph-up"></i> Monthly Trend</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th class="text-end">Disputes Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($monthly_trend)): ?>
                                    <tr>
                                        <td colspan="2" class="text-center text-muted">No data available</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($monthly_trend as $month): ?>
                                        <tr>
                                            <td><?= date('F Y', strtotime($month['month'] . '-01')) ?></td>
                                            <td class="text-end"><strong><?= $month['count'] ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Stats -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="bi bi-people text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-2"><?= $stats['active_panel_members'] ?></h3>
                    <p class="text-muted mb-0">Active Jirga Panel Members</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="bi bi-calendar-event text-warning" style="font-size: 3rem;"></i>
                    <h3 class="mt-2"><?= $stats['total_hearings'] ?></h3>
                    <p class="text-muted mb-0">Total Hearings Conducted</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="bi bi-calendar-check text-success" style="font-size: 3rem;"></i>
                    <h3 class="mt-2"><?= $stats['upcoming_hearings'] ?></h3>
                    <p class="text-muted mb-0">Upcoming Hearings</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Disputes -->
    <div class="card">
        <div class="card-header">
            <h6 class="mb-0"><i class="bi bi-clock-history"></i> Recent Disputes (<?= $startDate ?> to <?= $endDate ?>)</h6>
        </div>
        <div class="card-body">
            <?php if (empty($recent_disputes)): ?>
                <p class="text-muted text-center">No disputes in selected date range</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tracking No</th>
                                <th>Complainant</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_disputes as $dispute): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($dispute['tracking_no']) ?></strong></td>
                                    <td><?= htmlspecialchars($dispute['complainant_name']) ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = 'secondary';
                                        switch ($dispute['status']) {
                                            case 'Submitted': $badgeClass = 'primary'; break;
                                            case 'Approved': $badgeClass = 'success'; break;
                                            case 'Rejected': $badgeClass = 'danger'; break;
                                            case 'Under Hearing': $badgeClass = 'info'; break;
                                            case 'Resolved': $badgeClass = 'success'; break;
                                        }
                                        ?>
                                        <span class="badge bg-<?= $badgeClass ?>">
                                            <?= htmlspecialchars($dispute['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($dispute['submitted_at'])) ?></td>
                                    <td>
                                        <a href="dispute_details.php?id=<?= $dispute['id'] ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>

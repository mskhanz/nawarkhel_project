<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ActivityLogger.php';
// require_role(['admin']); // Uncomment if you want only admin access
$page_title = 'User Login Sessions';
include 'header.php';

$logger = getActivityLogger();

// Get filter parameters
$filter_username = $_GET['username'] ?? '';
$filter_status = $_GET['status'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

// Build filters array
$filters = [];
if ($filter_username) $filters['username'] = $filter_username;
if ($filter_status) $filters['status'] = $filter_status;

// Get sessions
$sessions = $logger->getUserSessions($filters, $limit);

// Get unique usernames for filter
$stmt = $pdo->query("SELECT DISTINCT username FROM user_sessions ORDER BY username");
$usernames = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Calculate statistics
$active_count = 0;
$logged_out_count = 0;
$total_duration = 0;

foreach ($sessions as $session) {
    if ($session['status'] === 'active') {
        $active_count++;
    } else {
        $logged_out_count++;
        $total_duration += $session['session_duration'] ?? 0;
    }
}

$avg_duration = $logged_out_count > 0 ? round($total_duration / $logged_out_count) : 0;
?>

<style>
    .stats-card {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 8px 25px rgba(17, 153, 142, 0.3);
    }
    
    .stat-item {
        background: rgba(255,255,255,0.15);
        backdrop-filter: blur(10px);
        border-radius: 10px;
        padding: 1rem;
        text-align: center;
        border: 1px solid rgba(255,255,255,0.2);
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        display: block;
    }
    
    .stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .filter-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
    }
    
    .session-table {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .status-badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 600;
    }
    
    .status-active {
        background: #28a745;
        color: white;
        animation: pulse 2s infinite;
    }
    
    .status-logged_out {
        background: #6c757d;
        color: white;
    }
    
    .status-expired {
        background: #dc3545;
        color: white;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="bi bi-person-badge me-2"></i>User Login Sessions
        </h2>
        <a href="user_activity_logs.php" class="btn btn-primary">
            <i class="bi bi-clock-history me-2"></i>View Activity Logs
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-card">
        <h5 class="mb-3">
            <i class="bi bi-graph-up me-2"></i>Session Statistics
        </h5>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="stat-item">
                    <span class="stat-number"><?= number_format(count($sessions)) ?></span>
                    <span class="stat-label">Total Sessions</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <span class="stat-number"><?= $active_count ?></span>
                    <span class="stat-label">Currently Active</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <span class="stat-number"><?= $logged_out_count ?></span>
                    <span class="stat-label">Completed Sessions</span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-item">
                    <span class="stat-number">
                        <?= floor($avg_duration / 60) ?>m
                    </span>
                    <span class="stat-label">Avg. Session Duration</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filter-card">
        <h5 class="mb-3">
            <i class="bi bi-funnel me-2"></i>Filter Sessions
        </h5>
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Username</label>
                <select name="username" class="form-select">
                    <option value="">All Users</option>
                    <?php foreach ($usernames as $user): ?>
                        <option value="<?= htmlspecialchars($user) ?>" <?= $filter_username === $user ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="logged_out" <?= $filter_status === 'logged_out' ? 'selected' : '' ?>>Logged Out</option>
                    <option value="expired" <?= $filter_status === 'expired' ? 'selected' : '' ?>>Expired</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Limit</label>
                <select name="limit" class="form-select">
                    <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= $limit === 100 ? 'selected' : '' ?>>100</option>
                    <option value="500" <?= $limit === 500 ? 'selected' : '' ?>>500</option>
                    <option value="1000" <?= $limit === 1000 ? 'selected' : '' ?>>1000</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Sessions Table -->
    <div class="session-table">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>
                <i class="bi bi-list-ul me-2"></i>Login Sessions (<?= count($sessions) ?> records)
            </h5>
            <div>
                <button onclick="location.reload()" class="btn btn-outline-primary btn-sm me-2">
                    <i class="bi bi-arrow-clockwise me-1"></i>Refresh
                </button>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Session ID</th>
                        <th>Username</th>
                        <th>Login Time</th>
                        <th>Logout Time</th>
                        <th>Duration</th>
                        <th>IP Address</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sessions)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <p class="mt-2">No sessions found</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td><?= $session['session_id'] ?></td>
                                <td>
                                    <i class="bi bi-person me-1"></i>
                                    <strong><?= htmlspecialchars($session['username']) ?></strong>
                                </td>
                                <td>
                                    <small>
                                        <?= date('M d, Y', strtotime($session['login_time'])) ?><br>
                                        <?= date('h:i:s A', strtotime($session['login_time'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($session['logout_time']): ?>
                                        <small>
                                            <?= date('M d, Y', strtotime($session['logout_time'])) ?><br>
                                            <?= date('h:i:s A', strtotime($session['logout_time'])) ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($session['duration_formatted']) ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($session['ip_address']) ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $session['status'] ?>">
                                        <?php if ($session['status'] === 'active'): ?>
                                            <i class="bi bi-circle-fill me-1"></i>Active
                                        <?php elseif ($session['status'] === 'logged_out'): ?>
                                            <i class="bi bi-check-circle me-1"></i>Logged Out
                                        <?php else: ?>
                                            <i class="bi bi-x-circle me-1"></i>Expired
                                        <?php endif; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

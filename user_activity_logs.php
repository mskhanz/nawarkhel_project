<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ActivityLogger.php';
// require_role(['admin']); // Uncomment if you want only admin access
$page_title = 'User Activity Logs';
include 'header.php';

$logger = getActivityLogger();

// Get filter parameters
$filter_username = $_GET['username'] ?? '';
$filter_activity = $_GET['activity_type'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

// Build filters array
$filters = [];
if ($filter_username) $filters['username'] = $filter_username;
if ($filter_activity) $filters['activity_type'] = $filter_activity;
if ($filter_date_from) $filters['date_from'] = $filter_date_from;
if ($filter_date_to) $filters['date_to'] = $filter_date_to;

// Get logs and stats
$logs = $logger->getActivityLogs($filters, $limit);
$stats = $logger->getActivityStats($filter_username, $filter_date_from, $filter_date_to);

// Get unique usernames for filter
$stmt = $pdo->query("SELECT DISTINCT username FROM user_logs ORDER BY username");
$usernames = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<style>
    .stats-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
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
    
    .log-table {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .activity-badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 600;
    }
    
    .activity-login { background: #28a745; color: white; }
    .activity-logout { background: #6c757d; color: white; }
    .activity-view { background: #17a2b8; color: white; }
    .activity-create { background: #007bff; color: white; }
    .activity-update { background: #ffc107; color: black; }
    .activity-delete { background: #dc3545; color: white; }
    .activity-search { background: #6f42c1; color: white; }
    .activity-export { background: #fd7e14; color: white; }
    .activity-other { background: #6c757d; color: white; }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="bi bi-clock-history me-2"></i>User Activity Logs
        </h2>
        <a href="user_sessions.php" class="btn btn-primary">
            <i class="bi bi-person-badge me-2"></i>View Login Sessions
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-card">
        <h5 class="mb-3">
            <i class="bi bi-graph-up me-2"></i>Activity Statistics
        </h5>
        <div class="row g-3">
            <div class="col-md-2">
                <div class="stat-item">
                    <span class="stat-number"><?= number_format($stats['total_activities'] ?? 0) ?></span>
                    <span class="stat-label">Total Activities</span>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['unique_users'] ?? 0 ?></span>
                    <span class="stat-label">Unique Users</span>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['logins'] ?? 0 ?></span>
                    <span class="stat-label">Logins</span>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['views'] ?? 0 ?></span>
                    <span class="stat-label">Views</span>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-item">
                    <span class="stat-number"><?= ($stats['creates'] ?? 0) + ($stats['updates'] ?? 0) ?></span>
                    <span class="stat-label">Edits</span>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['exports'] ?? 0 ?></span>
                    <span class="stat-label">Exports</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filter-card">
        <h5 class="mb-3">
            <i class="bi bi-funnel me-2"></i>Filter Logs
        </h5>
        <form method="GET" class="row g-3">
            <div class="col-md-3">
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
            <div class="col-md-2">
                <label class="form-label">Activity Type</label>
                <select name="activity_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="login" <?= $filter_activity === 'login' ? 'selected' : '' ?>>Login</option>
                    <option value="logout" <?= $filter_activity === 'logout' ? 'selected' : '' ?>>Logout</option>
                    <option value="view" <?= $filter_activity === 'view' ? 'selected' : '' ?>>View</option>
                    <option value="create" <?= $filter_activity === 'create' ? 'selected' : '' ?>>Create</option>
                    <option value="update" <?= $filter_activity === 'update' ? 'selected' : '' ?>>Update</option>
                    <option value="delete" <?= $filter_activity === 'delete' ? 'selected' : '' ?>>Delete</option>
                    <option value="search" <?= $filter_activity === 'search' ? 'selected' : '' ?>>Search</option>
                    <option value="export" <?= $filter_activity === 'export' ? 'selected' : '' ?>>Export</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date From</label>
                <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filter_date_from) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date To</label>
                <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filter_date_to) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Limit</label>
                <select name="limit" class="form-select">
                    <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= $limit === 100 ? 'selected' : '' ?>>100</option>
                    <option value="500" <?= $limit === 500 ? 'selected' : '' ?>>500</option>
                    <option value="1000" <?= $limit === 1000 ? 'selected' : '' ?>>1000</option>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="log-table">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>
                <i class="bi bi-list-ul me-2"></i>Activity Logs (<?= count($logs) ?> records)
            </h5>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i>Print
            </button>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Date & Time</th>
                        <th>Username</th>
                        <th>Activity</th>
                        <th>Description</th>
                        <th>Page</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <p class="mt-2">No activity logs found</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= $log['log_id'] ?></td>
                                <td>
                                    <small>
                                        <?= date('M d, Y', strtotime($log['created_at'])) ?><br>
                                        <?= date('h:i:s A', strtotime($log['created_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <i class="bi bi-person me-1"></i>
                                    <strong><?= htmlspecialchars($log['username']) ?></strong>
                                </td>
                                <td>
                                    <span class="activity-badge activity-<?= $log['activity_type'] ?>">
                                        <?= ucfirst($log['activity_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($log['activity_description']) ?></small>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(basename($log['page_url'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($log['ip_address']) ?></small>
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

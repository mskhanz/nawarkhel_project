# 🔗 Menu Integration Guide

## Adding Dispute System to Navigation

To integrate the Dispute/Jirga Management System into your existing navigation menu, follow these steps:

---

## Option 1: Add to header.php (Recommended)

### Step 1: Locate Navigation Menu

Open `header.php` and find your navigation menu section (usually inside `<nav>` tags).

### Step 2: Add Dispute Menu Items

Add these menu items to your navigation:

```php
<!-- Add to your existing navigation menu -->

<!-- For Public (No authentication required) -->
<li class="nav-item">
    <a class="nav-link" href="dispute_submit.php">
        <i class="bi bi-file-earmark-plus"></i> Submit Dispute
    </a>
</li>
<li class="nav-item">
    <a class="nav-link" href="citizen_tracking.php">
        <i class="bi bi-search"></i> Track Dispute
    </a>
</li>

<!-- For Admin/Editor (Authentication required) -->
<?php if (isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin', 'editor'])): ?>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-clipboard-check"></i> Disputes
        </a>
        <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="admin_disputes.php">
                <i class="bi bi-list"></i> All Disputes
            </a></li>
            <li><a class="dropdown-item" href="jirga_panel_manage.php">
                <i class="bi bi-people"></i> Jirga Panel
            </a></li>
            <li><a class="dropdown-item" href="reports_dashboard.php">
                <i class="bi bi-graph-up"></i> Reports
            </a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="dispute_submit.php">
                <i class="bi bi-plus-circle"></i> New Dispute
            </a></li>
        </ul>
    </li>
<?php endif; ?>
```

---

## Option 2: Add to Sidebar (If using sidebar layout)

If your project uses a sidebar navigation:

```php
<!-- Sidebar Navigation -->
<div class="sidebar">
    <!-- Existing menu items... -->
    
    <!-- Public Section -->
    <div class="sidebar-section">
        <h6 class="sidebar-heading">Public Services</h6>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dispute_submit.php">
                    <i class="bi bi-file-earmark-plus"></i> Submit Dispute
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="citizen_tracking.php">
                    <i class="bi bi-search"></i> Track Dispute
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Admin Section -->
    <?php if (isset($_SESSION['user'])): ?>
        <div class="sidebar-section">
            <h6 class="sidebar-heading">Dispute Management</h6>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="admin_disputes.php">
                        <i class="bi bi-clipboard-check"></i> Manage Disputes
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="jirga_panel_manage.php">
                        <i class="bi bi-people"></i> Jirga Panel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="reports_dashboard.php">
                        <i class="bi bi-graph-up"></i> Statistics
                    </a>
                </li>
            </ul>
        </div>
    <?php endif; ?>
</div>
```

---

## Option 3: Add to Dashboard Cards

If you have a dashboard with card-based navigation (like `dashboard.php`):

```php
<!-- Add to dashboard.php -->

<!-- Public Card (Always visible) -->
<div class="col-md-6 col-lg-4">
    <div class="card hover-shadow">
        <div class="card-body text-center">
            <i class="bi bi-clipboard-check text-primary" style="font-size: 3rem;"></i>
            <h5 class="card-title mt-3">Disputes & Jirga</h5>
            <p class="card-text text-muted">Submit or track dispute cases</p>
            <div class="d-grid gap-2">
                <a href="dispute_submit.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Submit Dispute
                </a>
                <a href="citizen_tracking.php" class="btn btn-outline-secondary">
                    <i class="bi bi-search"></i> Track Status
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Admin Card (Only for logged-in admins) -->
<?php if (isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin', 'editor'])): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card hover-shadow border-warning">
            <div class="card-header bg-warning text-white">
                <h6 class="mb-0">Dispute Management</h6>
            </div>
            <div class="card-body">
                <?php
                // Get dispute counts
                $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM disputes GROUP BY status");
                $counts = [];
                while ($row = $stmt->fetch()) {
                    $counts[$row['status']] = $row['count'];
                }
                ?>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Pending</span>
                        <span class="badge bg-primary"><?= $counts['Submitted'] ?? 0 ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Under Hearing</span>
                        <span class="badge bg-info"><?= $counts['Under Hearing'] ?? 0 ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Resolved</span>
                        <span class="badge bg-success"><?= $counts['Resolved'] ?? 0 ?></span>
                    </li>
                </ul>
                <div class="d-grid gap-2 mt-3">
                    <a href="admin_disputes.php" class="btn btn-warning">
                        <i class="bi bi-list"></i> Manage Disputes
                    </a>
                    <a href="reports_dashboard.php" class="btn btn-outline-secondary">
                        <i class="bi bi-graph-up"></i> View Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
```

---

## Option 4: Standalone Landing Page

Create a dedicated landing page `dispute_index.php`:

```php
<?php
require __DIR__ . '/db.php';
$page_title = "Dispute & Jirga Management";
require __DIR__ . '/header.php';
?>

<div class="container mt-5">
    <div class="text-center mb-5">
        <h1><i class="bi bi-clipboard-check"></i> Dispute & Jirga Management</h1>
        <p class="lead text-muted">Traditional arbitration and dispute resolution system</p>
    </div>

    <div class="row justify-content-center">
        <!-- Citizen Access -->
        <div class="col-md-5 mb-4">
            <div class="card h-100 shadow">
                <div class="card-body text-center">
                    <i class="bi bi-person-circle text-primary" style="font-size: 4rem;"></i>
                    <h3 class="mt-3">For Citizens</h3>
                    <p>Submit disputes, track status, and view decisions</p>
                    <div class="d-grid gap-2 mt-4">
                        <a href="dispute_submit.php" class="btn btn-primary btn-lg">
                            <i class="bi bi-file-earmark-plus"></i> Submit New Dispute
                        </a>
                        <a href="citizen_tracking.php" class="btn btn-outline-primary btn-lg">
                            <i class="bi bi-search"></i> Track Dispute Status
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admin Access -->
        <div class="col-md-5 mb-4">
            <div class="card h-100 shadow border-warning">
                <div class="card-body text-center">
                    <i class="bi bi-shield-check text-warning" style="font-size: 4rem;"></i>
                    <h3 class="mt-3">For Administrators</h3>
                    <p>Manage disputes, assign panels, and generate reports</p>
                    <?php if (isset($_SESSION['user'])): ?>
                        <div class="d-grid gap-2 mt-4">
                            <a href="admin_disputes.php" class="btn btn-warning btn-lg">
                                <i class="bi bi-clipboard-check"></i> Manage Disputes
                            </a>
                            <a href="jirga_panel_manage.php" class="btn btn-outline-warning btn-lg">
                                <i class="bi bi-people"></i> Jirga Panel
                            </a>
                            <a href="reports_dashboard.php" class="btn btn-outline-warning btn-lg">
                                <i class="bi bi-graph-up"></i> Reports
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-grid mt-4">
                            <a href="login.php" class="btn btn-warning btn-lg">
                                <i class="bi bi-box-arrow-in-right"></i> Admin Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics (if logged in) -->
    <?php if (isset($_SESSION['user'])): ?>
        <div class="row mt-5">
            <div class="col-12">
                <h4 class="text-center mb-4">Quick Statistics</h4>
            </div>
            <?php
            $stats = [];
            $stmt = $pdo->query("SELECT COUNT(*) FROM disputes");
            $stats['total'] = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM disputes WHERE status = 'Resolved'");
            $stats['resolved'] = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM jirga_panel WHERE is_active = 1");
            $stats['panel'] = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM jirga_hearings WHERE status = 'Scheduled' AND hearing_date >= CURDATE()");
            $stats['upcoming'] = $stmt->fetchColumn();
            ?>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-primary"><?= $stats['total'] ?></h2>
                        <p class="text-muted mb-0">Total Disputes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-success"><?= $stats['resolved'] ?></h2>
                        <p class="text-muted mb-0">Resolved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-info"><?= $stats['panel'] ?></h2>
                        <p class="text-muted mb-0">Panel Members</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h2 class="text-warning"><?= $stats['upcoming'] ?></h2>
                        <p class="text-muted mb-0">Upcoming Hearings</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>
```

Then add link in main navigation:
```php
<a href="dispute_index.php" class="btn btn-primary">
    <i class="bi bi-clipboard-check"></i> Disputes
</a>
```

---

## 📱 Mobile Menu Example

For mobile-responsive navigation:

```php
<!-- Mobile Toggle Button -->
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
    <span class="navbar-toggler-icon"></span>
</button>

<!-- Collapsible Menu -->
<div class="collapse navbar-collapse" id="navbarNav">
    <ul class="navbar-nav">
        <!-- Existing items... -->
        
        <!-- Dispute Menu -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                Disputes
            </a>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="dispute_submit.php">Submit Dispute</a></li>
                <li><a class="dropdown-item" href="citizen_tracking.php">Track Status</a></li>
                <?php if (isset($_SESSION['user'])): ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="admin_disputes.php">Manage (Admin)</a></li>
                <?php endif; ?>
            </ul>
        </li>
    </ul>
</div>
```

---

## ✅ Recommended Approach

**For your nawarkhel_project**, I recommend:

1. **Add to header.php** - Option 1 (dropdown menu)
2. **Add card to dashboard.php** - Option 3 (quick access)
3. Create standalone landing page as main entry point

This gives users multiple access points while maintaining clean navigation.

---

## 🎨 Icon Reference

Bootstrap Icons used in this system:
- `bi-clipboard-check` - Main disputes icon
- `bi-file-earmark-plus` - Submit dispute
- `bi-search` - Track/search
- `bi-people` - Jirga panel
- `bi-calendar-event` - Hearings
- `bi-gavel` - Decisions
- `bi-graph-up` - Reports/statistics

---

## 📌 Quick Copy-Paste

Add this to your main navigation menu in `header.php`:

```php
<!-- DISPUTE SYSTEM MENU - Add this to your navigation -->
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
        <i class="bi bi-clipboard-check"></i> Disputes
    </a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="dispute_submit.php"><i class="bi bi-plus"></i> Submit</a></li>
        <li><a class="dropdown-item" href="citizen_tracking.php"><i class="bi bi-search"></i> Track</a></li>
        <?php if (isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin','editor'])): ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="admin_disputes.php"><i class="bi bi-list"></i> Manage</a></li>
            <li><a class="dropdown-item" href="jirga_panel_manage.php"><i class="bi bi-people"></i> Panel</a></li>
            <li><a class="dropdown-item" href="reports_dashboard.php"><i class="bi bi-graph-up"></i> Reports</a></li>
        <?php endif; ?>
    </ul>
</li>
<!-- END DISPUTE SYSTEM MENU -->
```

That's it! Your Dispute/Jirga Management System is now integrated into your navigation! 🎉

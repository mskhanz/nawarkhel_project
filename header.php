<?php
require_once __DIR__ . '/db.php';

// Start session if not already
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Page title (set per page)
if (!isset($page_title)) {
    $page_title = "Dashboard";
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>NAWARKHEL - <?= htmlspecialchars($page_title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
  <style>
    .hover-shadow {
      transition: all 0.3s ease-in-out;
    }
    .hover-shadow:hover {
      transform: translateY(-3px);
      box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
    }
    .card {
      border-radius: 0.75rem;
      overflow: hidden;
    }
    .card-header {
      border-top-left-radius: 0.75rem !important;
      border-top-right-radius: 0.75rem !important;
      padding: 1rem;
    }
    .list-group-item {
      padding: 0.75rem 1rem;
      border-left: none;
      border-right: none;
    }
    .badge {
      font-size: 0.875rem;
      padding: 0.5rem 0.75rem;
    }
    .bg-gradient {
      background-image: linear-gradient(to right, rgba(255,255,255,0.1), rgba(255,255,255,0));
    }
    .display-6 {
      font-size: 2.5rem;
    }
    .fw-medium {
      font-weight: 500;
    }
    .text-muted {
      color: #6c757d !important;
    }
    .collapse {
      transition: all 0.3s ease-in-out;
    }
    .btn .bi {
      transition: transform 0.3s ease-in-out;
    }
    [aria-expanded="true"] .bi-chevron-down {
      transform: rotate(180deg);
    }
    .card-footer {
      background: transparent;
      border-top: none;
    }
    .btn-outline-danger:hover,
    .btn-outline-success:hover,
    .btn-outline-primary:hover,
    .btn-outline-warning:hover,
    .btn-outline-info:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 8px rgba(0,0,0,.1);
    }
    .btn-sm {
      padding: .5rem 1rem;
      font-size: .875rem;
    }
    /* Category header styles */
    .badge {
      transition: all 0.3s ease;
    }
    .badge.bg-white {
      background: linear-gradient(45deg, #fff, #f8f9fa);
    }
    .badge.bg-white:hover {
      transform: scale(1.1);
      box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
    }
    .border-bottom {
      border-bottom: 2px solid rgba(0,0,0,.1) !important;
      opacity: 0.5;
    }
    h5.text-muted {
      font-weight: 600;
      letter-spacing: 0.5px;
    }

    /* Action Buttons Styles */
    .action-btn {
      padding: 0.8rem 1.5rem;
      border-radius: 12px;
      border: none;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      font-weight: 500;
      font-size: 1rem;
    }

    .action-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: linear-gradient(rgba(255,255,255,0.1), rgba(255,255,255,0));
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .action-btn:hover::before {
      opacity: 1;
    }

    .action-btn .btn-content {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      position: relative;
      z-index: 1;
    }

    .action-btn .icon-wrapper {
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      transition: transform 0.3s ease;
    }

    .action-btn:hover .icon-wrapper {
      transform: scale(1.1);
    }

    .action-btn .btn-text {
      font-weight: 500;
      letter-spacing: 0.5px;
    }

    /* Individual Button Colors */
    .add-person-btn {
      background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
      color: white;
      box-shadow: 0 4px 15px rgba(76, 175, 80, 0.2);
    }
    
    .add-person-btn:hover {
      box-shadow: 0 6px 20px rgba(76, 175, 80, 0.3);
      color: white;
      transform: translateY(-2px);
    }

    .view-reports-btn {
      background: linear-gradient(135deg, #5b73e8 0%, #4458b8 100%);
      color: white;
      box-shadow: 0 4px 15px rgba(91, 115, 232, 0.2);
    }

    .view-reports-btn:hover {
      box-shadow: 0 6px 20px rgba(91, 115, 232, 0.3);
      color: white;
      transform: translateY(-2px);
    }

    .manage-users-btn {
      background: linear-gradient(135deg, #ff6b6b 0%, #ee5253 100%);
      color: white;
      box-shadow: 0 4px 15px rgba(255, 107, 107, 0.2);
    }

    .manage-users-btn:hover {
      box-shadow: 0 6px 20px rgba(255, 107, 107, 0.3);
      color: white;
      transform: translateY(-2px);
    }

    /* Dropdown Menu Styles */
    .dropdown-menu {
      border: none;
      box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
      border-radius: 0.5rem;
      padding: 0.5rem 0;
      min-width: 220px;
    }

    .dropdown-item {
      padding: 0.75rem 1.5rem;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
    }

    .dropdown-item:hover {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      transform: translateX(5px);
    }

    .dropdown-item i {
      width: 20px;
      transition: transform 0.3s ease;
    }

    .dropdown-item:hover i {
      transform: scale(1.2);
    }

    .dropdown-divider {
      margin: 0.5rem 0;
      border-top: 1px solid rgba(0, 0, 0, 0.1);
    }

    .dropdown-toggle::after {
      transition: transform 0.3s ease;
    }

    .nav-item.dropdown:hover .dropdown-toggle::after {
      transform: rotate(180deg);
    }

    /* Show dropdown on hover */
    .nav-item.dropdown:hover .dropdown-menu {
      display: block;
      margin-top: 0;
    }

    .dropdown-menu {
      margin-top: 0.5rem;
    }

    .dropdown-toggle {
      cursor: pointer;
    }

    /* Nested dropdown submenu styles */
    .dropdown-submenu {
      position: relative;
    }

    .dropdown-submenu .dropdown-menu {
      top: 0;
      left: 100%;
      margin-top: -1px;
      margin-left: 0;
    }

    .dropdown-submenu:hover > .dropdown-menu {
      display: block;
    }

    .dropdown-submenu > .dropdown-toggle::after {
      transform: rotate(-90deg);
      float: right;
      margin-top: 8px;
    }
  </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
  <div class="container">
    <!-- <a class="navbar-brand fw-bold" href="dashboard.php">NAWARKHEL</a> -->
	<a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php">
  <img src="img/nk-logo.png" alt="Nawarkhel Logo" width="60" height="60" class="me-2">
  NAWARKHEL
</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto mb-4 mb-lg-0">
        <?php if (!empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="nav-link" href="dashboard.php">🏠 Dashboard</a></li>

          <?php if (can_access_menu(['reports.view'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="reportsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                📊 Reports
              </a>
              <ul class="dropdown-menu" aria-labelledby="reportsDropdown">
                <?php if (has_permission('reports.people')): ?>
                <li><a class="dropdown-item" href="reports.php">
                  <i class="bi bi-people-fill me-2"></i>People Report
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('reports.duplicates')): ?>
                <li><a class="dropdown-item" href="duplicate_records.php">
                  <i class="bi bi-exclamation-triangle-fill me-2"></i>Duplicate Records
                </a></li>
                <?php endif; ?>

                <li><hr class="dropdown-divider"></li>

                <?php if (has_permission('reports.occupations')): ?>
                <li><a class="dropdown-item" href="occupations_list.php">
                  <i class="bi bi-briefcase-fill me-2"></i>Occupations
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('reports.education')): ?>
                <li><a class="dropdown-item" href="education_list.php">
                  <i class="bi bi-mortarboard-fill me-2"></i>Education Levels
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('reports.specializations')): ?>
                <li><a class="dropdown-item" href="specialization_list.php">
                  <i class="bi bi-award-fill me-2"></i>Specializations
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('reports.blood_groups')): ?>
                <li><a class="dropdown-item" href="blood_group_list.php">
                  <i class="bi bi-droplet-fill me-2"></i>Blood Groups
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('users.view')): ?>
                  <li><hr class="dropdown-divider"></li>
                  <li><a class="dropdown-item" href="users_list.php">
                    <i class="bi bi-person-gear me-2"></i>Users List
                  </a></li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <?php if (can_access_menu(['system.activity_logs', 'system.user_sessions', 'users.manage'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="systemDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                ⚙️ System
              </a>
              <ul class="dropdown-menu" aria-labelledby="systemDropdown">
                <?php if (has_permission('system.activity_logs')): ?>
                <li><a class="dropdown-item" href="user_activity_logs.php">
                  <i class="bi bi-clock-history me-2"></i>Activity Logs
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('system.user_sessions')): ?>
                <li><a class="dropdown-item" href="user_sessions.php">
                  <i class="bi bi-person-badge me-2"></i>User Sessions
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('users.manage')): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="users_list.php">
                  <i class="bi bi-people me-2"></i>User Management
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('permissions.manage')): ?>
                <li><a class="dropdown-item" href="permissions.php">
                  <i class="bi bi-shield-lock me-2"></i>Permissions
                </a></li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <?php if (can_access_menu(['warnings.view', 'youth.admin', 'disputes.view', 'admin', 'funding.admin'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="warningsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                ⚠️ Management
              </a>
              <ul class="dropdown-menu" aria-labelledby="warningsDropdown">
                <?php if (has_permission('warnings.issue')): ?>
                <li><a class="dropdown-item" href="warning_letter.php">
                  <i class="bi bi-file-earmark-plus-fill me-2"></i>Issue Warning
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('warnings.view')): ?>
                <li><a class="dropdown-item" href="warnings_list.php">
                  <i class="bi bi-list-check me-2"></i>View All Warnings
                </a></li>
                <li><a class="dropdown-item" href="warnings_report.php">
                  <i class="bi bi-graph-up me-2"></i>Warning Reports
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.view')): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="admin_disputes.php">
                  <i class="bi bi-clipboard-check me-2"></i>Dispute Management
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('youth.admin')): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="youth_convention_admin.php">
                  <i class="bi bi-clipboard-check me-2"></i>Youth Convention Admin
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('admin') || has_permission('funding.admin')): ?>
                <li><hr class="dropdown-divider"></li>
                <li class="dropdown-submenu">
                  <a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-cash-stack me-2"></i>Community Funding Admin
                  </a>
                  <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="funding_admin.php">
                      <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a></li>
                    <li><a class="dropdown-item" href="funding_admin.php?filter=pending">
                      <i class="bi bi-clock-history me-2"></i>Pending Review
                    </a></li>
                    <li><a class="dropdown-item" href="funding_admin.php?filter=approved">
                      <i class="bi bi-check-circle me-2"></i>Approved
                    </a></li>
                    <li><a class="dropdown-item" href="funding_admin.php?filter=rejected">
                      <i class="bi bi-x-circle me-2"></i>Rejected
                    </a></li>
                    <li><a class="dropdown-item" href="funding_admin.php?filter=outside">
                      <i class="bi bi-person-plus me-2"></i>Outside Nawarkhel
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="community_funding.php" target="_blank">
                      <i class="bi bi-box-arrow-up-right me-2"></i>Public Funding Page
                    </a></li>
                  </ul>
                </li>
                <?php endif; ?>

                <?php if (isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin', 'superadmin'])): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="family_tree_admin.php">
                  <i class="bi bi-diagram-3 me-2"></i>Family Tree Viewer
                </a></li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <!-- Dispute/Jirga Management - Admin Section -->
          <?php if (can_access_menu(['disputes.view', 'disputes.approve', 'jirga.manage_panel'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="disputesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                ⚖️ Disputes
              </a>
              <ul class="dropdown-menu" aria-labelledby="disputesDropdown">
                <?php if (has_permission('disputes.view')): ?>
                <li><a class="dropdown-item" href="admin_disputes.php">
                  <i class="bi bi-clipboard-check me-2"></i>Manage Disputes
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('jirga.manage_panel')): ?>
                <li><a class="dropdown-item" href="jirga_panel_manage.php">
                  <i class="bi bi-people me-2"></i>Jirga Panel
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.reports')): ?>
                <li><a class="dropdown-item" href="reports_dashboard.php">
                  <i class="bi bi-graph-up me-2"></i>Statistics & Reports
                </a></li>
                <?php endif; ?>

                <li><hr class="dropdown-divider"></li>
                
                <?php if (has_permission('disputes.submit')): ?>
                <li><a class="dropdown-item" href="dispute_submit.php">
                  <i class="bi bi-file-earmark-plus me-2"></i>Submit New Dispute
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.track')): ?>
                <li><a class="dropdown-item" href="citizen_tracking.php">
                  <i class="bi bi-search me-2"></i>Track Dispute
                </a></li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <!-- Quick Dispute Actions - Highlighted Menu -->
          <?php if (can_access_menu(['disputes.view', 'disputes.submit', 'disputes.reports', 'opd.view', 'opd.register'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle text-warning fw-bold" href="#" id="quickDisputeDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                🎯 Quick Actions
              </a>
              <ul class="dropdown-menu" aria-labelledby="quickDisputeDropdown">
                <?php if (has_permission('opd.register')): ?>
                <li><a class="dropdown-item" href="opd_register.php">
                  <i class="bi bi-hospital me-2 text-danger"></i>OPD Registration
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('opd.view')): ?>
                <li><a class="dropdown-item" href="opd_list.php">
                  <i class="bi bi-card-list me-2 text-info"></i>OPD Patients List
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.submit') || has_permission('opd.view')): ?>
                <li><hr class="dropdown-divider"></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.submit')): ?>
                <li><a class="dropdown-item" href="dispute_submit.php">
                  <i class="bi bi-plus-circle me-2 text-primary"></i>Submit New Dispute
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.view')): ?>
                <li><a class="dropdown-item" href="admin_disputes.php">
                  <i class="bi bi-list-check me-2 text-warning"></i>Manage Disputes
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('disputes.reports')): ?>
                <li><a class="dropdown-item" href="reports_dashboard.php">
                  <i class="bi bi-graph-up me-2 text-success"></i>View Reports
                </a></li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <!-- Public dropdown menu - only for logged-in users -->
          <?php if (can_access_menu(['public.register', 'public.search', 'public.warnings', 'youth.register'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="publicDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                🌐 Public
              </a>
              <ul class="dropdown-menu" aria-labelledby="publicDropdown">
                <?php if (has_permission('public.register')): ?>
                <li><a class="dropdown-item" href="index.php">
                  <i class="bi bi-person-plus-fill me-2"></i>New Registration
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('public.search')): ?>
                <li><a class="dropdown-item" href="search.php">
                  <i class="bi bi-search me-2"></i>Search Person
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('public.warnings')): ?>
                <li><a class="dropdown-item" href="public_warnings.php">
                  <i class="bi bi-megaphone-fill me-2"></i>Warning Response
                </a></li>
                <?php endif; ?>

                <?php if (has_permission('youth.register')): ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="youth_convention_register.php">
                   <i class="bi bi-person-plus-fill me-2"></i>Youth Convention Registration
                </a></li>
                <?php endif; ?>

                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="community_funding.php">
                   <i class="bi bi-cash-coin me-2"></i>Community Funding
                </a></li>
              </ul>
            </li>
          <?php endif; ?>
        <?php endif; ?>

        <!-- Public menu items - visible to everyone when not logged in -->
        <?php if (empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="nav-link" href="index.php">➕ New Registration</a></li>
          <li class="nav-item"><a class="nav-link" href="search.php">🔍 Search Person</a></li>
          <li class="nav-item"><a class="nav-link" href="public_warnings.php">📢 Warning Response</a></li>
          <li class="nav-item"><a class="nav-link" href="youth_convention_register.php">➕ Youth Convention Registration</a></li>
          <li class="nav-item"><a class="nav-link" href="community_funding.php">💰 Community Funding</a></li>
          
          <!-- Dispute/Jirga - Public Access -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="publicDisputesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              ⚖️ Disputes
            </a>
            <ul class="dropdown-menu" aria-labelledby="publicDisputesDropdown">
              <li><a class="dropdown-item" href="dispute_submit.php">
                <i class="bi bi-file-earmark-plus me-2"></i>Submit Dispute
              </a></li>
              <li><a class="dropdown-item" href="citizen_tracking.php">
                <i class="bi bi-search me-2"></i>Track Dispute Status
              </a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="nav-link" href="login.php">🔑 Login</a></li>
        <?php else: ?>
          <li class="nav-item"><span class="nav-link text-muted">Hello, <?= htmlspecialchars($_SESSION['user']['full_name'] ?? $_SESSION['user']['username']) ?></span></li>
          <li class="nav-item"><a class="nav-link" href="logout.php">🚪 Logout</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-4">

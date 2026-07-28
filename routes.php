<?php
// routes.php - Nawarkhel Project Routing System
// All aliases start with 'nk_' prefix

// Get the 'page' parameter from URL
$page = isset($_GET['page']) ? $_GET['page'] : 'nk_dashboard';

// Define all allowed routes with nk_ prefix
$routes = [
    // Main Pages
    'nk_dashboard' => 'dashboard.php',
    'nk_login' => 'login.php',
    'nk_logout' => 'logout.php',
    
    // Person Management
    'nk_add_person' => 'index.php',
    'nk_view_person' => 'view.php',
    'nk_view_pdf' => 'view_pdf.php',
    'nk_update_person' => 'index_update.php',
    'nk_delete_person' => 'delete.php',
    'nk_confirm' => 'confirm.php',
    'nk_submit' => 'submit.php',
    'nk_update_submit' => 'update_submit.php',
    'nk_search' => 'search.php',
    'nk_search_process' => 'search_process.php',
    'nk_check_cnic' => 'check_cnic.php',
    'nk_duplicate_records' => 'duplicate_records.php',
    
    // Child and Relative Updates
    'nk_update_child' => 'update_child.php',
    'nk_update_child_ajax' => 'update_child_ajax.php',
    'nk_update_relative_ajax' => 'update_relative_ajax.php',
    
    // Reports
    'nk_reports' => 'reports.php',
    'nk_generate_pdf' => 'generate_pdf.php',
    'nk_villages_report_pdf' => 'villages_report_pdf.php',
    'nk_marital_status_report' => 'marital_status_report.php',
    'nk_marital_status_report_pdf' => 'marital_status_report_pdf.php',
    'nk_final_performance_report' => 'final_performance_report.php',
    
    // Lists and Categories
    'nk_age_groups' => 'age_groups.php',
    'nk_blood_groups' => 'blood_group_list.php',
    'nk_education_list' => 'education_list.php',
    'nk_specialization_list' => 'specialization_list.php',
    'nk_occupations_list' => 'occupations_list.php',
    
    // User Management
    'nk_users_list' => 'users_list.php',
    'nk_user_form' => 'user_form.php',
    'nk_user_view' => 'user_view.php',
    'nk_user_update_form' => 'user_update_form.php',
    'nk_user_delete' => 'user_delete.php',
    'nk_user_sessions' => 'user_sessions.php',
    'nk_user_activity_logs' => 'user_activity_logs.php',
    
    // Permissions
    'nk_permissions' => 'permissions.php',
    
    // Warnings
    'nk_public_warnings' => 'public_warnings.php',
    'nk_warnings_list' => 'warnings_list.php',
    'nk_warnings_report' => 'warnings_report.php',
    'nk_warning_letter' => 'warning_letter.php',
    'nk_warning_letter_pdf' => 'warning_letter_pdf.php',
    'nk_warning_letter_pdf_new' => 'warning_letter_pdf_new.php',
    'nk_warning_edit' => 'warning_edit.php',
    'nk_warning_action' => 'warning_action.php',
    'nk_warning_export' => 'warning_export.php',
    
    // Youth Convention
    'nk_youth_convention_register' => 'youth_convention_register.php',
    'nk_youth_convention_admin' => 'youth_convention_admin.php',
    'nk_youth_convention_invitation' => 'youth_convention_invitation.php',
    'nk_youth_convention_payment' => 'youth_convention_payment.php',
    
    // Testing and Activity
    'nk_test_activity_logs' => 'test_activity_logs.php',
    'nk_performance_test' => 'performance_test.php',
    'nk_ui_response_test' => 'ui_response_test.php',
];

// Function to get URL for a route
function route($alias, $params = []) {
    $url = 'routes.php?page=' . $alias;
    if (!empty($params)) {
        foreach ($params as $key => $value) {
            $url .= '&' . urlencode($key) . '=' . urlencode($value);
        }
    }
    return $url;
}

// Check if requested page exists in routes
if (array_key_exists($page, $routes)) {
    $file_to_include = $routes[$page];
    
    // Check if file exists
    if (file_exists($file_to_include)) {
        include $file_to_include;
    } else {
        http_response_code(404);
        echo "<!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>404 - Page Not Found</title>
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
        </head>
        <body>
            <div class='container mt-5'>
                <div class='alert alert-danger'>
                    <h1>404 - File Not Found</h1>
                    <p>The requested file does not exist.</p>
                    <a href='routes.php?page=nk_dashboard' class='btn btn-primary'>Go to Dashboard</a>
                </div>
            </div>
        </body>
        </html>";
    }
} else {
    // Route not found, show 404
    http_response_code(404);
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>404 - Page Not Found</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    </head>
    <body>
        <div class='container mt-5'>
            <div class='alert alert-danger'>
                <h1>404 - Page Not Found</h1>
                <p>The requested page does not exist in the routing system.</p>
                <p>Invalid route: <strong>" . htmlspecialchars($page) . "</strong></p>
                <a href='routes.php?page=nk_dashboard' class='btn btn-primary'>Go to Dashboard</a>
            </div>
        </div>
    </body>
    </html>";
}

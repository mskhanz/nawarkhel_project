<?php
// Set timezone
date_default_timezone_set('Asia/Karachi');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'apps_nawarkhel');
define('DB_USER', 'root');
define('DB_PASS', '');

// File upload directory
define('UPLOAD_DIR', __DIR__ . '/uploads');

if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}
?>
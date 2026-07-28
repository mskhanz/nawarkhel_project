<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ActivityLogger.php';

// Log logout before destroying session
$logger = getActivityLogger();
$logger->logLogout($_SESSION['username'] ?? 'unknown');

session_destroy();
header('Location: login.php');
exit;
?>
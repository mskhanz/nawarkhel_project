<?php
// Simple test to check if ActivityLogger is working
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ActivityLogger.php';

echo "<h2>Testing Activity Logger</h2>";

$logger = getActivityLogger();

// Test 1: Get all logs
echo "<h3>Test 1: Get all logs</h3>";
$logs = $logger->getActivityLogs([], 100);
echo "Found " . count($logs) . " logs<br>";

if (!empty($logs)) {
    echo "<pre>";
    print_r($logs);
    echo "</pre>";
} else {
    echo "No logs found!<br>";
    echo "PDO Error Info: ";
    print_r($pdo->errorInfo());
}

// Test 2: Direct query
echo "<hr><h3>Test 2: Direct database query</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM user_logs ORDER BY created_at DESC LIMIT 5");
    $direct_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Direct query found " . count($direct_logs) . " logs<br>";
    echo "<pre>";
    print_r($direct_logs);
    echo "</pre>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Test 3: Get stats
echo "<hr><h3>Test 3: Get activity stats</h3>";
$stats = $logger->getActivityStats();
echo "<pre>";
print_r($stats);
echo "</pre>";
?>

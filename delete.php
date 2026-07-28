<?php
require_once __DIR__ . '/db.php';

// Check if user is admin - delete only allowed for admin role
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo "<h2>Access denied</h2><p>You don't have permission to delete records.</p>";
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("Invalid ID");
}

try {
    // Delete person and related records
    $pdo->beginTransaction();

    $tables = [
        "person_education", "person_occupations", "person_specialization",
        "properties", "spouses", "children", "relatives",
        "family_background", "health_records", "community_contrib", "verifications"
    ];

    foreach ($tables as $t) {
        $stmt = $pdo->prepare("DELETE FROM $t WHERE person_id = ?");
        $stmt->execute([$id]);
    }

    $pdo->prepare("DELETE FROM persons WHERE id = ?")->execute([$id]);

    $pdo->commit();
    header("Location: reports.php?msg=deleted");
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error deleting: " . htmlspecialchars($e->getMessage());
}

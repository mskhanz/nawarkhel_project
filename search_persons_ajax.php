<?php
/**
 * AJAX Person Search for Jirga Panel
 * Returns JSON array of persons matching search query
 */

require __DIR__ . '/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

$query = trim($_POST['query'] ?? '');

if (strlen($query) < 3) {
    echo json_encode([]);
    exit;
}

try {
    // Search by name, CNIC, or contact number
    $searchTerm = "%{$query}%";
    
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.full_name,
            p.father_name,
            p.cnic,
            p.current_address,
            v.name as village,
            p.contact_no,
            p.photo_path
        FROM persons p
        LEFT JOIN villages v ON p.village_id = v.id
        WHERE 
            p.full_name LIKE ? OR
            p.father_name LIKE ? OR
            p.cnic LIKE ? OR
            p.contact_no LIKE ?
        ORDER BY p.full_name ASC
        LIMIT 20
    ");
    
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Add base URL to photo paths
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/';
    
    foreach ($results as &$person) {
        if (!empty($person['photo_path'])) {
            $person['photo_url'] = $baseUrl . $person['photo_path'];
        } else {
            $person['photo_url'] = $baseUrl . 'assets/img/default-avatar.png';
        }
    }
    
    echo json_encode($results);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

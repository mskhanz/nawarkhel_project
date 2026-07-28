<?php
/**
 * Get person details by CNIC (AJAX endpoint)
 */

header('Content-Type: application/json');

try {
    require __DIR__ . '/db.php';

    if (!isset($_GET['cnic'])) {
        throw new Exception('CNIC not provided');
    }

    $cnic = trim($_GET['cnic']);
    if (empty($cnic)) {
        throw new Exception('CNIC cannot be empty');
    }

    $stmt = $pdo->prepare("
        SELECT id, full_name, father_name, grandfather_name, cnic, contact_no, email, current_address
        FROM persons 
        WHERE cnic = ?
    ");
    $stmt->execute([$cnic]);
    $person = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$person) {
        echo json_encode([
            'success' => false,
            'message' => 'Person not found'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data' => $person
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

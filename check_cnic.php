<?php
header('Content-Type: application/json');

try {
    require __DIR__ . '/db.php';

    if (!isset($_POST['cnic'])) {
        throw new Exception('CNIC not provided');
    }

    $cnic = trim($_POST['cnic']);
    if (empty($cnic)) {
        throw new Exception('CNIC cannot be empty');
    }

    $stmt = $pdo->prepare("SELECT id FROM persons WHERE cnic = ?");
    if (!$stmt->execute([$cnic])) {
        throw new Exception('Database query failed');
    }

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'exists' => $result ? true : false,
        'id' => $result ? $result['id'] : null
    ]);

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
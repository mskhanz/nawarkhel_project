<?php
require __DIR__ . '/db.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

try {
    $pdo->beginTransaction();

    switch ($input['action']) {
        case 'create':
            $stmt = $pdo->prepare("INSERT INTO children (
                person_id, name, gender, dob, age_group, education, occupation, marital_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $input['personId'],
                $input['name'],
                $input['gender'],
                $input['dob'],
                $input['ageGroup'],
                $input['education'],
                $input['occupation'],
                $input['maritalStatus']
            ]);

            $childId = $pdo->lastInsertId();
            echo json_encode(['success' => true, 'childId' => $childId]);
            break;

        case 'update':
            $stmt = $pdo->prepare("UPDATE children SET 
                name = ?,
                gender = ?,
                dob = ?,
                age_group = ?,
                education = ?,
                occupation = ?,
                marital_status = ?
                WHERE id = ? AND person_id = ?");
            
            $stmt->execute([
                $input['name'],
                $input['gender'],
                $input['dob'],
                $input['ageGroup'],
                $input['education'],
                $input['occupation'],
                $input['maritalStatus'],
                $input['childId'],
                $input['personId']
            ]);

            echo json_encode(['success' => true]);
            break;

        case 'delete':
            $stmt = $pdo->prepare("DELETE FROM children WHERE id = ? AND person_id = ?");
            $stmt->execute([$input['childId'], $input['personId']]);
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Invalid action');
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
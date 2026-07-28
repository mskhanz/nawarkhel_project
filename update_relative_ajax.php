<?php

require __DIR__ . '/db.php';
// Removed permission check - person editing now open to all authenticated users



// Get JSON data from request

$jsonData = file_get_contents('php://input');

$data = json_decode($jsonData, true);



if (!$data) {

    echo json_encode(['success' => false, 'message' => 'Invalid data received']);

    exit;

}



$action = $data['action'] ?? '';

$personId = $data['personId'] ?? 0;



switch ($action) {

    case 'get':

        $relativeId = $data['relativeId'] ?? 0;

        $stmt = $pdo->prepare("SELECT * FROM relatives WHERE id = ? AND person_id = ?");

        $stmt->execute([$relativeId, $personId]);

        $relative = $stmt->fetch();

        

        if ($relative) {

            echo json_encode(['success' => true, 'relative' => $relative]);

        } else {

            echo json_encode(['success' => false, 'message' => 'Relative not found']);

        }

        break;



    case 'create':

        try {

            $stmt = $pdo->prepare("INSERT INTO relatives (person_id, name, relation) VALUES (?, ?, ?)");

            $stmt->execute([

                $personId,

                $data['name'],

                $data['relation']

            ]);

            

            $newId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("SELECT * FROM relatives WHERE id = ?");

            $stmt->execute([$newId]);

            $relative = $stmt->fetch();

            

            echo json_encode(['success' => true, 'relative' => $relative]);

        } catch (Exception $e) {

            echo json_encode(['success' => false, 'message' => 'Error creating relative: ' . $e->getMessage()]);

        }

        break;



    case 'update':

        try {

            $stmt = $pdo->prepare("UPDATE relatives SET name = ?, relation = ? WHERE id = ? AND person_id = ?");

            $stmt->execute([

                $data['name'],

                $data['relation'],

                $data['relativeId'],

                $personId

            ]);

            

            if ($stmt->rowCount() > 0) {

                echo json_encode(['success' => true]);

            } else {

                echo json_encode(['success' => false, 'message' => 'No changes made or record not found']);

            }

        } catch (Exception $e) {

            echo json_encode(['success' => false, 'message' => 'Error updating relative: ' . $e->getMessage()]);

        }

        break;



    case 'delete':

        try {

            $stmt = $pdo->prepare("DELETE FROM relatives WHERE id = ? AND person_id = ?");

            $stmt->execute([$data['relativeId'], $personId]);

            

            if ($stmt->rowCount() > 0) {

                echo json_encode(['success' => true]);

            } else {

                echo json_encode(['success' => false, 'message' => 'Record not found']);

            }

        } catch (Exception $e) {

            echo json_encode(['success' => false, 'message' => 'Error deleting relative: ' . $e->getMessage()]);

        }

        break;



    default:

        echo json_encode(['success' => false, 'message' => 'Invalid action']);

}
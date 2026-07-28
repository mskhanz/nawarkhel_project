<?php
require_once __DIR__ . '/db.php';
require_permission('users.delete');
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM users WHERE id=:id');
    $stmt->execute([':id'=>$id]);
}
header('Location: users_list.php');
exit;
?>
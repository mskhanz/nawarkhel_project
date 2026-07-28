<?php
require_once __DIR__ . '/db.php';

// Check granular permissions based on operation
$id = $_GET['id'] ?? null;
if ($id) {
    require_permission('users.edit');
} else {
    require_permission('users.create');
}

$page_title = 'User Form';
$errors = [];
$data = [];
$success = []; // Add success messages array

// error logging function
function log_error($message) {
    $file = __DIR__ . '/error_log.txt';  // store in same folder
    $date = date('Y-m-d H:i:s');
    file_put_contents($file, "[$date] $message\n", FILE_APPEND);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $full = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'] ?? 'viewer';
    $password = $_POST['password'] ?? '';

    if ($username === '') $errors[] = 'Username required';

    try {
        if ($id) {
            // Update case
            $sql = 'UPDATE users SET username=:username, full_name=:full_name, email=:email, role=:role' 
                 . ($password ? ', password=:password' : '') 
                 . ' WHERE id=:id';
            $stmt = $pdo->prepare($sql);

            $params = [
                ':username'   => $username,
                ':full_name'  => $full,
                ':email'      => $email,
                ':role'       => $role,
                ':id'         => $id
            ];
            if ($password) {
                $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
            }

            $stmt->execute($params);
            if ($password) {
                $success[] = 'Password has been changed successfully.';
            } else {
                $success[] = 'User information has been updated successfully.';
            }
            // Don't redirect, show success message instead
            // header('Location: users_list.php');
            // exit;

        } else {
            // Insert case
            if ($password === '') $errors[] = 'Password required';
            if (empty($errors)) {
                $stmt = $pdo->prepare('INSERT INTO users (username,password,full_name,email,role) 
                                       VALUES (:u,:p,:fn,:e,:r)');
                $stmt->execute([
                    ':u'  => $username,
                    ':p'  => password_hash($password, PASSWORD_DEFAULT),
                    ':fn' => $full,
                    ':e'  => $email,
                    ':r'  => $role
                ]);
                $success[] = 'User has been created successfully.';
                // Don't redirect, show success message instead
                // header('Location: users_list.php');
                // exit;
            }
        }
    } catch (PDOException $ex) {
        // Log detailed error
        log_error("DB Error: " . $ex->getMessage() . " | Query: " . ($sql ?? 'N/A'));
        // Show safe error to user
        $errors[] = "Something went wrong while saving the user. Please try again.";
    }
}

// Load data for editing
if ($id && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $stmt = $pdo->prepare('SELECT id,username,full_name,email,role FROM users WHERE id=:id');
        $stmt->execute([':id' => $id]);
        $data = $stmt->fetch();
        if (!$data) {
            $errors[] = "User not found.";
        }
    } catch (PDOException $ex) {
        log_error("DB Error: " . $ex->getMessage());
        $errors[] = "Unable to load user data. Please contact support.";
    }
}
?>
<?php include 'header.php'; ?>
<div class="card p-3">
  <h4><?= $id ? 'Edit' : 'Create' ?> User</h4>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $e): ?>
        <div><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success">
      <?php foreach ($success as $s): ?>
        <div><?= htmlspecialchars($s) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="post">
    <div class="mb-2">
      <label>Username</label>
      <input name="username" class="form-control" 
             value="<?= htmlspecialchars($data['username'] ?? '') ?>">
    </div>

    <div class="mb-2">
      <label>Password <?= $id ? '(leave blank to keep current)' : '' ?></label>
      <input type="password" name="password" class="form-control">
    </div>

    <div class="mb-2">
      <label>Full name</label>
      <input name="full_name" class="form-control" 
             value="<?= htmlspecialchars($data['full_name'] ?? '') ?>">
    </div>

    <div class="mb-2">
      <label>Email</label>
      <input name="email" class="form-control" 
             value="<?= htmlspecialchars($data['email'] ?? '') ?>">
    </div>

    <div class="mb-2">
      <label>Role</label>
      <select name="role" class="form-select">
        <option value="viewer" <?= (($data['role'] ?? 'viewer') == 'viewer') ? 'selected' : '' ?>>Viewer</option>
        <option value="editor" <?= (($data['role'] ?? 'viewer') == 'editor') ? 'selected' : '' ?>>Editor</option>
        <option value="admin"  <?= (($data['role'] ?? 'viewer') == 'admin') ? 'selected' : '' ?>>Admin</option>
      </select>
    </div>

    <div>
      <button class="btn btn-primary">Save</button>
    </div>
  </form>
</div>
<?php include 'footer.php'; ?>

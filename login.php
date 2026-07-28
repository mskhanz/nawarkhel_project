<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ActivityLogger.php';

if (isset($_SESSION['user'])) header('Location: dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u'=>$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        unset($user['password']);
        $_SESSION['user'] = $user;
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_id'] = $user['id'] ?? null;
        
        // Log successful login
        $logger = getActivityLogger();
        $logger->logLogin($user['username'], $user['id'] ?? null);
        
        header('Location: dashboard.php');
        exit;
    } else {
        // Log failed login attempt
        $logger = getActivityLogger();
        $logger->logActivity('login', "Failed login attempt for username: $username", '/login.php');
        
        $error = 'Invalid credentials';
    }
}
$page_title = 'Login';
include 'header.php';
?><br><br><br><br><br>
<div class="card p-4 mx-auto" style="max-width:480px">
  <h3>Login to Nawarkhel Portal</h3>
  <?php if($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3"><label>Username</label><input name="username" class="form-control" required></div>
    <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
    <div><button class="btn btn-primary">Login</button></div>
  </form>

</div>

<div>
<br>
<br>
<br>
<br>
<br><br>
</div>
<?php include 'footer.php'; ?>
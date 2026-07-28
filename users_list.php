<?php
require_once __DIR__ . '/db.php';
require_permission('users.view');
$page_title = 'Users';
include 'header.php';

// Check granular permissions
$can_create_users = has_permission('users.create');
$can_edit_users = has_permission('users.edit');
$can_delete_users = has_permission('users.delete');

$search = $_GET['q'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$per_page = 20;
$offset = ($page - 1) * $per_page;

$params = [];
$sql = 'SELECT id, username, full_name, email, role, created_at FROM users';

// Add search conditions
if ($search !== '') {
    $sql .= ' WHERE username LIKE :q OR full_name LIKE :q OR email LIKE :q';
    $params[':q'] = "%$search%";
}

// Get total count for pagination
$count_sql = str_replace('SELECT id, username, full_name, email, role, created_at', 'SELECT COUNT(*)', $sql);
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$pages = max(1, ceil($total / $per_page));

// Ensure page is within bounds
$page = max(1, min($page, $pages));

// Add ordering and pagination
$sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);

// Bind search parameter if it exists
if (isset($params[':q'])) {
    $stmt->bindValue(':q', $params[':q'], PDO::PARAM_STR);
}

// Bind pagination parameters
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$users = $stmt->fetchAll();

// Smart pagination - show limited page numbers
function generate_pagination($current_page, $total_pages, $search = '') {
    $output = '<nav><ul class="pagination pagination-sm justify-content-center">';

    // Previous button
    if ($current_page > 1) {
        $output .= '<li class="page-item"><a class="page-link" href="?page=' . ($current_page - 1) . '&q=' . urlencode($search) . '">&laquo;</a></li>';
    }

    // Page numbers
    $start_page = max(1, $current_page - 2);
    $end_page = min($total_pages, $current_page + 2);

    // Show first page if not in range
    if ($start_page > 1) {
        $output .= '<li class="page-item"><a class="page-link" href="?page=1&q=' . urlencode($search) . '">1</a></li>';
        if ($start_page > 2) {
            $output .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    // Show page numbers
    for ($i = $start_page; $i <= $end_page; $i++) {
        $active = ($i == $current_page) ? ' active' : '';
        $output .= '<li class="page-item' . $active . '"><a class="page-link" href="?page=' . $i . '&q=' . urlencode($search) . '">' . $i . '</a></li>';
    }

    // Show last page if not in range
    if ($end_page < $total_pages) {
        if ($end_page < $total_pages - 1) {
            $output .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $output .= '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&q=' . urlencode($search) . '">' . $total_pages . '</a></li>';
    }

    // Next button
    if ($current_page < $total_pages) {
        $output .= '<li class="page-item"><a class="page-link" href="?page=' . ($current_page + 1) . '&q=' . urlencode($search) . '">&raquo;</a></li>';
    }

    $output .= '</ul></nav>';
    return $output;
}
?>
<div class="card p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Users</h4>
    <?php if ($can_create_users): ?>
      <a class="btn btn-sm btn-success" href="user_form.php">New User</a>
    <?php endif; ?>
  </div>

  <!-- Search Form -->
  <form method="GET" class="mb-3">
    <div class="row g-2">
      <div class="col-md-8">
        <input type="text" name="q" class="form-control" placeholder="Search by username, name, or email..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn btn-primary me-2">Search</button>
        <?php if ($search): ?>
          <a href="users_list.php" class="btn btn-outline-secondary">Clear</a>
        <?php endif; ?>
      </div>
    </div>
  </form>

  <div class="mb-2 text-muted">
    Showing <?= count($users) ?> of <?= $total ?> users
    <?php if ($search): ?>
      (filtered by "<?= htmlspecialchars($search) ?>")
    <?php endif; ?>
  </div>

  <table class="table table-sm">
    <thead><tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th></th></tr></thead>
    <tbody>
      <?php foreach($users as $u): ?>
        <tr>
          <td><?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['username']) ?></td>
          <td><?= htmlspecialchars($u['full_name']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= $u['role'] ?></td>
          <td><?= $u['created_at'] ?></td>
          <td>
            <?php if ($can_edit_users): ?>
              <a class="btn btn-sm btn-outline-primary" href="user_form.php?id=<?= $u['id'] ?>">Edit</a>
            <?php endif; ?>
            <?php if ($can_delete_users): ?>
              <a class="btn btn-sm btn-outline-danger" href="user_delete.php?id=<?= $u['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($pages > 1): ?>
    <?= generate_pagination($page, $pages, $search) ?>
  <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
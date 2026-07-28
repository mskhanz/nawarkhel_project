<?php
require_once __DIR__ . '/db.php';
require_permission('permissions.manage');
$page_title = 'Permissions Management';

$errors = [];
$success = [];

// Check for session messages
if (isset($_SESSION['permission_success'])) {
    $success[] = $_SESSION['permission_success'];
    unset($_SESSION['permission_success']);
}
if (isset($_SESSION['permission_error'])) {
    $errors[] = $_SESSION['permission_error'];
    unset($_SESSION['permission_error']);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_role'])) {
        // Create new role
        $role_name = trim($_POST['role_name']);
        $display_name = trim($_POST['display_name']);
        $description = trim($_POST['description']);

        if (empty($role_name) || empty($display_name)) {
            $errors[] = 'Role name and display name are required.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO roles (name, display_name, description) VALUES (?, ?, ?)');
                $stmt->execute([$role_name, $display_name, $description]);
                
                $_SESSION['permission_success'] = "Role '$display_name' created successfully.";
                header('Location: permissions.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'Error creating role: ' . $e->getMessage();
                error_log('Role creation error: ' . $e->getMessage());
            }
        }
    } elseif (isset($_POST['assign_permissions'])) {
        // Assign permissions to role
        $role_id = (int)$_POST['role_id'];
        $permissions = $_POST['permissions'] ?? [];

        try {
            $pdo->beginTransaction();
            
            // Remove existing permissions
            $stmt = $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?');
            $stmt->execute([$role_id]);

            // Add new permissions
            if (!empty($permissions)) {
                $stmt = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
                foreach ($permissions as $perm_id) {
                    $stmt->execute([$role_id, (int)$perm_id]);
                }
            }
            
            $pdo->commit();
            
            // Get role name for success message
            $roleStmt = $pdo->prepare('SELECT display_name FROM roles WHERE id = ?');
            $roleStmt->execute([$role_id]);
            $roleName = $roleStmt->fetchColumn();
            
            $_SESSION['permission_success'] = "Permissions updated successfully for role: " . $roleName;
            
            // Redirect to prevent form resubmission
            header('Location: permissions.php');
            exit;
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Error updating permissions: ' . $e->getMessage();
            error_log('Permission update error: ' . $e->getMessage());
        }
    } elseif (isset($_POST['assign_user_role'])) {
        // Assign role to user
        $user_id = (int)$_POST['user_id'];
        $role_id = (int)$_POST['role_id'];

        try {
            // Remove existing role assignment
            $stmt = $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?');
            $stmt->execute([$user_id]);

            // Add new role assignment
            $stmt = $pdo->prepare('INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES (?, ?, ?)');
            $stmt->execute([$user_id, $role_id, $_SESSION['user']['id']]);
            
            // Get user and role names
            $userStmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
            $userStmt->execute([$user_id]);
            $username = $userStmt->fetchColumn();
            
            $roleStmt = $pdo->prepare('SELECT display_name FROM roles WHERE id = ?');
            $roleStmt->execute([$role_id]);
            $roleName = $roleStmt->fetchColumn();

            $_SESSION['permission_success'] = "Role '$roleName' assigned to user '$username' successfully.";
            header('Location: permissions.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Error assigning role: ' . $e->getMessage();
            error_log('Role assignment error: ' . $e->getMessage());
        }
    }
}

// Get all roles
$roles = $pdo->query('SELECT * FROM roles ORDER BY name')->fetchAll();

// Get all permissions grouped by module
$permissions_stmt = $pdo->query('SELECT * FROM permissions ORDER BY module, name');
$permissions = [];
while ($perm = $permissions_stmt->fetch()) {
    $permissions[$perm['module']][] = $perm;
}

// Get all users
$users = $pdo->query('SELECT id, username, full_name FROM users ORDER BY username')->fetchAll();

// Get role permissions for each role - optimized single query
$role_permissions = [];
$role_perms_stmt = $pdo->query('
    SELECT rp.role_id, p.id as permission_id
    FROM role_permissions rp
    JOIN permissions p ON rp.permission_id = p.id
    ORDER BY rp.role_id, p.id
');
while ($row = $role_perms_stmt->fetch()) {
    $role_permissions[$row['role_id']][] = $row['permission_id'];
}

// Get user roles - optimized single query
$user_roles = [];
$user_roles_stmt = $pdo->query('
    SELECT ur.user_id, r.name, r.display_name
    FROM user_roles ur
    JOIN roles r ON ur.role_id = r.id
');
while ($row = $user_roles_stmt->fetch()) {
    $user_roles[$row['user_id']] = ['name' => $row['name'], 'display_name' => $row['display_name']];
}

// Set default for users without roles
foreach ($users as $user) {
    if (!isset($user_roles[$user['id']])) {
        $user_roles[$user['id']] = ['name' => 'No role', 'display_name' => 'No role assigned'];
    }
}

// Include header after all redirects are done
include 'header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-shield-lock me-2"></i>Permissions Management</h2>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php foreach ($success as $msg): ?>
                        <div><?= htmlspecialchars($msg) ?></div>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Create New Role -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Create New Role</h5>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Role Name</label>
                            <input type="text" name="role_name" class="form-control" required>
                            <div class="form-text">Unique identifier (e.g., 'manager', 'supervisor')</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Display Name</label>
                            <input type="text" name="display_name" class="form-control" required>
                            <div class="form-text">Human-readable name (e.g., 'Manager', 'Supervisor')</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Description</label>
                            <input type="text" name="description" class="form-control">
                            <div class="form-text">Optional description of the role</div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" name="create_role" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>Create Role
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Roles and Permissions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-key me-2"></i>Roles and Permissions</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($roles as $role): ?>
                        <div class="mb-4 p-3 border rounded">
                            <h6 class="mb-3">
                                <i class="bi bi-person-badge me-2"></i>
                                <?= htmlspecialchars($role['display_name']) ?>
                                <small class="text-muted">(<?= htmlspecialchars($role['name']) ?>)</small>
                                <?php if ($role['description']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($role['description']) ?></small>
                                <?php endif; ?>
                            </h6>

                            <form method="post">
                                <input type="hidden" name="role_id" value="<?= $role['id'] ?>">
                                <div class="row">
                                    <?php foreach ($permissions as $module => $module_perms): ?>
                                        <div class="col-md-3 mb-3">
                                            <h6 class="text-capitalize border-bottom pb-1">
                                                <i class="bi bi-folder me-1"></i><?= htmlspecialchars($module) ?>
                                            </h6>
                                            <?php foreach ($module_perms as $perm): ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox"
                                                           name="permissions[]" value="<?= $perm['id'] ?>"
                                                           id="perm_<?= $role['id'] ?>_<?= $perm['id'] ?>"
                                                           <?= in_array($perm['id'], $role_permissions[$role['id']] ?? []) ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="perm_<?= $role['id'] ?>_<?= $perm['id'] ?>">
                                                        <?= htmlspecialchars($perm['display_name']) ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" name="assign_permissions" class="btn btn-success mt-3">
                                    <i class="bi bi-save me-1"></i>Update Permissions for <?= htmlspecialchars($role['display_name']) ?>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- User Role Assignments -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-people me-2"></i>User Role Assignments</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Current Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                        <td><?= htmlspecialchars($user['full_name'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?= htmlspecialchars($user_roles[$user['id']]['display_name']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <select name="role_id" class="form-select form-select-sm d-inline-block w-auto me-2">
                                                    <?php foreach ($roles as $role): ?>
                                                        <option value="<?= $role['id'] ?>"
                                                                <?= ($user_roles[$user['id']]['name'] === $role['name']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($role['display_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="assign_user_role" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-check-circle me-1"></i>Assign
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
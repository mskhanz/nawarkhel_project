<?php
require_once __DIR__ . '/config.php';

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// RBAC helper
if (!function_exists('require_role')) {
    function require_role($roles = []) {
        if (!isset($_SESSION['user'])) {
            header('Location: login.php');
            exit;
        }
        if (!in_array($_SESSION['user']['role'], (array)$roles)) {
            http_response_code(403);
            echo "<h2>Access denied</h2>";
            exit;
        }
    }
}

// Permission-based access control functions
if (!function_exists('load_user_permissions')) {
    function load_user_permissions() {
        global $pdo;

        if (!isset($_SESSION['user'])) {
            return [];
        }

        $user_id = $_SESSION['user']['id'];

        // Check if permissions are already cached in session
        if (isset($_SESSION['user_permissions']) && isset($_SESSION['user_permissions_loaded'])) {
            // Cache for 5 minutes
            if (time() - $_SESSION['user_permissions_loaded'] < 300) {
                return $_SESSION['user_permissions'];
            }
        }

        start_performance_timer('load_user_permissions');

        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT p.name
                FROM user_roles ur
                JOIN role_permissions rp ON ur.role_id = rp.role_id
                JOIN permissions p ON rp.permission_id = p.id
                WHERE ur.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $permissions = array_column($stmt->fetchAll(), 'name');

            // Cache permissions in session
            $_SESSION['user_permissions'] = $permissions;
            $_SESSION['user_permissions_loaded'] = time();

            end_performance_timer('load_user_permissions');
            return $permissions;
        } catch (Exception $e) {
            error_log("Load user permissions error: " . $e->getMessage());
            end_performance_timer('load_user_permissions');
            return [];
        }
    }
}

if (!function_exists('has_permission')) {
    function has_permission($permission_name) {
        static $user_permissions = null;

        if (!isset($_SESSION['user'])) {
            return false;
        }

        // Load permissions if not already loaded
        if ($user_permissions === null) {
            $user_permissions = load_user_permissions();
        }

        return in_array($permission_name, $user_permissions);
    }
}

if (!function_exists('require_permission')) {
    function require_permission($permission_name) {
        if (!isset($_SESSION['user'])) {
            header('Location: login.php');
            exit;
        }

        if (!has_permission($permission_name)) {
            http_response_code(403);
            echo "<h2>Access denied</h2><p>You don't have permission to access this resource.</p>";
            exit;
        }
    }
}

if (!function_exists('get_user_permissions')) {
    function get_user_permissions($user_id = null) {
        global $pdo;

        $user_id = $user_id ?? ($_SESSION['user']['id'] ?? null);
        if (!$user_id) {
            return [];
        }

        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT p.name, p.display_name, p.module, p.action
                FROM user_roles ur
                JOIN role_permissions rp ON ur.role_id = rp.role_id
                JOIN permissions p ON rp.permission_id = p.id
                WHERE ur.user_id = ?
                ORDER BY p.module, p.name
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get user permissions error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('get_user_roles')) {
    function get_user_roles($user_id = null) {
        global $pdo;

        $user_id = $user_id ?? ($_SESSION['user']['id'] ?? null);
        if (!$user_id) {
            return [];
        }

        try {
            $stmt = $pdo->prepare("
                SELECT r.name, r.display_name, r.description
                FROM user_roles ur
                JOIN roles r ON ur.role_id = r.id
                WHERE ur.user_id = ?
                ORDER BY r.name
            ");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Get user roles error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('can_access_menu')) {
    function can_access_menu($menu_permissions) {
        if (empty($menu_permissions)) {
            return true; // Public menu item
        }

        foreach ((array)$menu_permissions as $permission) {
            if (has_permission($permission)) {
                return true;
            }
        }

        return false;
    }
}

// Performance monitoring functions
if (!function_exists('start_performance_timer')) {
    function start_performance_timer($name) {
        global $performance_timers;
        if (!isset($performance_timers)) {
            $performance_timers = [];
        }
        $performance_timers[$name] = microtime(true);
    }
}

if (!function_exists('end_performance_timer')) {
    function end_performance_timer($name) {
        global $performance_timers;
        if (!isset($performance_timers) || !isset($performance_timers[$name])) {
            return 0;
        }
        $elapsed = microtime(true) - $performance_timers[$name];
        error_log("Performance: $name took " . round($elapsed * 1000, 2) . "ms");
        unset($performance_timers[$name]);
        return $elapsed;
    }
}
?>
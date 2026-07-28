<?php
/**
 * User Activity Logger
 * Tracks user actions, login/logout times, and generates activity reports
 * 
 * @author Nawarkhel Project Team
 * @date October 15, 2025
 */

class ActivityLogger {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Log user activity
     * 
     * @param string $activity_type Type of activity (login, logout, view, create, update, delete, search, export, other)
     * @param string $description Description of the activity
     * @param string $page_url Current page URL
     * @return bool Success status
     */
    public function logActivity($activity_type, $description = '', $page_url = '') {
        try {
            // Get current user info
            $user_id = $_SESSION['user_id'] ?? null;
            $username = $_SESSION['username'] ?? 'guest';
            
            // Get request information
            $ip_address = $this->getClientIP();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $session_id = session_id();
            
            // Get current page if not provided
            if (empty($page_url)) {
                $page_url = $_SERVER['REQUEST_URI'] ?? '';
            }
            
            // Insert log
            $stmt = $this->pdo->prepare("
                INSERT INTO user_logs 
                (user_id, username, activity_type, activity_description, page_url, ip_address, user_agent, session_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            return $stmt->execute([
                $user_id,
                $username,
                $activity_type,
                $description,
                $page_url,
                $ip_address,
                $user_agent,
                $session_id
            ]);
        } catch (Exception $e) {
            // Silent fail - don't break the application if logging fails
            error_log("Activity logging failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Log user login
     * 
     * @param string $username Username
     * @param int $user_id User ID
     * @return int Session ID
     */
    public function logLogin($username, $user_id = null) {
        try {
            $ip_address = $this->getClientIP();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            // Insert session record
            $stmt = $this->pdo->prepare("
                INSERT INTO user_sessions 
                (user_id, username, ip_address, user_agent, status) 
                VALUES (?, ?, ?, ?, 'active')
            ");
            
            $stmt->execute([$user_id, $username, $ip_address, $user_agent]);
            $session_id = $this->pdo->lastInsertId();
            
            // Store session ID in PHP session
            $_SESSION['db_session_id'] = $session_id;
            
            // Log the login activity
            $this->logActivity('login', "User logged in: $username", '/login.php');
            
            return $session_id;
        } catch (Exception $e) {
            error_log("Login logging failed: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Log user logout
     * 
     * @param string $username Username
     * @return bool Success status
     */
    public function logLogout($username = null) {
        try {
            $username = $username ?? $_SESSION['username'] ?? 'unknown';
            $session_id = $_SESSION['db_session_id'] ?? null;
            
            if ($session_id) {
                // Update session record
                $stmt = $this->pdo->prepare("
                    UPDATE user_sessions 
                    SET logout_time = NOW(),
                        session_duration = TIMESTAMPDIFF(SECOND, login_time, NOW()),
                        status = 'logged_out'
                    WHERE session_id = ?
                ");
                
                $stmt->execute([$session_id]);
            }
            
            // Log the logout activity
            $this->logActivity('logout', "User logged out: $username", '/logout.php');
            
            return true;
        } catch (Exception $e) {
            error_log("Logout logging failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get client IP address (handles proxy/forwarded IPs)
     * 
     * @return string IP address
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
        
        // Handle multiple IPs (take the first one)
        if (strpos($ip, ',') !== false) {
            $ip = trim(explode(',', $ip)[0]);
        }
        
        return $ip;
    }
    
    /**
     * Get user activity logs
     * 
     * @param array $filters Filters (username, activity_type, date_from, date_to)
     * @param int $limit Number of records to return
     * @return array Activity logs
     */
    public function getActivityLogs($filters = [], $limit = 100) {
        try {
            $where = [];
            $params = [];
            
            if (!empty($filters['username'])) {
                $where[] = "username = ?";
                $params[] = $filters['username'];
            }
            
            if (!empty($filters['activity_type'])) {
                $where[] = "activity_type = ?";
                $params[] = $filters['activity_type'];
            }
            
            if (!empty($filters['date_from'])) {
                $where[] = "DATE(created_at) >= ?";
                $params[] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $where[] = "DATE(created_at) <= ?";
                $params[] = $filters['date_to'];
            }
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            $sql = "
                SELECT * FROM user_logs 
                $whereClause
                ORDER BY created_at DESC 
                LIMIT " . (int)$limit;
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to fetch activity logs: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user sessions
     * 
     * @param array $filters Filters (username, status)
     * @param int $limit Number of records to return
     * @return array User sessions
     */
    public function getUserSessions($filters = [], $limit = 100) {
        try {
            $where = [];
            $params = [];
            
            if (!empty($filters['username'])) {
                $where[] = "username = ?";
                $params[] = $filters['username'];
            }
            
            if (!empty($filters['status'])) {
                $where[] = "status = ?";
                $params[] = $filters['status'];
            }
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            $sql = "
                SELECT 
                    session_id,
                    user_id,
                    username,
                    login_time,
                    logout_time,
                    session_duration,
                    ip_address,
                    status,
                    CASE 
                        WHEN session_duration IS NOT NULL THEN 
                            CONCAT(
                                FLOOR(session_duration / 3600), 'h ',
                                FLOOR((session_duration % 3600) / 60), 'm ',
                                (session_duration % 60), 's'
                            )
                        WHEN status = 'active' THEN
                            CONCAT(
                                TIMESTAMPDIFF(MINUTE, login_time, NOW()), ' minutes (active)'
                            )
                        ELSE 'N/A'
                    END as duration_formatted
                FROM user_sessions 
                $whereClause
                ORDER BY login_time DESC 
                LIMIT " . (int)$limit;
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to fetch user sessions: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get activity statistics
     * 
     * @param string $username Optional username filter
     * @param string $date_from Optional start date
     * @param string $date_to Optional end date
     * @return array Statistics
     */
    public function getActivityStats($username = null, $date_from = null, $date_to = null) {
        try {
            $where = [];
            $params = [];
            
            if ($username) {
                $where[] = "username = ?";
                $params[] = $username;
            }
            
            if ($date_from) {
                $where[] = "DATE(created_at) >= ?";
                $params[] = $date_from;
            }
            
            if ($date_to) {
                $where[] = "DATE(created_at) <= ?";
                $params[] = $date_to;
            }
            
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_activities,
                    COUNT(DISTINCT username) as unique_users,
                    COUNT(CASE WHEN activity_type = 'login' THEN 1 END) as logins,
                    COUNT(CASE WHEN activity_type = 'logout' THEN 1 END) as logouts,
                    COUNT(CASE WHEN activity_type = 'view' THEN 1 END) as views,
                    COUNT(CASE WHEN activity_type = 'create' THEN 1 END) as creates,
                    COUNT(CASE WHEN activity_type = 'update' THEN 1 END) as updates,
                    COUNT(CASE WHEN activity_type = 'delete' THEN 1 END) as deletes,
                    COUNT(CASE WHEN activity_type = 'search' THEN 1 END) as searches,
                    COUNT(CASE WHEN activity_type = 'export' THEN 1 END) as exports
                FROM user_logs 
                $whereClause
            ");
            
            $stmt->execute($params);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to fetch activity stats: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Clean old logs (older than specified days)
     * 
     * @param int $days Number of days to keep
     * @return int Number of deleted records
     */
    public function cleanOldLogs($days = 90) {
        try {
            $stmt = $this->pdo->prepare("
                DELETE FROM user_logs 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            
            $stmt->execute([$days]);
            
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Failed to clean old logs: " . $e->getMessage());
            return 0;
        }
    }
}

// Helper function to get logger instance
function getActivityLogger() {
    global $pdo;
    static $logger = null;
    
    if ($logger === null) {
        $logger = new ActivityLogger($pdo);
    }
    
    return $logger;
}

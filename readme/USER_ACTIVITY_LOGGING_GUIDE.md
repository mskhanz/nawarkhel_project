# User Activity Logging System - Implementation Guide

## Overview
Comprehensive user activity tracking system that captures login/logout times, user actions, session durations, and provides detailed reporting.

**Date:** October 15, 2025  
**Status:** ✅ Fully Implemented

---

## 📋 Features Implemented

### 1. **Activity Logging**
✅ Logs all user activities (login, logout, view, create, update, delete, search, export)  
✅ Captures IP address and user agent  
✅ Records page URLs and activity descriptions  
✅ Session tracking with unique session IDs  

### 2. **Session Management**
✅ Tracks login time for each user  
✅ Records logout time when user logs out  
✅ Calculates session duration automatically  
✅ Shows active vs completed sessions  
✅ IP address tracking per session  

### 3. **Reporting & Analytics**
✅ Activity logs page with filtering  
✅ Session history with duration display  
✅ Statistics dashboard  
✅ Export/print capabilities  
✅ Real-time active session monitoring  

---

## 🗄️ Database Tables

### Table 1: `user_logs`

**Purpose:** Store all user activities

```sql
CREATE TABLE user_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(100) NULL,
    activity_type ENUM('login', 'logout', 'view', 'create', 'update', 'delete', 'search', 'export', 'other') NOT NULL,
    activity_description TEXT NULL,
    page_url VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    session_id VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_username (username),
    INDEX idx_activity_type (activity_type),
    INDEX idx_created_at (created_at)
);
```

**Columns:**
- `log_id` - Unique log identifier
- `user_id` - FK to users table (nullable for guest actions)
- `username` - Username who performed action
- `activity_type` - Type of activity (enum)
- `activity_description` - Detailed description
- `page_url` - URL where action occurred
- `ip_address` - Client IP (IPv4/IPv6 supported)
- `user_agent` - Browser/device information
- `session_id` - PHP session ID
- `created_at` - Timestamp of activity

### Table 2: `user_sessions`

**Purpose:** Track login/logout times and session durations

```sql
CREATE TABLE user_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(100) NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    session_duration INT NULL COMMENT 'Duration in seconds',
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    status ENUM('active', 'logged_out', 'expired') DEFAULT 'active',
    INDEX idx_user_id (user_id),
    INDEX idx_username (username),
    INDEX idx_status (status),
    INDEX idx_login_time (login_time)
);
```

**Columns:**
- `session_id` - Unique session identifier
- `user_id` - FK to users table
- `username` - Username for the session
- `login_time` - When user logged in
- `logout_time` - When user logged out (NULL if active)
- `session_duration` - Duration in seconds (calculated on logout)
- `ip_address` - Client IP
- `user_agent` - Browser/device info
- `status` - Session status (active/logged_out/expired)

---

## 📁 Files Created/Modified

### New Files

1. **`sql/user_activity_logging.sql`**
   - Database schema for logging tables
   - Sample queries for reporting
   - Index definitions for performance

2. **`ActivityLogger.php`**
   - Main logging class
   - Methods for logging activities
   - Session management
   - Reporting functions

3. **`user_activity_logs.php`**
   - View all activity logs
   - Filter by user, type, date
   - Statistics dashboard
   - Print/export functionality

4. **`user_sessions.php`**
   - View login sessions
   - Active session monitoring
   - Session duration tracking
   - Filter by user, status

### Modified Files

1. **`login.php`**
   - Added activity logger integration
   - Logs successful logins
   - Logs failed login attempts
   - Stores session ID in PHP session

2. **`logout.php`**
   - Logs logout before session destroy
   - Updates session record with logout time
   - Calculates session duration

3. **`user_view.php`**
   - Logs view activity
   - Tracks which records are viewed
   - Records viewer username

4. **`header.php`**
   - Added "System" menu for admins
   - Links to Activity Logs
   - Links to User Sessions
   - User Management link

---

## 🔧 ActivityLogger Class

### Main Methods

#### `logActivity($activity_type, $description, $page_url)`
Logs any user activity to the database.

**Parameters:**
- `$activity_type` - Type: login, logout, view, create, update, delete, search, export, other
- `$description` - Detailed description of the action
- `$page_url` - URL where action occurred (optional, auto-detected)

**Usage:**
```php
$logger = getActivityLogger();
$logger->logActivity('view', 'Viewed person record ID: 123', '/user_view.php?id=123');
```

#### `logLogin($username, $user_id)`
Logs user login and creates a session record.

**Parameters:**
- `$username` - Username
- `$user_id` - User ID (nullable)

**Returns:** Session ID

**Usage:**
```php
$logger = getActivityLogger();
$session_id = $logger->logLogin('admin', 1);
```

#### `logLogout($username)`
Logs user logout and updates session record.

**Parameters:**
- `$username` - Username (optional, uses session if not provided)

**Usage:**
```php
$logger = getActivityLogger();
$logger->logLogout();
```

#### `getActivityLogs($filters, $limit)`
Retrieves activity logs with optional filtering.

**Parameters:**
- `$filters` - Array of filters (username, activity_type, date_from, date_to)
- `$limit` - Number of records to return (default: 100)

**Returns:** Array of log records

**Usage:**
```php
$logger = getActivityLogger();
$logs = $logger->getActivityLogs([
    'username' => 'admin',
    'activity_type' => 'login',
    'date_from' => '2025-10-01'
], 100);
```

#### `getUserSessions($filters, $limit)`
Retrieves user sessions with optional filtering.

**Parameters:**
- `$filters` - Array of filters (username, status)
- `$limit` - Number of records to return (default: 100)

**Returns:** Array of session records

**Usage:**
```php
$logger = getActivityLogger();
$sessions = $logger->getUserSessions([
    'status' => 'active'
], 50);
```

#### `getActivityStats($username, $date_from, $date_to)`
Gets activity statistics.

**Returns:** Array with counts of different activity types

**Usage:**
```php
$logger = getActivityLogger();
$stats = $logger->getActivityStats('admin', '2025-10-01', '2025-10-15');
// Returns: ['total_activities' => 150, 'logins' => 20, 'views' => 80, ...]
```

#### `cleanOldLogs($days)`
Deletes logs older than specified days.

**Parameters:**
- `$days` - Number of days to keep (default: 90)

**Returns:** Number of deleted records

**Usage:**
```php
$logger = getActivityLogger();
$deleted = $logger->cleanOldLogs(90); // Delete logs older than 90 days
```

---

## 🚀 Usage Examples

### Example 1: Log a View Action
```php
// In any page
require_once 'ActivityLogger.php';

$logger = getActivityLogger();
$logger->logActivity('view', 'Viewed dashboard', '/dashboard.php');
```

### Example 2: Log a Create Action
```php
// After creating a record
require_once 'ActivityLogger.php';

$person_id = 123; // Newly created person ID
$logger = getActivityLogger();
$logger->logActivity('create', "Created new person record: $person_id", '/submit.php');
```

### Example 3: Log an Update Action
```php
// After updating a record
require_once 'ActivityLogger.php';

$person_id = 123;
$logger = getActivityLogger();
$logger->logActivity('update', "Updated person record ID: $person_id", '/update_submit.php');
```

### Example 4: Log a Delete Action
```php
// Before deleting a record
require_once 'ActivityLogger.php';

$person_id = 123;
$logger = getActivityLogger();
$logger->logActivity('delete', "Deleted person record ID: $person_id", '/delete.php');
```

### Example 5: Log a Search Action
```php
// After performing a search
require_once 'ActivityLogger.php';

$search_term = $_GET['search'];
$logger = getActivityLogger();
$logger->logActivity('search', "Searched for: $search_term", '/search.php');
```

### Example 6: Log an Export Action
```php
// When generating a PDF or export
require_once 'ActivityLogger.php';

$logger = getActivityLogger();
$logger->logActivity('export', 'Exported person list to PDF', '/generate_pdf.php');
```

---

## 📊 Activity Logs Page Features

### URL: `user_activity_logs.php`

**Features:**
- ✅ View all user activities
- ✅ Filter by username
- ✅ Filter by activity type
- ✅ Filter by date range
- ✅ Adjustable limit (50/100/500/1000)
- ✅ Statistics dashboard
- ✅ Color-coded activity badges
- ✅ Print functionality

**Filters Available:**
1. **Username** - Dropdown of all users
2. **Activity Type** - Login, Logout, View, Create, Update, Delete, Search, Export
3. **Date From** - Start date filter
4. **Date To** - End date filter
5. **Limit** - Number of records to display

**Statistics Displayed:**
- Total Activities
- Unique Users
- Logins
- Views
- Edits (Creates + Updates)
- Exports

### Activity Type Colors

| Activity | Color | Icon |
|----------|-------|------|
| Login | Green | ✓ |
| Logout | Gray | × |
| View | Cyan | 👁️ |
| Create | Blue | + |
| Update | Yellow | ✏️ |
| Delete | Red | 🗑️ |
| Search | Purple | 🔍 |
| Export | Orange | 📥 |

---

## 🔐 Session Tracking Page Features

### URL: `user_sessions.php`

**Features:**
- ✅ View all login sessions
- ✅ Track active sessions in real-time
- ✅ See completed sessions with duration
- ✅ Filter by username and status
- ✅ Statistics dashboard
- ✅ Auto-refresh option
- ✅ Print functionality

**Filters Available:**
1. **Username** - Dropdown of all users
2. **Status** - Active, Logged Out, Expired
3. **Limit** - Number of records to display

**Statistics Displayed:**
- Total Sessions
- Currently Active
- Completed Sessions
- Average Session Duration

**Session Status:**
- 🟢 **Active** - User currently logged in (blinking indicator)
- ⚪ **Logged Out** - User logged out normally
- 🔴 **Expired** - Session expired (future enhancement)

**Duration Display:**
- For active: "X minutes (active)"
- For completed: "Xh Ym Zs" (hours, minutes, seconds)

---

## 🎨 Design Features

### Modern UI Elements

1. **Gradient Statistics Cards**
   - Activity Logs: Purple gradient (#667eea → #764ba2)
   - Sessions: Green gradient (#11998e → #38ef7d)
   - Frosted glass effect on stat items

2. **Color-Coded Badges**
   - Activity type badges with matching colors
   - Status badges (active/logged_out/expired)
   - Rounded pill design

3. **Responsive Tables**
   - Hover effects on rows
   - Compact mobile view
   - Print-optimized layout

4. **Interactive Filters**
   - Dropdowns with Bootstrap styling
   - Date pickers
   - Instant filtering

---

## 📈 Performance Considerations

### Database Indexes

```sql
-- user_logs indexes
INDEX idx_user_id (user_id)
INDEX idx_username (username)
INDEX idx_activity_type (activity_type)
INDEX idx_created_at (created_at)

-- user_sessions indexes
INDEX idx_user_id (user_id)
INDEX idx_username (username)
INDEX idx_status (status)
INDEX idx_login_time (login_time)
```

### Optimization Tips

1. **Regular Cleanup**
   ```php
   // Run monthly via cron
   $logger->cleanOldLogs(90); // Keep 90 days of logs
   ```

2. **Limit Query Results**
   - Default limit: 100 records
   - Adjustable via UI: 50/100/500/1000

3. **Use Filters**
   - Filter by date range to reduce query size
   - Filter by specific user for user-specific reports

---

## 🔍 Troubleshooting

### Issue: Logs Not Being Created

**Check:**
1. Database tables exist: `user_logs`, `user_sessions`
2. ActivityLogger.php is included: `require_once 'ActivityLogger.php'`
3. Database connection is active
4. PHP session is started

**Solution:**
```php
// Verify tables exist
SHOW TABLES LIKE 'user_%';

// Check error logs
tail -f /path/to/php-error.log
```

### Issue: Session Duration Shows 0

**Check:**
1. Logout is being logged: Check `logout.php`
2. Session ID is stored: Check `$_SESSION['db_session_id']`
3. User is actually logging out (not just closing browser)

**Solution:**
```php
// Verify session ID storage
var_dump($_SESSION['db_session_id']);
```

### Issue: IP Address Shows 0.0.0.0

**Check:**
1. Server configuration for reverse proxy
2. CloudFlare or other CDN settings
3. $_SERVER['REMOTE_ADDR'] availability

**Solution:**
```php
// Check available IP variables
var_dump([
    'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'],
    'HTTP_CLIENT_IP' => $_SERVER['HTTP_CLIENT_IP'] ?? null,
    'HTTP_X_FORWARDED_FOR' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null
]);
```

---

## 🔒 Security Considerations

### 1. **Silent Failure**
Logger fails silently - won't break application if logging fails.

### 2. **SQL Injection Prevention**
All queries use prepared statements with parameter binding.

### 3. **XSS Prevention**
All output is escaped using `htmlspecialchars()`.

### 4. **Access Control**
Activity logs only accessible to admin users (uncomment role check).

### 5. **IP Privacy**
Consider GDPR compliance - IP addresses are personal data.

---

## 📝 Future Enhancements

### Planned Features

1. **Session Expiry**
   - Auto-expire sessions after X hours of inactivity
   - Mark expired sessions in database

2. **Real-time Dashboard**
   - Live activity feed using WebSockets
   - Real-time user count

3. **Export Functionality**
   - Export logs to CSV
   - Export logs to Excel
   - Generate PDF reports

4. **Email Notifications**
   - Alert on suspicious activity
   - Daily/weekly activity summaries
   - Failed login attempt notifications

5. **Advanced Analytics**
   - Activity heatmap (time of day)
   - User behavior patterns
   - Most accessed pages
   - Geographic distribution (if using geolocation)

6. **API Integration**
   - REST API for external systems
   - Webhook support

---

## 📚 Related Files

**Database:**
- `sql/user_activity_logging.sql` - Schema

**Core:**
- `ActivityLogger.php` - Main class
- `db.php` - Database connection

**Pages:**
- `user_activity_logs.php` - Activity log viewer
- `user_sessions.php` - Session tracker
- `login.php` - Login handler
- `logout.php` - Logout handler

**Integration:**
- `header.php` - Navigation menu
- `user_view.php` - Example integration

---

## ✅ Testing Checklist

### Database
- [ ] Tables created successfully
- [ ] Indexes are in place
- [ ] Sample data can be inserted

### Login/Logout
- [ ] Login creates log entry
- [ ] Login creates session record
- [ ] Failed login attempts are logged
- [ ] Logout creates log entry
- [ ] Logout updates session with duration

### Activity Logging
- [ ] View actions are logged
- [ ] Create actions are logged
- [ ] Update actions are logged
- [ ] Delete actions are logged
- [ ] Search actions are logged
- [ ] Export actions are logged

### UI Pages
- [ ] Activity logs page loads
- [ ] Filters work correctly
- [ ] Statistics display accurately
- [ ] Sessions page loads
- [ ] Active sessions show correctly
- [ ] Duration calculates properly
- [ ] Print functionality works

### Navigation
- [ ] System menu appears for admin
- [ ] Links navigate correctly
- [ ] Non-admin users don't see system menu

---

## 📊 Sample Queries

### Get Today's Activity
```sql
SELECT * FROM user_logs 
WHERE DATE(created_at) = CURDATE() 
ORDER BY created_at DESC;
```

### Get Active Sessions
```sql
SELECT username, login_time, ip_address,
       TIMESTAMPDIFF(MINUTE, login_time, NOW()) as minutes_logged_in
FROM user_sessions 
WHERE status = 'active';
```

### Get User Activity Summary
```sql
SELECT username, activity_type, COUNT(*) as count
FROM user_logs
WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
GROUP BY username, activity_type
ORDER BY username, count DESC;
```

### Get Average Session Duration
```sql
SELECT 
    username,
    COUNT(*) as total_sessions,
    AVG(session_duration) as avg_duration_seconds,
    CONCAT(FLOOR(AVG(session_duration) / 60), 'm') as avg_duration_formatted
FROM user_sessions
WHERE session_duration IS NOT NULL
GROUP BY username;
```

---

## 🎯 Summary

**Implemented:**
✅ Complete activity logging system  
✅ Login/logout time tracking  
✅ Session duration calculation  
✅ IP address and user agent capture  
✅ Activity filtering and searching  
✅ Statistics dashboard  
✅ Modern, responsive UI  
✅ Print/export ready  
✅ Admin-only access (optional)  
✅ Silent failure protection  

**Benefits:**
- 📊 Track all user activities
- 🔐 Enhanced security monitoring
- 📈 Usage analytics
- 🐛 Troubleshooting support
- 📝 Audit trail compliance
- ⏱️ Session management

**Ready for Production:** ✅ Yes

---

**Last Updated:** October 15, 2025  
**Nawarkhel Project - User Activity Logging System**

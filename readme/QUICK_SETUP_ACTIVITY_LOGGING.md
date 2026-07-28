# Quick Setup: User Activity Logging System

## 🚀 Installation Steps

### Step 1: Create Database Tables
```bash
# In your MySQL/MariaDB
mysql -u root -p nawarkhel_db < sql/user_activity_logging.sql
```

**Or via phpMyAdmin:**
1. Open phpMyAdmin
2. Select `nawarkhel_db` database
3. Go to SQL tab
4. Copy and paste contents of `sql/user_activity_logging.sql`
5. Click "Go"

### Step 2: Test the System

**Test Login Logging:**
1. Go to `http://localhost/nawarkhel_project/login.php`
2. Login with your credentials
3. Go to `http://localhost/nawarkhel_project/user_activity_logs.php`
4. You should see a "login" activity logged

**Test View Logging:**
1. Go to `http://localhost/nawarkhel_project/search.php`
2. Search for a person
3. Click "View" on any record
4. Check activity logs - should see "view" activity

**Test Logout Logging:**
1. Click "Logout" in menu
2. Login again
3. Go to `http://localhost/nawarkhel_project/user_sessions.php`
4. You should see session with duration

---

## 📋 Verification Checklist

### Database
```sql
-- Check tables exist
SHOW TABLES LIKE 'user_%';
-- Should show: user_logs, user_sessions

-- Check for data
SELECT COUNT(*) FROM user_logs;
SELECT COUNT(*) FROM user_sessions;
```

### Access Pages

**Activity Logs:**
- URL: `user_activity_logs.php`
- Menu: System → Activity Logs (admin only)
- Should show all activities

**User Sessions:**
- URL: `user_sessions.php`
- Menu: System → User Sessions (admin only)
- Should show login sessions

---

## 🎯 Quick Tests

### Test 1: Manual Activity Log
```php
// Create a test file: test_logging.php
<?php
require_once 'db.php';
require_once 'ActivityLogger.php';

session_start();
$_SESSION['username'] = 'testuser';

$logger = getActivityLogger();
$logger->logActivity('test', 'This is a test activity', '/test_logging.php');

echo "Activity logged! Check user_activity_logs.php";
?>
```

### Test 2: Check Database
```sql
-- See recent activities
SELECT * FROM user_logs ORDER BY created_at DESC LIMIT 10;

-- See active sessions
SELECT * FROM user_sessions WHERE status = 'active';

-- See statistics
SELECT 
    activity_type, 
    COUNT(*) as count 
FROM user_logs 
GROUP BY activity_type;
```

---

## 🔧 Configuration

### Make Activity Logs Admin-Only

**In `user_activity_logs.php` line 3:**
```php
// Uncomment this line:
require_role(['admin']);
```

**In `user_sessions.php` line 3:**
```php
// Uncomment this line:
require_role(['admin']);
```

### Change Log Retention Period

**Edit `ActivityLogger.php`:**
```php
// Line 241 - Default is 90 days
public function cleanOldLogs($days = 90) {
    // Change 90 to your desired days (e.g., 180 for 6 months)
}
```

### Add to Cron for Auto-Cleanup

**Create a cleanup script: `cleanup_logs.php`**
```php
<?php
require_once 'db.php';
require_once 'ActivityLogger.php';

$logger = getActivityLogger();
$deleted = $logger->cleanOldLogs(90); // Keep 90 days

echo "Deleted $deleted old log records\n";
?>
```

**Add to crontab (Linux):**
```bash
# Run monthly at 2 AM
0 2 1 * * php /path/to/nawarkhel_project/cleanup_logs.php
```

---

## 📊 Example: Adding Logging to Other Pages

### Example 1: Log Search Activity

**In `search.php` after search:**
```php
require_once 'ActivityLogger.php';

// After search query
$logger = getActivityLogger();
$search_term = $_GET['search'] ?? '';
$logger->logActivity('search', "Searched for: $search_term", '/search.php');
```

### Example 2: Log Create Activity

**In `submit.php` after inserting:**
```php
require_once 'ActivityLogger.php';

// After successful insert
$person_id = $pdo->lastInsertId();
$logger = getActivityLogger();
$logger->logActivity('create', "Created person record ID: $person_id", '/submit.php');
```

### Example 3: Log Update Activity

**In `update_submit.php` after update:**
```php
require_once 'ActivityLogger.php';

// After successful update
$person_id = $_POST['id'];
$logger = getActivityLogger();
$logger->logActivity('update', "Updated person record ID: $person_id", '/update_submit.php');
```

### Example 4: Log Delete Activity

**In `delete.php` before delete:**
```php
require_once 'ActivityLogger.php';

// Before delete
$person_id = $_GET['id'];
$logger = getActivityLogger();
$logger->logActivity('delete', "Deleted person record ID: $person_id", '/delete.php');
```

### Example 5: Log PDF Export

**In `generate_pdf.php`:**
```php
require_once 'ActivityLogger.php';

// Before generating PDF
$person_id = $_GET['id'];
$logger = getActivityLogger();
$logger->logActivity('export', "Exported person record ID: $person_id to PDF", '/generate_pdf.php');
```

---

## 🎨 Customization

### Change Activity Types

**Edit `sql/user_activity_logging.sql`:**
```sql
-- Add new activity types to ENUM
activity_type ENUM('login', 'logout', 'view', 'create', 'update', 'delete', 'search', 'export', 'print', 'download', 'other')
```

**Then in `user_activity_logs.php`, add to filter:**
```php
<option value="print">Print</option>
<option value="download">Download</option>
```

### Change Statistics Colors

**Edit `user_activity_logs.php` or `user_sessions.php`:**
```css
.stats-card {
    /* Change gradient colors */
    background: linear-gradient(135deg, #FF6B6B 0%, #FFE66D 100%);
}
```

---

## 🐛 Troubleshooting

### Problem: "Table doesn't exist"
**Solution:**
```sql
-- Run the SQL file again
SOURCE sql/user_activity_logging.sql;
```

### Problem: "Call to undefined function getActivityLogger()"
**Solution:**
Add at top of file:
```php
require_once 'ActivityLogger.php';
```

### Problem: Activities not logging
**Solution:**
```php
// Check if session is started
var_dump($_SESSION);

// Check if function is called
$logger = getActivityLogger();
var_dump($logger->logActivity('test', 'Testing', '/test.php'));
```

### Problem: Session duration is 0
**Solution:**
- Make sure logout is called before session_destroy()
- Check if $_SESSION['db_session_id'] is set during login

---

## 📈 Performance Tips

1. **Add Composite Indexes:**
```sql
ALTER TABLE user_logs 
ADD INDEX idx_user_date (username, created_at);
```

2. **Partition by Date (for large datasets):**
```sql
ALTER TABLE user_logs 
PARTITION BY RANGE (YEAR(created_at)) (
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026)
);
```

3. **Archive Old Logs:**
```sql
-- Create archive table
CREATE TABLE user_logs_archive LIKE user_logs;

-- Move old logs
INSERT INTO user_logs_archive 
SELECT * FROM user_logs 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);

-- Delete from main table
DELETE FROM user_logs 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
```

---

## ✅ Final Checklist

- [ ] Database tables created
- [ ] Login logging works
- [ ] Logout logging works  
- [ ] View logging works (user_view.php)
- [ ] Activity logs page accessible
- [ ] Sessions page accessible
- [ ] Filters work correctly
- [ ] Statistics display
- [ ] System menu shows for admin
- [ ] Non-admin users can't access (if enabled)

---

## 🎉 You're Done!

Your activity logging system is now ready. Users' login/logout times and all activities are being tracked automatically!

### What's Being Logged Now:
- ✅ User logins (successful and failed)
- ✅ User logouts
- ✅ Record views (user_view.php)
- ✅ IP addresses
- ✅ Session durations

### What You Can Add:
- Create activities (submit.php)
- Update activities (update_submit.php)
- Delete activities (delete.php)
- Search activities (search.php)
- Export activities (generate_pdf.php, etc.)

Just add the logging code shown in the examples above!

---

**Need Help?** Check the full documentation in `USER_ACTIVITY_LOGGING_GUIDE.md`

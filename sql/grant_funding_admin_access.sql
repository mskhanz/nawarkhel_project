-- Community Funding Module - Permissions Setup
-- Run this SQL to create funding permissions and assign to admin role

-- ============================================================
-- STEP 1: Insert Funding Permissions
-- ============================================================

-- Main funding admin permission
INSERT INTO permissions (name, display_name, module, action, description, created_at)
VALUES 
    ('funding.admin', 'Funding Administration', 'funding', 'admin', 'Full access to community funding administration', NOW()),
    ('funding.view', 'View Funding', 'funding', 'view', 'Can view funding contributions', NOW()),
    ('funding.approve', 'Approve Funding', 'funding', 'approve', 'Can approve funding contributions', NOW()),
    ('funding.reject', 'Reject Funding', 'funding', 'reject', 'Can reject funding contributions', NOW()),
    ('funding.reports', 'Funding Reports', 'funding', 'reports', 'Can view and export funding reports', NOW())
ON DUPLICATE KEY UPDATE 
    display_name = VALUES(display_name),
    description = VALUES(description);

-- ============================================================
-- STEP 2: Get Permission IDs
-- ============================================================

SET @funding_admin_id = (SELECT id FROM permissions WHERE name = 'funding.admin');
SET @funding_view_id = (SELECT id FROM permissions WHERE name = 'funding.view');
SET @funding_approve_id = (SELECT id FROM permissions WHERE name = 'funding.approve');
SET @funding_reject_id = (SELECT id FROM permissions WHERE name = 'funding.reject');
SET @funding_reports_id = (SELECT id FROM permissions WHERE name = 'funding.reports');

-- ============================================================
-- STEP 3: Get Admin Role ID
-- ============================================================

-- Find the admin role (try common role names)
SET @admin_role_id = (
    SELECT id FROM roles 
    WHERE name IN ('Admin', 'admin', 'Administrator', 'ADMIN') 
    LIMIT 1
);

-- If no admin role found, create one
INSERT INTO roles (name, display_name, description, created_at)
SELECT 'Admin', 'Administrator', 'System Administrator with full access', NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name IN ('Admin', 'admin', 'Administrator'))
LIMIT 1;

-- Get the role ID again
SET @admin_role_id = (
    SELECT id FROM roles 
    WHERE name IN ('Admin', 'admin', 'Administrator', 'ADMIN') 
    LIMIT 1
);

-- ============================================================
-- STEP 4: Assign Permissions to Admin Role
-- ============================================================

INSERT INTO role_permissions (role_id, permission_id, created_at)
VALUES 
    (@admin_role_id, @funding_admin_id, NOW()),
    (@admin_role_id, @funding_view_id, NOW()),
    (@admin_role_id, @funding_approve_id, NOW()),
    (@admin_role_id, @funding_reject_id, NOW()),
    (@admin_role_id, @funding_reports_id, NOW())
ON DUPLICATE KEY UPDATE 
    role_id = VALUES(role_id);

-- ============================================================
-- STEP 5: Verification Queries
-- ============================================================

-- Check if permissions were created
SELECT 'Funding Permissions Created:' AS Status;
SELECT id, name, display_name, module, action 
FROM permissions 
WHERE module = 'funding'
ORDER BY name;

-- Check if permissions are assigned to admin role
SELECT 'Admin Role Permissions:' AS Status;
SELECT r.name AS role_name, p.name AS permission_name, p.display_name
FROM roles r
INNER JOIN role_permissions rp ON r.id = rp.role_id
INNER JOIN permissions p ON rp.permission_id = p.id
WHERE r.id = @admin_role_id AND p.module = 'funding'
ORDER BY p.name;

-- ============================================================
-- STEP 6: Assign Admin Role to Your User (OPTIONAL)
-- ============================================================

-- Uncomment and replace 'your_username' with your actual username

-- Check your current user setup:
-- SELECT u.id, u.username, u.role, GROUP_CONCAT(r.name) as roles
-- FROM users u
-- LEFT JOIN user_roles ur ON u.id = ur.user_id
-- LEFT JOIN roles r ON ur.role_id = r.id
-- WHERE u.username = 'your_username'
-- GROUP BY u.id;

-- Option A: Set role in users table (simple approach)
-- UPDATE users SET role = 'admin' WHERE username = 'your_username';

-- Option B: Assign role via user_roles table (RBAC approach)
-- INSERT INTO user_roles (user_id, role_id, created_at)
-- SELECT u.id, @admin_role_id, NOW()
-- FROM users u
-- WHERE u.username = 'your_username'
-- ON DUPLICATE KEY UPDATE role_id = @admin_role_id;

-- ============================================================
-- DONE! 
-- ============================================================
-- After running this script:
-- 1. Log out and log back in to refresh session permissions
-- 2. Visit: http://localhost/nawarkhel_project/funding_admin.php
-- 3. You should now have access!
-- ============================================================

-- Users and reports tables
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `person_id` INT UNSIGNED NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `role` ENUM('admin','editor','viewer') NOT NULL DEFAULT 'viewer',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`person_id`) REFERENCES persons(id) ON DELETE SET NULL,
  INDEX `idx_username` (`username`),
  INDEX `idx_person_id` (`person_id`),
  INDEX `idx_email` (`email`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Migration: Add person_id column if it doesn't exist (for existing installations)
SET @dbname = DATABASE();
SET @tablename = 'users';
SET @columnname = 'person_id';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE (table_name = @tablename)
   AND (table_schema = @dbname)
   AND (column_name = @columnname)) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' INT UNSIGNED NULL AFTER password, ADD FOREIGN KEY (', @columnname, ') REFERENCES persons(id) ON DELETE SET NULL')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

CREATE TABLE IF NOT EXISTS `report_downloads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `report_name` VARCHAR(150) NOT NULL,
  `downloaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Permissions and Roles System
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `display_name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `is_system_role` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `display_name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `module` VARCHAR(50) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_name` (`name`),
  INDEX `idx_module` (`module`),
  INDEX `idx_module_action` (`module`, `action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_role_permission` (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES permissions(id) ON DELETE CASCADE,
  INDEX `idx_role_id` (`role_id`),
  INDEX `idx_permission_id` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `assigned_by` INT UNSIGNED NULL,
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_role` (`user_id`, `role_id`),
  FOREIGN KEY (`user_id`) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (`role_id`) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_by`) REFERENCES users(id) ON DELETE SET NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_role_id` (`role_id`),
  INDEX `idx_assigned_at` (`assigned_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default roles
INSERT IGNORE INTO `roles` (`name`, `display_name`, `description`, `is_system_role`) VALUES
('admin', 'Administrator', 'Full system access with all permissions', TRUE),
('editor', 'Editor', 'Can edit and manage content, limited admin functions', TRUE),
('viewer', 'Viewer', 'Read-only access to reports and basic functions', TRUE);

-- Insert default permissions
INSERT IGNORE INTO `permissions` (`name`, `display_name`, `description`, `module`, `action`) VALUES
-- Dashboard permissions
('dashboard.view', 'View Dashboard', 'Access to main dashboard', 'dashboard', 'view'),

-- Reports permissions
('reports.view', 'View Reports', 'Access to reports section', 'reports', 'view'),
('reports.people', 'People Report', 'Access to people reports', 'reports', 'people'),
('reports.duplicates', 'Duplicate Records', 'Access to duplicate records report', 'reports', 'duplicates'),
('reports.occupations', 'Occupations List', 'Access to occupations management', 'reports', 'occupations'),
('reports.occupations.edit', 'Edit Occupations', 'Edit occupation entries', 'reports', 'occupations.edit'),
('reports.occupations.delete', 'Delete Occupations', 'Delete occupation entries', 'reports', 'occupations.delete'),
('reports.education', 'Education Levels', 'Access to education levels management', 'reports', 'education'),
('reports.education.edit', 'Edit Education Levels', 'Edit education level entries', 'reports', 'education.edit'),
('reports.education.delete', 'Delete Education Levels', 'Delete education level entries', 'reports', 'education.delete'),
('reports.specializations', 'Specializations', 'Access to specializations management', 'reports', 'specializations'),
('reports.specializations.edit', 'Edit Specializations', 'Edit specialization entries', 'reports', 'specializations.edit'),
('reports.specializations.delete', 'Delete Specializations', 'Delete specialization entries', 'reports', 'specializations.delete'),
('reports.blood_groups', 'Blood Groups', 'Access to blood groups management', 'reports', 'blood_groups'),
('reports.blood_groups.edit', 'Edit Blood Groups', 'Edit blood group entries', 'reports', 'blood_groups.edit'),
('reports.blood_groups.delete', 'Delete Blood Groups', 'Delete blood group entries', 'reports', 'blood_groups.delete'),

-- User management permissions
('users.view', 'View Users', 'Access to user list', 'users', 'view'),
('users.manage', 'Manage Users', 'Create, edit, delete users', 'users', 'manage'),
('users.create', 'Create Users', 'Create new user accounts', 'users', 'create'),
('users.edit', 'Edit Users', 'Edit existing user accounts', 'users', 'edit'),
('users.delete', 'Delete Users', 'Delete user accounts', 'users', 'delete'),

-- System permissions
('system.activity_logs', 'Activity Logs', 'Access to user activity logs', 'system', 'activity_logs'),
('system.user_sessions', 'User Sessions', 'Access to user sessions', 'system', 'user_sessions'),

-- Warnings permissions
('warnings.view', 'View Warnings', 'Access to warnings section', 'warnings', 'view'),
('warnings.issue', 'Issue Warnings', 'Create new warnings', 'warnings', 'issue'),
('warnings.manage', 'Manage Warnings', 'Edit and manage existing warnings', 'warnings', 'manage'),
('warnings.edit', 'Edit Warnings', 'Edit existing warnings', 'warnings', 'edit'),
('warnings.delete', 'Delete Warnings', 'Delete warnings', 'warnings', 'delete'),
('warnings.reports', 'Warning Reports', 'Access to warning reports', 'warnings', 'reports'),

-- Public permissions
('public.register', 'New Registration', 'Access to new person registration', 'public', 'register'),
('public.search', 'Search Person', 'Access to person search', 'public', 'search'),
('public.warnings', 'Warning Response', 'Access to public warning response', 'public', 'warnings'),

-- Youth Convention permissions
('youth.view', 'View Youth Convention', 'Access to youth convention section', 'youth', 'view'),
('youth.register', 'Youth Registration', 'Access to youth convention registration', 'youth', 'register'),
('youth.admin', 'Youth Admin', 'Admin access to youth convention management', 'youth', 'admin'),
('youth.edit', 'Edit Youth Registrations', 'Edit youth convention registrations', 'youth', 'edit'),
('youth.delete', 'Delete Youth Registrations', 'Delete youth convention registrations', 'youth', 'delete'),

-- Dispute/Jirga Management permissions
('disputes.view', 'View Disputes', 'Access to view all disputes', 'disputes', 'view'),
('disputes.submit', 'Submit Dispute', 'Ability to submit new disputes', 'disputes', 'submit'),
('disputes.approve', 'Approve Disputes', 'Approve or reject submitted disputes', 'disputes', 'approve'),
('disputes.assign_jirga', 'Assign Jirga Panel', 'Assign jirga members to disputes', 'disputes', 'assign_jirga'),
('disputes.schedule', 'Schedule Hearings', 'Schedule jirga hearings', 'disputes', 'schedule'),
('disputes.record_decision', 'Record Decision', 'Record jirga decisions', 'disputes', 'record_decision'),
('disputes.approve_decision', 'Approve Decision', 'Approve final decisions', 'disputes', 'approve_decision'),
('disputes.track', 'Track Disputes', 'Track dispute status (public)', 'disputes', 'track'),
('disputes.reports', 'View Reports', 'Access to dispute statistics and reports', 'disputes', 'reports'),
('jirga.manage_panel', 'Manage Jirga Panel', 'Add/edit/remove jirga panel members', 'disputes', 'manage_panel'),

-- Permissions management
('permissions.manage', 'Manage Permissions', 'Create and manage roles and permissions', 'permissions', 'manage'),
('permissions.create', 'Create Permissions', 'Create new permissions', 'permissions', 'create'),
('permissions.edit', 'Edit Permissions', 'Edit existing permissions', 'permissions', 'edit'),
('permissions.delete', 'Delete Permissions', 'Delete permissions', 'permissions', 'delete');

-- Assign permissions to default roles
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r, `permissions` p
WHERE r.name = 'admin';

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r, `permissions` p
WHERE r.name = 'editor'
AND p.name IN (
    'dashboard.view',
    'reports.view', 'reports.people', 'reports.duplicates', 
    'reports.occupations', 'reports.occupations.edit', 'reports.occupations.delete',
    'reports.education', 'reports.education.edit', 'reports.education.delete',
    'reports.specializations', 'reports.specializations.edit', 'reports.specializations.delete',
    'reports.blood_groups', 'reports.blood_groups.edit', 'reports.blood_groups.delete',
    'users.view', 'users.create', 'users.edit',
    'warnings.view', 'warnings.issue', 'warnings.edit', 'warnings.reports',
    'public.register', 'public.search', 'public.warnings',
    'youth.view', 'youth.register', 'youth.admin', 'youth.edit'
);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r, `permissions` p
WHERE r.name = 'viewer'
AND p.name IN (
    'dashboard.view',
    'reports.view', 'reports.people', 'persons.edit',
    'public.register', 'public.search', 'public.warnings',
    'youth.view', 'youth.register'
);

-- Migrate existing users to new role system
INSERT IGNORE INTO `user_roles` (`user_id`, `role_id`)
SELECT u.id, r.id
FROM `users` u
JOIN `roles` r ON (
    (u.role = 'admin' AND r.name = 'admin') OR
    (u.role = 'editor' AND r.name = 'editor') OR
    (u.role = 'viewer' AND r.name = 'viewer')
);

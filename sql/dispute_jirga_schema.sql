-- ========================================
-- Dispute / Jirga Management System Schema
-- Database: nawarkhel_apps
-- Created: November 13, 2025
-- ========================================

-- 1. Main Disputes Table
CREATE TABLE IF NOT EXISTS `disputes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tracking_no` VARCHAR(50) NOT NULL UNIQUE,
  `person_id` INT UNSIGNED NOT NULL COMMENT 'FK to persons table (complainant)',
  `dispute_description` TEXT NOT NULL,
  `evidence_file_path` VARCHAR(255) DEFAULT NULL COMMENT 'Initial uploaded evidence',
  `status` ENUM(
    'Submitted',
    'Under Review',
    'Approved',
    'Rejected',
    'Forwarded to Jirga',
    'Jirga Scheduled',
    'Under Hearing',
    'Decision Pending Approval',
    'Resolved',
    'Reopened',
    'Closed'
  ) NOT NULL DEFAULT 'Submitted',
  `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `admin_remarks` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL COMMENT 'User who created the record',
  PRIMARY KEY (`id`),
  INDEX `idx_tracking_no` (`tracking_no`),
  INDEX `idx_person_id` (`person_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_submitted_at` (`submitted_at`),
  INDEX `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Main disputes/complaints table';

-- 2. Jirga Panel Members (Master List)
CREATE TABLE IF NOT EXISTS `jirga_panel` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `person_id` INT UNSIGNED NOT NULL COMMENT 'FK to persons table',
  `designation` VARCHAR(100) DEFAULT NULL COMMENT 'e.g., Elder, Religious Scholar, Malik',
  `is_active` BOOLEAN DEFAULT TRUE,
  `added_by` INT UNSIGNED DEFAULT NULL COMMENT 'Admin user who added this member',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_person_panel` (`person_id`),
  FOREIGN KEY (`person_id`) REFERENCES persons(id) ON DELETE CASCADE,
  INDEX `idx_person_id` (`person_id`),
  INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Master list of Jirga panel members';

-- 3. Dispute-Jirga Member Assignment (Junction Table)
CREATE TABLE IF NOT EXISTS `dispute_jirga_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispute_id` INT UNSIGNED NOT NULL,
  `jirga_member_id` INT UNSIGNED NOT NULL,
  `is_chairperson` BOOLEAN DEFAULT FALSE COMMENT 'Mark if this member chairs the panel',
  `assigned_by` INT UNSIGNED DEFAULT NULL COMMENT 'Admin who assigned',
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_dispute_member` (`dispute_id`, `jirga_member_id`),
  FOREIGN KEY (`dispute_id`) REFERENCES disputes(id) ON DELETE CASCADE,
  FOREIGN KEY (`jirga_member_id`) REFERENCES jirga_panel(id) ON DELETE CASCADE,
  INDEX `idx_dispute_id` (`dispute_id`),
  INDEX `idx_jirga_member_id` (`jirga_member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Links disputes to jirga panel members';

-- 4. Jirga Hearings Schedule
CREATE TABLE IF NOT EXISTS `jirga_hearings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispute_id` INT UNSIGNED NOT NULL,
  `hearing_date` DATE NOT NULL,
  `hearing_time` TIME DEFAULT NULL,
  `venue` VARCHAR(255) DEFAULT NULL,
  `agenda` TEXT DEFAULT NULL,
  `status` ENUM('Scheduled', 'Completed', 'Postponed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
  `remarks` TEXT DEFAULT NULL,
  `scheduled_by` INT UNSIGNED DEFAULT NULL COMMENT 'Admin who scheduled',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`dispute_id`) REFERENCES disputes(id) ON DELETE CASCADE,
  INDEX `idx_dispute_id` (`dispute_id`),
  INDEX `idx_hearing_date` (`hearing_date`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Jirga hearing schedules';

-- 5. Hearing Attachments/Evidence
CREATE TABLE IF NOT EXISTS `hearing_attachments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hearing_id` INT UNSIGNED NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(50) DEFAULT NULL COMMENT 'MIME type',
  `file_size` INT UNSIGNED DEFAULT NULL COMMENT 'Size in bytes',
  `description` VARCHAR(255) DEFAULT NULL,
  `uploaded_by` INT UNSIGNED DEFAULT NULL COMMENT 'User who uploaded',
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`hearing_id`) REFERENCES jirga_hearings(id) ON DELETE CASCADE,
  INDEX `idx_hearing_id` (`hearing_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Evidence and documents uploaded during hearings';

-- 6. Dispute Decisions
CREATE TABLE IF NOT EXISTS `dispute_decisions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispute_id` INT UNSIGNED NOT NULL,
  `decision_text` TEXT NOT NULL,
  `decision_date` DATE NOT NULL,
  `decision_file_path` VARCHAR(255) DEFAULT NULL COMMENT 'PDF version of decision',
  `recorded_by` INT UNSIGNED DEFAULT NULL COMMENT 'User who recorded decision',
  `approved_by` INT UNSIGNED DEFAULT NULL COMMENT 'Admin who approved',
  `approved_at` TIMESTAMP NULL DEFAULT NULL,
  `status` ENUM('Draft', 'Pending Approval', 'Approved', 'Rejected') NOT NULL DEFAULT 'Draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`dispute_id`) REFERENCES disputes(id) ON DELETE CASCADE,
  INDEX `idx_dispute_id` (`dispute_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_decision_date` (`decision_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Final jirga decisions';

-- 7. Dispute Audit Logs
CREATE TABLE IF NOT EXISTS `dispute_audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispute_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL COMMENT 'User who performed action',
  `action` VARCHAR(100) NOT NULL COMMENT 'e.g., submit, approve, assign_jirga, schedule_hearing',
  `details` TEXT DEFAULT NULL COMMENT 'JSON or text description of action',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'IPv4 or IPv6',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`dispute_id`) REFERENCES disputes(id) ON DELETE CASCADE,
  INDEX `idx_dispute_id` (`dispute_id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_action` (`action`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Audit trail for all dispute actions';

-- ========================================
-- Default Permissions for Dispute Module
-- ========================================

-- Insert dispute module permissions
INSERT IGNORE INTO `permissions` (`name`, `display_name`, `description`, `module`, `action`) VALUES
('disputes.view', 'View Disputes', 'Access to view all disputes', 'disputes', 'view'),
('disputes.submit', 'Submit Dispute', 'Ability to submit new disputes', 'disputes', 'submit'),
('disputes.approve', 'Approve Disputes', 'Approve or reject submitted disputes', 'disputes', 'approve'),
('disputes.assign_jirga', 'Assign Jirga Panel', 'Assign jirga members to disputes', 'disputes', 'assign_jirga'),
('disputes.schedule', 'Schedule Hearings', 'Schedule jirga hearings', 'disputes', 'schedule'),
('disputes.record_decision', 'Record Decision', 'Record jirga decisions', 'disputes', 'record_decision'),
('disputes.approve_decision', 'Approve Decision', 'Approve final decisions', 'disputes', 'approve_decision'),
('disputes.track', 'Track Disputes', 'Track dispute status (public)', 'disputes', 'track'),
('disputes.reports', 'View Reports', 'Access to dispute statistics and reports', 'disputes', 'reports'),
('jirga.manage_panel', 'Manage Jirga Panel', 'Add/edit/remove jirga panel members', 'disputes', 'manage_panel');

-- ========================================
-- Sample Data (Optional)
-- ========================================

-- Sample Jirga Panel Members
INSERT IGNORE INTO `jirga_panel` (`full_name`, `cnic`, `contact_no`, `designation`, `is_active`) VALUES
('Malik Abdul Qadir', '1234567890123', '0300-1234567', 'Malik - Community Elder', TRUE),
('Maulana Fazal Rahman', '9876543210987', '0333-9876543', 'Religious Scholar', TRUE),
('Haji Mohammad Ayub', '5555555555555', '0345-5555555', 'Village Elder', TRUE);

-- ========================================
-- Views for Easy Reporting
-- ========================================

-- View: Full dispute details with complainant info
CREATE OR REPLACE VIEW `v_disputes_full` AS
SELECT 
  d.id,
  d.tracking_no,
  d.status,
  d.dispute_description,
  d.submitted_at,
  d.updated_at,
  d.resolved_at,
  p.full_name AS complainant_name,
  p.father_name AS complainant_father_name,
  p.cnic AS complainant_cnic,
  p.contact_no AS complainant_contact,
  p.village_id,
  d.admin_remarks,
  COUNT(DISTINCT djm.id) AS jirga_members_count,
  COUNT(DISTINCT jh.id) AS hearings_count,
  COUNT(DISTINCT dd.id) AS decisions_count
FROM disputes d
LEFT JOIN persons p ON d.person_id = p.id
LEFT JOIN dispute_jirga_members djm ON d.id = djm.dispute_id
LEFT JOIN jirga_hearings jh ON d.id = jh.dispute_id
LEFT JOIN dispute_decisions dd ON d.id = dd.dispute_id
GROUP BY d.id;

-- View: Upcoming hearings
CREATE OR REPLACE VIEW `v_upcoming_hearings` AS
SELECT 
  jh.id AS hearing_id,
  jh.hearing_date,
  jh.hearing_time,
  jh.venue,
  jh.status AS hearing_status,
  d.id AS dispute_id,
  d.tracking_no,
  d.status AS dispute_status,
  p.full_name AS complainant_name,
  p.cnic AS complainant_cnic,
  COUNT(DISTINCT djm.id) AS panel_members_count
FROM jirga_hearings jh
INNER JOIN disputes d ON jh.dispute_id = d.id
INNER JOIN persons p ON d.person_id = p.id
LEFT JOIN dispute_jirga_members djm ON d.id = djm.dispute_id
WHERE jh.status = 'Scheduled' AND jh.hearing_date >= CURDATE()
GROUP BY jh.id
ORDER BY jh.hearing_date ASC, jh.hearing_time ASC;

-- ========================================
-- End of Schema
-- ========================================

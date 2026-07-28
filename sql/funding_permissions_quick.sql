-- Quick Permissions Setup for Community Funding Module
-- Run this in phpMyAdmin or MySQL command line

-- Insert funding permissions into permissions table
INSERT INTO permissions (name, display_name, module, action, description) VALUES
('funding.admin', 'Funding Administration', 'funding', 'admin', 'Full access to community funding administration'),
('funding.view', 'View Funding', 'funding', 'view', 'Can view funding contributions'),
('funding.approve', 'Approve Funding', 'funding', 'approve', 'Can approve funding contributions'),
('funding.reject', 'Reject Funding', 'funding', 'reject', 'Can reject funding contributions'),
('funding.reports', 'Funding Reports', 'funding', 'reports', 'Can view and export funding reports')
ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);

-- Verify permissions were created
SELECT * FROM permissions WHERE module = 'funding';

-- Move IP tracking from youth_convention_registrations to user_logs
-- This ensures all IP tracking is centralized in one table
-- Run this to clean up the youth_convention_registrations table

-- Remove IP tracking columns (if they exist)
ALTER TABLE `youth_convention_registrations` 
DROP COLUMN IF EXISTS `ip_address`,
DROP COLUMN IF EXISTS `created_by_user_agent`,
DROP COLUMN IF EXISTS `approved_by_ip`;

-- Note: IP addresses and user agents are now logged in the user_logs table
-- All registration and approval activities are tracked there with full details

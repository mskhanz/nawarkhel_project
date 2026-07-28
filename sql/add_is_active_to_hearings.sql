-- Add is_active field to jirga_hearings table
-- This allows tracking of reschedules while maintaining history

ALTER TABLE `jirga_hearings` 
ADD COLUMN `is_active` BOOLEAN DEFAULT TRUE COMMENT 'TRUE for current schedule, FALSE for old/rescheduled' 
AFTER `status`;

-- Update existing records to be active
UPDATE `jirga_hearings` SET `is_active` = TRUE WHERE `is_active` IS NULL;

-- Add index for performance
ALTER TABLE `jirga_hearings` ADD INDEX `idx_is_active` (`is_active`);

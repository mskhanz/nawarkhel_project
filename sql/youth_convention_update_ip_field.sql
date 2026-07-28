-- Update field name from created_by_ip to ip_address
-- Run this to update the existing table

ALTER TABLE `youth_convention_registrations` 
CHANGE COLUMN `created_by_ip` `ip_address` VARCHAR(45) DEFAULT NULL;

-- Note: approved_by_ip remains unchanged as it tracks admin IP

-- Add submission type fields to general_funding table
-- Run this to add support for "self" or "on behalf of" submissions

ALTER TABLE `general_funding`
ADD COLUMN `submission_type` ENUM('self', 'on_behalf') DEFAULT 'self' AFTER `person_id`,
ADD COLUMN `submitter_name` VARCHAR(255) DEFAULT NULL AFTER `submission_type`,
ADD COLUMN `submitter_contact` VARCHAR(20) DEFAULT NULL AFTER `submitter_name`;

-- Add index for faster filtering
CREATE INDEX idx_submission_type ON general_funding(submission_type);

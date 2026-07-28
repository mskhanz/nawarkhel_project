-- Youth Convention Registration Schema
-- Run this SQL to create the necessary table

CREATE TABLE IF NOT EXISTS `youth_convention_registrations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `person_id` INT(11) NOT NULL,
  `payment_proof` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending Approval', 'Approved', 'Rejected') DEFAULT 'Pending Approval',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `approved_by` INT(11) DEFAULT NULL,
  `approved_at` TIMESTAMP NULL DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `person_id` (`person_id`),
  KEY `status` (`status`),
  KEY `approved_by` (`approved_by`),
  FOREIGN KEY (`person_id`) REFERENCES `persons`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add index for faster lookups
CREATE INDEX idx_person_status ON youth_convention_registrations(person_id, status);

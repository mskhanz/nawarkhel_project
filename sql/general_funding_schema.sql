-- General Funding Module Schema
-- Run this SQL to create the necessary table for general funding system

CREATE TABLE IF NOT EXISTS `general_funding` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `person_id` INT(11) NOT NULL,
  `funding_purpose` ENUM('Medical Camp', 'Masjid', 'Cleanliness Drive', 'Ramzan Package', 'Zakat') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('Bank of Khyber', 'EasyPaisa') NOT NULL,
  `transaction_reference` VARCHAR(255) DEFAULT NULL,
  `payment_proof` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `approved_by` INT(11) DEFAULT NULL,
  `approved_at` TIMESTAMP NULL DEFAULT NULL,
  `remarks` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `person_id` (`person_id`),
  KEY `funding_purpose` (`funding_purpose`),
  KEY `status` (`status`),
  KEY `payment_method` (`payment_method`),
  KEY `approved_by` (`approved_by`),
  FOREIGN KEY (`person_id`) REFERENCES `persons`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add composite index for faster lookups
CREATE INDEX idx_person_status_purpose ON general_funding(person_id, status, funding_purpose);
CREATE INDEX idx_created_at ON general_funding(created_at DESC);

-- Optional: If you want to track total funding per person
-- You can use this view:
CREATE OR REPLACE VIEW funding_summary AS
SELECT 
    p.id AS person_id,
    p.full_name,
    p.cnic,
    f.funding_purpose,
    COUNT(*) AS total_contributions,
    SUM(f.amount) AS total_amount,
    SUM(CASE WHEN f.status = 'Approved' THEN f.amount ELSE 0 END) AS approved_amount,
    SUM(CASE WHEN f.status = 'Pending' THEN f.amount ELSE 0 END) AS pending_amount
FROM persons p
INNER JOIN general_funding f ON p.id = f.person_id
GROUP BY p.id, f.funding_purpose;

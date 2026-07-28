-- SQL to create opd_patients table
-- Run this in your MySQL database

CREATE TABLE IF NOT EXISTS `opd_patients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_number` VARCHAR(32) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `father_husband_name` VARCHAR(255) DEFAULT NULL,
  `age` INT UNSIGNED DEFAULT NULL,
  `cnic` VARCHAR(20) DEFAULT NULL,
  `cnic_image` VARCHAR(255) DEFAULT NULL,
  `patient_image` VARCHAR(255) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_patient_number` (`patient_number`),
  INDEX `idx_created_at` (`created_at`),
  INDEX `idx_cnic` (`cnic`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

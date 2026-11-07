USE `gndec_portal`;

CREATE TABLE IF NOT EXISTS `professional_bodies` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `uid` VARCHAR(100) NOT NULL,
    `org_name` VARCHAR(255) NOT NULL,
    `membership_type` VARCHAR(50) NOT NULL,
    `membership_no` VARCHAR(100) NOT NULL,
    `membership_date` DATE NOT NULL,
    `document_file` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
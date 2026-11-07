USE `gndec_portal`;

CREATE TABLE IF NOT EXISTS `awards_honors` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `uid` VARCHAR(100) NOT NULL,
    `award_name` VARCHAR(255) NOT NULL,
    `award_level` VARCHAR(50) NOT NULL,
    `awarding_agency` VARCHAR(255) NOT NULL,
    `award_date` DATE NOT NULL,
    `description` TEXT DEFAULT NULL,
    `document_file` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
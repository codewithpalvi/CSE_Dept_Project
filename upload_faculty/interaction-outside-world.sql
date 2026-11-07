USE `gndec_portal`;

CREATE TABLE IF NOT EXISTS `interaction_outside_world` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `uid` VARCHAR(100) NOT NULL,
    `faculty_name` VARCHAR(255) NOT NULL,
    `interaction_type` VARCHAR(50) NOT NULL,
    `entity_name` VARCHAR(255) NOT NULL,
    `year` INT NOT NULL,
    `document_file` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
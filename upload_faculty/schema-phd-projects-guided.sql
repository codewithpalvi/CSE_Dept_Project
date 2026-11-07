USE `gndec_portal`;

-- 1. Create table structure if not present
CREATE TABLE IF NOT EXISTS `phd_projects_guided` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `uid` VARCHAR(50) NOT NULL,
    `project_name` VARCHAR(255) NOT NULL,
    `research_title` VARCHAR(255) NOT NULL,
    `semester` ENUM('Jan-Jun', 'Jul-Dec') NOT NULL,
    `academic_year` VARCHAR(20) NOT NULL DEFAULT '2025-26',
    `university` VARCHAR(255) NOT NULL,
    `class_section` VARCHAR(100) NOT NULL,
    `student_name` TEXT NOT NULL COMMENT 'Format: Rahul Singh(2435107), Ananya Patel(2435106)',
    `co_supervisor` VARCHAR(150) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_phd_uid` (`uid`),
    INDEX `idx_phd_year` (`academic_year`),
    INDEX `idx_phd_semester` (`semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Modify existing column to TEXT if it was VARCHAR
ALTER TABLE `phd_projects_guided`
    MODIFY COLUMN `student_name` TEXT NOT NULL;
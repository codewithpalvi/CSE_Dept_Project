USE `gndec_portal`;

-- 1. Create table from scratch (if not already existing)
CREATE TABLE IF NOT EXISTS `btech_projects_guided` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `uid` VARCHAR(50) NOT NULL,
    `project_name` VARCHAR(255) NOT NULL,
    `project_type` ENUM('Major', 'Minor') NOT NULL,
    `semester` ENUM('Jan-Jun', 'Jul-Dec') NOT NULL,
    `academic_year` VARCHAR(20) NOT NULL DEFAULT '2025-26',
    `class_section` VARCHAR(100) NOT NULL,
    `student_name` TEXT NOT NULL COMMENT 'Format: Rahul Singh(2435107), Ananya Patel(2435106)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_btech_uid` (`uid`),
    INDEX `idx_btech_year` (`academic_year`),
    INDEX `idx_btech_semester` (`semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Migration script (if your existing table needs alignment)
-- Ensure academic_year exists
ALTER TABLE `btech_projects_guided` 
    ADD COLUMN IF NOT EXISTS `academic_year` VARCHAR(20) NOT NULL DEFAULT '2025-26' AFTER `semester`;

-- Modify student_name to TEXT to ensure long lists of students with roll numbers fit safely
ALTER TABLE `btech_projects_guided` 
    MODIFY COLUMN `student_name` TEXT NOT NULL;

-- Standardize semester ENUM/VARCHAR for Jan-Jun and Jul-Dec
ALTER TABLE `btech_projects_guided` 
    MODIFY COLUMN `semester` VARCHAR(20) NOT NULL;
USE `gndec_portal`;

-- Ensure all course-specific columns exist
ALTER TABLE `faculty_workload`
    ADD COLUMN `course1_code` VARCHAR(50) DEFAULT NULL AFTER `academic_year`,
    ADD COLUMN `course1_title` VARCHAR(255) DEFAULT NULL AFTER `course1_code`,
    ADD COLUMN `course1_hours` DECIMAL(4,1) DEFAULT NULL AFTER `course1_title`,
    ADD COLUMN `course1_batch` VARCHAR(50) DEFAULT NULL AFTER `course1_hours`,
    ADD COLUMN `course1_result` VARCHAR(50) DEFAULT NULL AFTER `course1_batch`,

    ADD COLUMN `course2_code` VARCHAR(50) DEFAULT NULL AFTER `course1_result`,
    ADD COLUMN `course2_title` VARCHAR(255) DEFAULT NULL AFTER `course2_code`,
    ADD COLUMN `course2_hours` DECIMAL(4,1) DEFAULT NULL AFTER `course2_title`,
    ADD COLUMN `course2_batch` VARCHAR(50) DEFAULT NULL AFTER `course2_hours`,
    ADD COLUMN `course2_result` VARCHAR(50) DEFAULT NULL AFTER `course2_batch`,

    ADD COLUMN `course3_code` VARCHAR(50) DEFAULT NULL AFTER `course2_result`,
    ADD COLUMN `course3_title` VARCHAR(255) DEFAULT NULL AFTER `course3_code`,
    ADD COLUMN `course3_hours` DECIMAL(4,1) DEFAULT NULL AFTER `course3_title`,
    ADD COLUMN `course3_batch` VARCHAR(50) DEFAULT NULL AFTER `course3_hours`,
    ADD COLUMN `course3_result` VARCHAR(50) DEFAULT NULL AFTER `course3_batch`,

    ADD COLUMN `course4_code` VARCHAR(50) DEFAULT NULL AFTER `course3_result`,
    ADD COLUMN `course4_title` VARCHAR(255) DEFAULT NULL AFTER `course4_code`,
    ADD COLUMN `course4_hours` DECIMAL(4,1) DEFAULT NULL AFTER `course4_title`,
    ADD COLUMN `course4_batch` VARCHAR(50) DEFAULT NULL AFTER `course4_hours`,
    ADD COLUMN `course4_result` VARCHAR(50) DEFAULT NULL AFTER `course4_batch`;

-- Populate Course 1 with old data so legacy records remain intact[cite: 32]
UPDATE `faculty_workload` 
SET `course1_code`   = COALESCE(`course1_code`, `course_code`),
    `course1_title`  = COALESCE(`course1_title`, `course_title`),
    `course1_hours`  = COALESCE(`course1_hours`, `hours_per_week`),
    `course1_batch`  = COALESCE(`course1_batch`, `batch_section`),
    `course1_result` = COALESCE(`course1_result`, `result`)
WHERE `course1_code` IS NULL OR `course1_code` = '';
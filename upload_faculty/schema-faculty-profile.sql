USE `gndec_portal`;

-- Update faculty_profiles with new personal details & remove total_exp
ALTER TABLE `faculty_profiles`
    ADD COLUMN `mother_name` VARCHAR(150) DEFAULT NULL AFTER `last_name`,
    ADD COLUMN `father_name` VARCHAR(150) DEFAULT NULL AFTER `mother_name`,
    ADD COLUMN `marital_status` VARCHAR(50) DEFAULT NULL AFTER `father_name`,
    ADD COLUMN `gender` VARCHAR(20) DEFAULT NULL AFTER `marital_status`,
    ADD COLUMN `nationality` VARCHAR(100) DEFAULT 'Indian' AFTER `gender`,
    ADD COLUMN `category` VARCHAR(50) DEFAULT NULL AFTER `nationality`,
    ADD COLUMN `passport_number` VARCHAR(50) DEFAULT NULL AFTER `category`,
    ADD COLUMN `voter_card_no` VARCHAR(50) DEFAULT NULL AFTER `passport_number`,
    ADD COLUMN `punjabi_matric` VARCHAR(10) DEFAULT 'No' AFTER `voter_card_no`,
    ADD COLUMN `membership` TEXT DEFAULT NULL AFTER `punjabi_matric`,
    ADD COLUMN `additional_details` TEXT DEFAULT NULL AFTER `membership`,
    CHANGE COLUMN `present_address` `correspondence_address` TEXT DEFAULT NULL,
    DROP COLUMN `total_exp`;

-- Update faculty_qualifications to align with Examination structure
ALTER TABLE `faculty_qualifications`
    CHANGE COLUMN `degree` `examination` VARCHAR(100) NOT NULL,
    ADD COLUMN `institute_name` VARCHAR(255) NOT NULL AFTER `examination`,
    ADD COLUMN `percentage` VARCHAR(20) DEFAULT NULL AFTER `marks_cgpa`,
    ADD COLUMN `distinction` VARCHAR(10) DEFAULT 'No' AFTER `percentage`;
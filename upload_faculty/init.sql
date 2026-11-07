/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `awards_honors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `awards_honors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `award_name` varchar(255) NOT NULL,
  `award_level` varchar(50) NOT NULL,
  `awarding_agency` varchar(255) NOT NULL,
  `award_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `document_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `book_chapters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `book_chapters` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `book_title` varchar(255) NOT NULL,
  `chapter_title` varchar(255) NOT NULL,
  `authors` text DEFAULT NULL,
  `editor` varchar(255) DEFAULT NULL,
  `isbn` varchar(100) DEFAULT NULL,
  `chapter_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `book_published`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `book_published` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `book_title` varchar(255) NOT NULL,
  `published_year` int(11) NOT NULL,
  `book_no` varchar(100) DEFAULT NULL,
  `copyright_year` int(11) DEFAULT NULL,
  `no_of_chapters` int(11) DEFAULT NULL,
  `author` varchar(150) DEFAULT NULL,
  `co_authors` text DEFAULT NULL,
  `book_type` varchar(100) NOT NULL,
  `isbn` varchar(100) DEFAULT NULL,
  `languages` text DEFAULT NULL,
  `published_in` text DEFAULT NULL,
  `publisher` text DEFAULT NULL,
  `book_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `btech_projects_guided`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `btech_projects_guided` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `project_type` enum('Major','Minor') NOT NULL,
  `semester` varchar(20) NOT NULL,
  `academic_year` varchar(20) NOT NULL DEFAULT '2025-26',
  `class_section` varchar(50) NOT NULL,
  `student_name` text NOT NULL,
  `student_roll_no` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_btech_uid` (`uid`),
  KEY `idx_btech_sem` (`semester`),
  KEY `idx_btech_type` (`project_type`),
  KEY `idx_btech_year` (`academic_year`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `consultancy_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultancy_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `project_title` varchar(255) NOT NULL,
  `project_type` varchar(50) NOT NULL,
  `funding_agency` varchar(50) NOT NULL,
  `duration` int(11) NOT NULL,
  `client` varchar(255) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `commencement_year` int(11) NOT NULL,
  `completion_year` int(11) DEFAULT NULL,
  `status` varchar(50) NOT NULL,
  `your_role` varchar(100) NOT NULL,
  `co_consultants` text DEFAULT NULL,
  `sanction_letter` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `expert_talks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `expert_talks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `faculty_name` varchar(255) NOT NULL,
  `event_name` varchar(255) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `talk_date` date NOT NULL,
  `organization` varchar(255) NOT NULL,
  `document_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `faculty_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faculty_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `title` varchar(20) DEFAULT 'Prof.',
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `marital_status` varchar(50) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `nationality` varchar(100) DEFAULT 'Indian',
  `category` varchar(50) DEFAULT NULL,
  `passport_number` varchar(50) DEFAULT NULL,
  `voter_card_no` varchar(50) DEFAULT NULL,
  `punjabi_matric` varchar(10) DEFAULT 'No',
  `email` varchar(150) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `aadhar_number` varchar(20) DEFAULT NULL,
  `pan_number` varchar(20) DEFAULT NULL,
  `correspondence_address` text DEFAULT NULL,
  `permanent_address` text DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `membership` text DEFAULT NULL,
  `additional_details` text DEFAULT NULL,
  `vidwan_id` varchar(100) DEFAULT NULL,
  `orcid` varchar(50) DEFAULT NULL,
  `scopus_id` varchar(100) DEFAULT NULL,
  `researcher_id` varchar(100) DEFAULT NULL,
  `google_scholar` varchar(255) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `employee_no` varchar(100) DEFAULT NULL,
  `faculty_type` varchar(50) DEFAULT 'Teaching',
  `doj` date DEFAULT NULL,
  `relieving_date` date DEFAULT NULL,
  `teaching_exp` decimal(4,1) DEFAULT 0.0,
  `industrial_exp` decimal(4,1) DEFAULT 0.0,
  `faculty_serving` varchar(50) DEFAULT 'Serving',
  `last_promotion` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `current_designation` varchar(100) DEFAULT 'Assistant Professor',
  `total_exp` decimal(4,1) DEFAULT 0.0,
  `retirement_date` date DEFAULT NULL,
  `salary_pay` decimal(12,2) DEFAULT 0.00,
  `highest_qualification` varchar(100) DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `research_interest` text DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `phd_university` varchar(255) DEFAULT NULL,
  `phd_reg_year` int(11) DEFAULT NULL,
  `phd_supervisor` varchar(255) DEFAULT NULL,
  `phd_topic` text DEFAULT NULL,
  `phd_url` varchar(255) DEFAULT NULL,
  `phd_assessment_year` int(11) DEFAULT NULL,
  `phd_status` varchar(50) DEFAULT NULL,
  `phd_candidates_within` int(11) DEFAULT 0,
  `phd_candidates_outside` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `faculty_qualifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faculty_qualifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `examination` varchar(100) NOT NULL,
  `institute_name` varchar(255) NOT NULL,
  `specialization` varchar(255) NOT NULL,
  `university` varchar(255) NOT NULL,
  `graduation_year` int(11) NOT NULL,
  `marks_cgpa` varchar(50) DEFAULT NULL,
  `percentage` varchar(20) DEFAULT NULL,
  `distinction` varchar(10) DEFAULT 'No',
  `document_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_qual_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `faculty_workload`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faculty_workload` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `semester` varchar(20) NOT NULL,
  `academic_year` varchar(20) NOT NULL,
  `course1_code` varchar(50) DEFAULT NULL,
  `course1_title` varchar(255) DEFAULT NULL,
  `course1_hours` decimal(4,1) DEFAULT NULL,
  `course1_batch` varchar(50) DEFAULT NULL,
  `course1_result` varchar(50) DEFAULT NULL,
  `course2_code` varchar(50) DEFAULT NULL,
  `course2_title` varchar(255) DEFAULT NULL,
  `course2_hours` decimal(4,1) DEFAULT NULL,
  `course2_batch` varchar(50) DEFAULT NULL,
  `course2_result` varchar(50) DEFAULT NULL,
  `course3_code` varchar(50) DEFAULT NULL,
  `course3_title` varchar(255) DEFAULT NULL,
  `course3_hours` decimal(4,1) DEFAULT NULL,
  `course3_batch` varchar(50) DEFAULT NULL,
  `course3_result` varchar(50) DEFAULT NULL,
  `course4_code` varchar(50) DEFAULT NULL,
  `course4_title` varchar(255) DEFAULT NULL,
  `course4_hours` decimal(4,1) DEFAULT NULL,
  `course4_batch` varchar(50) DEFAULT NULL,
  `course4_result` varchar(50) DEFAULT NULL,
  `course_code` varchar(50) NOT NULL,
  `course_title` varchar(255) NOT NULL,
  `hours_per_week` decimal(4,1) NOT NULL,
  `batch_section` varchar(50) NOT NULL,
  `result` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_workload_uid` (`uid`),
  KEY `idx_workload_sem` (`semester`),
  KEY `idx_workload_year` (`academic_year`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fellowship_scholarship`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fellowship_scholarship` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `fellowship_for` varchar(255) NOT NULL,
  `awarded_by` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT 0.00,
  `type` varchar(50) NOT NULL,
  `document_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grants_fetched`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `grants_fetched` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `level` varchar(50) NOT NULL,
  `faculty_name` varchar(255) NOT NULL,
  `event_name` varchar(255) NOT NULL,
  `duration` int(11) NOT NULL,
  `funding_agency` varchar(255) NOT NULL,
  `document_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `interaction_outside_world`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `interaction_outside_world` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `faculty_name` varchar(255) NOT NULL,
  `interaction_type` varchar(50) NOT NULL,
  `entity_name` varchar(255) NOT NULL,
  `year` int(11) NOT NULL,
  `document_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `login_time` timestamp NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=451 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mtech_projects_guided`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mtech_projects_guided` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `research_title` varchar(255) NOT NULL,
  `semester` varchar(20) NOT NULL,
  `academic_year` varchar(20) NOT NULL DEFAULT '2025-26',
  `class_section` varchar(50) NOT NULL,
  `student_name` text NOT NULL,
  `student_roll_no` text DEFAULT NULL,
  `co_supervisor` varchar(150) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mtech_uid` (`uid`),
  KEY `idx_mtech_sem` (`semester`),
  KEY `idx_mtech_type` (`research_title`),
  KEY `idx_mtech_year` (`academic_year`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patent_innovation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `patent_innovation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `year` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `document_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `patent_innovations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `patent_innovations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `patent_no` varchar(100) DEFAULT NULL,
  `year` int(11) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Submitted',
  `abstract` text DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `phd_projects_guided`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phd_projects_guided` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `project_name` varchar(255) NOT NULL,
  `research_title` varchar(255) NOT NULL,
  `semester` varchar(20) NOT NULL,
  `academic_year` varchar(20) NOT NULL DEFAULT '2025-26',
  `university` varchar(255) NOT NULL DEFAULT '',
  `class_section` varchar(50) NOT NULL,
  `student_name` text NOT NULL,
  `student_roll_no` text DEFAULT NULL,
  `co_supervisor` varchar(150) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_phd_uid` (`uid`),
  KEY `idx_phd_sem` (`semester`),
  KEY `idx_phd_type` (`research_title`),
  KEY `idx_phd_year` (`academic_year`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `professional_bodies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `professional_bodies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `org_name` varchar(255) NOT NULL,
  `membership_type` varchar(50) NOT NULL,
  `membership_no` varchar(100) NOT NULL,
  `membership_date` date NOT NULL,
  `document_file` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `programs_attended`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `programs_attended` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `program_title` varchar(255) NOT NULL,
  `program_type` varchar(100) NOT NULL,
  `event_organizer` varchar(255) DEFAULT NULL,
  `venue` text DEFAULT NULL,
  `level` varchar(50) NOT NULL,
  `your_role` varchar(100) NOT NULL,
  `invited_deputed` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `document_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `programs_organized`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `programs_organized` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `program_title` varchar(255) NOT NULL,
  `program_type` varchar(100) NOT NULL,
  `event_organizer` varchar(255) DEFAULT NULL,
  `no_of_participants` int(11) DEFAULT NULL,
  `venue` text DEFAULT NULL,
  `duration_hours` int(11) DEFAULT 0,
  `duration_minutes` int(11) DEFAULT 0,
  `level` varchar(50) NOT NULL,
  `collaboration` text DEFAULT NULL,
  `your_role` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `sponsored_by` text NOT NULL,
  `document_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `remember_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `selector` varchar(24) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `selector` (`selector`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `research_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `research_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `project_title` varchar(255) NOT NULL,
  `role` varchar(100) NOT NULL,
  `team_members` text DEFAULT NULL,
  `status` varchar(50) NOT NULL,
  `collaboration` text DEFAULT NULL,
  `sanctioned_date` date NOT NULL,
  `amount_sanctioned` decimal(12,2) DEFAULT 0.00,
  `duration` int(11) DEFAULT NULL,
  `funding_agency` text DEFAULT NULL,
  `project_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `research_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `research_publications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `paper_title` varchar(255) NOT NULL,
  `pub_type` varchar(50) NOT NULL,
  `journal_title` varchar(255) NOT NULL,
  `level_status` varchar(50) NOT NULL,
  `authors` text DEFAULT NULL,
  `issn_isbn` varchar(100) DEFAULT NULL,
  `page_no` varchar(100) DEFAULT NULL,
  `published_url` text DEFAULT NULL,
  `h_index` varchar(50) DEFAULT NULL,
  `index_terms` text DEFAULT NULL,
  `i10_index` varchar(50) DEFAULT NULL,
  `volume_no` varchar(50) DEFAULT NULL,
  `scopus_sci` varchar(100) DEFAULT NULL,
  `issue_no` varchar(50) DEFAULT NULL,
  `snip` varchar(50) DEFAULT NULL,
  `doi` varchar(150) DEFAULT NULL,
  `sjr_index` varchar(50) DEFAULT NULL,
  `publication_year` int(11) DEFAULT NULL,
  `status` varchar(50) NOT NULL,
  `impact_factor` varchar(50) DEFAULT NULL,
  `publisher` text DEFAULT NULL,
  `conference_name` varchar(255) DEFAULT NULL,
  `awards_won` tinyint(1) DEFAULT 0,
  `event_organizer` varchar(255) DEFAULT NULL,
  `institutional_affiliation` tinyint(1) DEFAULT 0,
  `document_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`),
  KEY `idx_pub_type` (`pub_type`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sponsored_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sponsored_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `project_title` varchar(255) NOT NULL,
  `year_sanction` int(11) NOT NULL,
  `principal_investigator` varchar(150) NOT NULL,
  `co_investigator` text DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT 0.00,
  `status` varchar(20) NOT NULL,
  `duration` int(11) NOT NULL,
  `sponsoring_org` text DEFAULT NULL,
  `collaborating_org` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sanction_letter` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(100) NOT NULL,
  `uid_number` int(11) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `name` varchar(150) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'faculty',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uid` (`uid`),
  UNIQUE KEY `uid_number` (`uid_number`)
) ENGINE=InnoDB AUTO_INCREMENT=463 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
   
   -- Seed users (role lives in DB, not in LDAP)
   INSERT IGNORE INTO users (uid, uid_number, email, name, role) VALUES
   ('test', 9000, 'test@gndec.ac.in', 'Test User', 'admin'),
   ('jdoe', 9001, 'jdoe@gndec.ac.in', 'John Doe', 'faculty');
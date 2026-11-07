USE `gndec_portal`;

-- If you are recreating the table:
CREATE TABLE IF NOT EXISTS consultancy_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(100) NOT NULL,
    project_title VARCHAR(255) NOT NULL,
    project_type VARCHAR(50) NOT NULL,
    funding_agency VARCHAR(50) NOT NULL,
    duration INT NOT NULL,
    client VARCHAR(255) NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    commencement_year INT NOT NULL,
    completion_year INT NULL,
    status VARCHAR(50) NOT NULL,
    your_role VARCHAR(100) NOT NULL,
    co_consultants TEXT NULL,
    sanction_letter VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- OR if altering existing table:
ALTER TABLE consultancy_projects 
    DROP COLUMN project_code,
    CHANGE COLUMN revenue_earned amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN project_type VARCHAR(50) NOT NULL AFTER project_title,
    ADD COLUMN funding_agency VARCHAR(50) NOT NULL AFTER project_type,
    ADD COLUMN duration INT NOT NULL AFTER funding_agency;
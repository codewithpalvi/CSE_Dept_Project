-- ---------------------------------------------------------------
-- sponsored_projects table (updated to include description field)
-- ---------------------------------------------------------------

CREATE TABLE IF NOT EXISTS sponsored_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(100) NOT NULL,
    project_title VARCHAR(255) NOT NULL,
    year_sanction INT NOT NULL,
    principal_investigator VARCHAR(150) NOT NULL,
    co_investigator TEXT,
    amount DECIMAL(12,2) DEFAULT 0.00,
    status VARCHAR(20) NOT NULL,
    duration INT NOT NULL,
    sponsoring_org TEXT,
    collaborating_org TEXT,
    description TEXT,
    sanction_letter VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_uid (uid)
);

-- ---------------------------------------------------------------
-- If the table ALREADY EXISTS from before (created without the
-- description column), don't re-run the CREATE TABLE above — it
-- won't add the column since the table already exists. Instead
-- run this one-time migration:
-- ---------------------------------------------------------------

ALTER TABLE sponsored_projects ADD COLUMN description TEXT NULL AFTER collaborating_org;

SHOW TABLES;
DESCRIBE sponsored_projects;
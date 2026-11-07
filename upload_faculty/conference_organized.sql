USE gndec_portal;

CREATE TABLE IF NOT EXISTS programs_organized (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(100) NOT NULL,
    program_title VARCHAR(255) NOT NULL,
    program_type VARCHAR(100) NOT NULL,
    event_organizer VARCHAR(255) NULL,
    no_of_participants INT NULL,
    venue TEXT NULL,
    duration_hours INT DEFAULT 0,
    duration_minutes INT DEFAULT 0,
    level VARCHAR(50) NOT NULL,
    collaboration TEXT NULL,
    your_role VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    sponsored_by TEXT NOT NULL,
    document_file VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_uid (uid)
);
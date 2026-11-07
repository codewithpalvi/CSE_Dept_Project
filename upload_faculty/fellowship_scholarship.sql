USE gndec_portal;

CREATE TABLE IF NOT EXISTS fellowship_scholarship (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(100) NOT NULL,
    fellowship_for VARCHAR(255) NOT NULL,
    awarded_by TEXT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    amount DECIMAL(12,2) DEFAULT 0.00,
    type VARCHAR(50) NOT NULL,
    document_file VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_uid (uid)
);
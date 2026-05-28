-- Ballot Boxes table for strong room
CREATE TABLE IF NOT EXISTS ballot_boxes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    box_number VARCHAR(50) NOT NULL,
    status ENUM('secured','unsecured') DEFAULT 'secured',
    sealed_by VARCHAR(100),
    sealed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sensitive Documents table for strong room
CREATE TABLE IF NOT EXISTS sensitive_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doc_name VARCHAR(100) NOT NULL,
    status ENUM('secured','unsecured') DEFAULT 'secured',
    stored_by VARCHAR(100),
    stored_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Strong Room Access Logs
CREATE TABLE IF NOT EXISTS strong_room_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event VARCHAR(255) NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user VARCHAR(100) NOT NULL
);
-- Strong room table removed as requested
CREATE INDEX idx_users_matricNo ON users (matricNo);
CREATE INDEX idx_users_department ON users (department);
CREATE INDEX idx_votes_user_id ON votes (user_id);
CREATE INDEX idx_votes_candidate_id ON votes (candidate_id);
CREATE INDEX idx_candidates_position ON candidates (position);
CREATE DATABASE IF NOT EXISTS polling_system;
USE polling_system;


-- Table for imported students (only name, department, matricNo)
CREATE TABLE IF NOT EXISTS imported_students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department VARCHAR(100) NOT NULL,
    matricNo VARCHAR(50) NOT NULL,
    imported_by INT NOT NULL,
    import_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (imported_by) REFERENCES users(id)
);

-- Users table (enhanced)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    matricNo VARCHAR(50) NOT NULL,
    blockchain_address VARCHAR(100) NOT NULL,
    role ENUM('admin', 'student') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(64) DEFAULT NULL,
    phone VARCHAR(20) NULL,
    department VARCHAR(100) NULL,
    year_of_study INT NULL,
    profile_picture VARCHAR(255) NULL,
    last_login TIMESTAMP NULL,
    mfa_enabled TINYINT(1) DEFAULT 0,
    mfa_secret VARCHAR(32) NULL,
    preferred_language VARCHAR(10) DEFAULT 'en',
    is_active TINYINT(1) DEFAULT 1
);
ALTER TABLE candidates
    ADD COLUMN scope VARCHAR(20) NOT NULL DEFAULT 'SRC';

-- Ensure existing rows have a scope value
UPDATE candidates SET scope = 'SRC' WHERE scope IS NULL OR scope = '';

-- Add matricNo and blockchain_address columns to users table for existing databases
ALTER TABLE users ADD COLUMN IF NOT EXISTS matricNo VARCHAR(50) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS blockchain_address VARCHAR(100) NULL;

-- Add WebAuthn credential fields
ALTER TABLE users ADD COLUMN IF NOT EXISTS webauthn_credentials JSON NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS webauthn_enabled TINYINT(1) DEFAULT 0;

-- Create WebAuthn challenges table for verification
CREATE TABLE IF NOT EXISTS webauthn_challenges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    challenge VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    used TINYINT(1) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add unique constraint on matricNo for students
ALTER TABLE users ADD UNIQUE INDEX idx_matric_no (matricNo);

CREATE TABLE IF NOT EXISTS candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    position VARCHAR(100) NOT NULL,
    name1 VARCHAR(100) NOT NULL,
    picture1 VARCHAR(255) NOT NULL,
    department VARCHAR(100) NOT NULL,
    position_on_ballot VARCHAR(50) NOT NULL,
    matricNo VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    manifesto TEXT NULL,
    year_of_study INT NULL,
    gpa DECIMAL(3,2) NULL,
    experience TEXT NULL,
    social_media JSON NULL,
    vote_count INT DEFAULT 0
    , verified TINYINT(1) DEFAULT 0
);

-- Votes table (enhanced)
CREATE TABLE IF NOT EXISTS votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    candidate_id INT NOT NULL,
    election_id INT NULL,
    position_id INT NULL,
    tx_hash VARCHAR(100) NOT NULL,
    block_number INT NULL,
    gas_used INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id)
);

-- Enforce one-vote-per-position: cache candidate position at vote time
ALTER TABLE votes ADD COLUMN IF NOT EXISTS position_cached VARCHAR(100) NULL;
-- Unique constraint to ensure a user cannot vote more than once per position
ALTER TABLE votes ADD UNIQUE INDEX IF NOT EXISTS ux_votes_user_position (user_id, position_cached);

-- Elections table to manage voting windows
CREATE TABLE IF NOT EXISTS elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_type ENUM('SRC', 'DEPARTMENT') NOT NULL DEFAULT 'SRC',
    department VARCHAR(100) NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_verified TINYINT(1) DEFAULT 0
);


-- Audit Trail table (new)
CREATE TABLE IF NOT EXISTS audit_trail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50) NULL,
    record_id INT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Notifications table (new)
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    is_global TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- File uploads table (new)
CREATE TABLE IF NOT EXISTS file_uploads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    scan_result VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Settings table (new)

-- Add missing columns to elections table
ALTER TABLE elections 
ADD COLUMN status ENUM('active', 'closed', 'pending') DEFAULT 'pending',
ADD COLUMN results_published TINYINT(1) DEFAULT 0;

-- Language translations table (new)
CREATE TABLE IF NOT EXISTS translations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    language_code VARCHAR(10) NOT NULL,
    translation_key VARCHAR(200) NOT NULL,
    translation_value TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_translation (language_code, translation_key)
);

-- Email logs table for notification tracking
CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    type VARCHAR(50) NOT NULL,
    success TINYINT(1) DEFAULT 1,
    error_message TEXT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recipient (recipient),
    INDEX idx_type (type),
    INDEX idx_sent_at (sent_at)
);

-- MFA tokens table (new)
CREATE TABLE IF NOT EXISTS mfa_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(10) NOT NULL,
    type ENUM('sms', 'email', 'app') DEFAULT 'email',
    expires_at TIMESTAMP NOT NULL,
    is_used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS election_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    position VARCHAR(100) NOT NULL,
    winner_candidate_id INT NOT NULL,
    winner_name VARCHAR(100) NOT NULL,
    winner_department VARCHAR(100) NULL,
    winner_position_on_ballot VARCHAR(50) NULL,
    vote_count INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
);
CREATE INDEX idx_results_election ON election_results (election_id);

-- Historical results table (for admin historical results page)
CREATE TABLE IF NOT EXISTS historical_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_name VARCHAR(255) NOT NULL,
    date DATE NOT NULL,
    position VARCHAR(255) NOT NULL,
    winner VARCHAR(255) NOT NULL,
    votes INT NOT NULL
);


-- Insert default data
INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('site_name', 'TTU Student Elections', 'string', 'Name of the voting system', 1),
('site_description', 'Tamale Technical University Student Elections System', 'string', 'Description of the voting system', 1),
('default_language', 'en', 'string', 'Default system language', 1),
('max_file_size', '5242880', 'integer', 'Maximum file upload size in bytes (5MB)', 0),
('allowed_file_types', '["jpg", "jpeg", "png", "pdf"]', 'json', 'Allowed file extensions', 0),
('mfa_required', 'false', 'boolean', 'Whether MFA is required for all users', 0),
('election_auto_start', 'false', 'boolean', 'Whether elections start automatically', 0),
('results_public', 'true', 'boolean', 'Whether results are publicly visible', 1);

-- Insert default translations (English)
INSERT IGNORE INTO translations (language_code, translation_key, translation_value) VALUES
('en', 'welcome', 'Welcome'),
('en', 'login', 'Login'),
('en', 'logout', 'Logout'),
('en', 'register', 'Register'),
('en', 'vote', 'Vote'),
('en', 'candidates', 'Candidates'),
('en', 'results', 'Results'),
('en', 'admin_panel', 'Admin Panel'),
('en', 'profile', 'Profile'),
('en', 'settings', 'Settings'),
('en', 'notifications', 'Notifications'),
('en', 'election_title', 'Student Elections'),
('en', 'cast_vote', 'Cast Vote'),
('en', 'view_results', 'View Results'),
('en', 'manage_candidates', 'Manage Candidates'),
('en', 'manage_elections', 'Manage Elections'),
('en', 'audit_trail', 'Audit Trail'),
('en', 'vote_history', 'Vote History');

-- Insert default admin user (password: admin123)
INSERT IGNORE INTO users (name, email, password, role, is_verified, matricNo, blockchain_address) 
VALUES ('System Admin', 'admin@ttu.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 'ADMIN001', '0x0000000000000000000000000000000000000000');

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);
CREATE INDEX IF NOT EXISTS idx_candidates_position ON candidates(position);
CREATE INDEX IF NOT EXISTS idx_votes_user_id ON votes(user_id);
CREATE INDEX IF NOT EXISTS idx_votes_candidate_id ON votes(candidate_id);
CREATE INDEX IF NOT EXISTS idx_audit_trail_user_id ON audit_trail(user_id);
CREATE INDEX IF NOT EXISTS idx_audit_trail_created_at ON audit_trail(created_at);
CREATE INDEX IF NOT EXISTS idx_notifications_user_id ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_is_read ON notifications(is_read); 

CREATE INDEX idx_elections_active ON elections (is_active); 
-- Complete Database Schema for Online Polling System
-- Created: 2024-03-11

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS polling_system;
USE polling_system;

-- Users table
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
    is_active TINYINT(1) DEFAULT 1,
    webauthn_credentials JSON NULL,
    webauthn_enabled TINYINT(1) DEFAULT 0,
    UNIQUE KEY uk_matric_no (matricNo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WebAuthn challenges table for verification
CREATE TABLE IF NOT EXISTS webauthn_challenges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    challenge VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    used TINYINT(1) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Candidates table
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
    vote_count INT DEFAULT 0,
    verified TINYINT(1) DEFAULT 0,
    scope VARCHAR(20) NOT NULL DEFAULT 'SRC',
    blockchain_id INT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_by INT NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Elections table
CREATE TABLE IF NOT EXISTS elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_type ENUM('SRC', 'DEPARTMENT') NOT NULL DEFAULT 'SRC',
    department VARCHAR(100) NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_verified TINYINT(1) DEFAULT 0,
    status ENUM('draft', 'scheduled', 'active', 'completed', 'published') DEFAULT 'draft',
    published_at DATETIME NULL,
    created_by INT NULL,
    description TEXT NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Votes table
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
    position_cached VARCHAR(100) NULL,
    verified TINYINT(1) DEFAULT 0,
    verification_notes TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE SET NULL,
    UNIQUE KEY uk_votes_user_position (user_id, position_cached)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Result Publications table
CREATE TABLE IF NOT EXISTS result_publications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(64) NOT NULL,
    published_by INT NOT NULL,
    published_at DATETIME NOT NULL,
    email_sent_count INT DEFAULT 0,
    email_failed_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT NULL,
    FOREIGN KEY (published_by) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uk_publication_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Trail table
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
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications table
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
    action_url VARCHAR(255) NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- File uploads table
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
    notes TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT NULL,
    setting_type ENUM('string', 'integer', 'boolean', 'json', 'text') NOT NULL,
    description TEXT NULL,
    is_public TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    UNIQUE KEY uk_setting_key (setting_key),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes for better performance
CREATE INDEX idx_candidates_position ON candidates (position);
CREATE INDEX idx_candidates_department ON candidates (department);
CREATE INDEX idx_candidates_scope ON candidates (scope);
CREATE INDEX idx_votes_user_id ON votes (user_id);
CREATE INDEX idx_votes_candidate_id ON votes (candidate_id);
CREATE INDEX idx_votes_election_id ON votes (election_id);
CREATE INDEX idx_votes_created_at ON votes (created_at);
CREATE INDEX idx_elections_status ON elections (status);
CREATE INDEX idx_elections_type ON elections (election_type);
CREATE INDEX idx_elections_department ON elections (department);
CREATE INDEX idx_result_publications_token ON result_publications (token);
CREATE INDEX idx_result_publications_published_at ON result_publications (published_at);

-- Insert default settings
INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, description, is_public) VALUES
('site_name', 'Online Polling System', 'string', 'The name of the polling system', 1),
('site_description', 'A secure online voting platform', 'string', 'Description of the polling system', 1),
('admin_email', 'admin@example.com', 'string', 'Administrator email address', 0),
('items_per_page', '10', 'integer', 'Number of items to show per page', 1),
('allow_registration', 'true', 'boolean', 'Whether new user registration is allowed', 1),
('require_email_verification', 'true', 'boolean', 'Whether email verification is required', 1),
('default_user_role', 'student', 'string', 'Default role for new users', 0),
('maintenance_mode', 'false', 'boolean', 'Whether the system is in maintenance mode', 1),
('maintenance_message', 'System is under maintenance. Please check back later.', 'string', 'Message to show during maintenance', 1),
('allowed_file_types', '["jpg", "jpeg", "png", "pdf"]', 'json', 'Allowed file extensions', 0),
('mfa_required', 'false', 'boolean', 'Whether MFA is required for all users', 0),
('election_auto_start', 'false', 'boolean', 'Whether elections start automatically', 0),
('results_public', 'true', 'boolean', 'Whether results are publicly visible', 1),
('max_upload_size', '5242880', 'integer', 'Maximum file upload size in bytes (5MB)', 1),
('session_timeout', '1800', 'integer', 'Session timeout in seconds (30 minutes)', 1),
('password_reset_expiry', '3600', 'integer', 'Password reset token expiry in seconds (1 hour)', 0),
('email_verification_expiry', '86400', 'integer', 'Email verification token expiry in seconds (24 hours)', 0);

-- Create a view for election results
CREATE OR REPLACE VIEW vw_election_results AS
SELECT 
    e.id AS election_id,
    e.election_type,
    e.department,
    e.status AS election_status,
    c.id AS candidate_id,
    c.name1 AS candidate_name,
    c.position,
    c.department AS candidate_department,
    COUNT(v.id) AS vote_count,
    (SELECT COUNT(DISTINCT user_id) FROM votes WHERE election_id = e.id) AS total_voters
FROM 
    elections e
    LEFT JOIN candidates c ON 1=1  -- Cross join to get all candidates for all elections
    LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = e.id
WHERE 
    e.status = 'published'
GROUP BY 
    e.id, c.id, c.name1, c.position, c.department, e.election_type, e.department, e.status
ORDER BY 
    e.id, c.position, vote_count DESC;

-- Create a view for voter statistics
CREATE OR REPLACE VIEW vw_voter_statistics AS
SELECT 
    u.id AS user_id,
    u.name,
    u.matricNo,
    u.department,
    u.year_of_study,
    u.last_login,
    COUNT(DISTINCT v.election_id) AS elections_participated,
    COUNT(DISTINCT v.id) AS total_votes_cast,
    MAX(v.created_at) AS last_vote_date
FROM 
    users u
    LEFT JOIN votes v ON u.id = v.user_id
WHERE 
    u.role = 'student'
GROUP BY 
    u.id, u.name, u.matricNo, u.department, u.year_of_study, u.last_login;

-- Create a view for audit trail with user details
CREATE OR REPLACE VIEW vw_audit_trail AS
SELECT 
    a.*,
    u.name AS user_name,
    u.email AS user_email,
    u.role AS user_role
FROM 
    audit_trail a
    LEFT JOIN users u ON a.user_id = u.id
ORDER BY 
    a.created_at DESC;

-- Create a stored procedure for cleaning up old sessions
DELIMITER //
CREATE PROCEDURE sp_cleanup_old_sessions(IN days_old INT)
BEGIN
    -- Delete sessions older than specified days
    DELETE FROM user_sessions 
    WHERE last_activity < (NOW() - INTERVAL days_old DAY);
    
    -- Log the cleanup
    INSERT INTO audit_trail (action, table_name, notes, created_at)
    VALUES ('cleanup', 'user_sessions', CONCAT('Cleaned up sessions older than ', days_old, ' days'), NOW());
END //
DELIMITER ;

-- Create a stored procedure for getting election results
DELIMITER //
CREATE PROCEDURE sp_get_election_results(IN p_election_id INT)
BEGIN
    -- Get basic election info
    SELECT 
        e.id,
        e.election_type,
        e.department,
        e.starts_at,
        e.ends_at,
        e.status,
        e.published_at,
        (SELECT COUNT(DISTINCT user_id) FROM votes WHERE election_id = p_election_id) AS total_voters,
        (SELECT COUNT(*) FROM users WHERE role = 'student') AS total_eligible_voters
    FROM 
        elections e
    WHERE 
        e.id = p_election_id;
    
    -- Get results by position
    SELECT 
        c.position,
        c.id AS candidate_id,
        c.name1 AS candidate_name,
        c.department,
        COUNT(v.id) AS vote_count,
        ROUND((COUNT(v.id) / NULLIF((SELECT COUNT(DISTINCT user_id) FROM votes WHERE election_id = p_election_id), 0)) * 100, 2) AS percentage
    FROM 
        candidates c
        LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = p_election_id
    WHERE 
        c.id IN (SELECT DISTINCT candidate_id FROM votes WHERE election_id = p_election_id)
    GROUP BY 
        c.position, c.id, c.name1, c.department
    ORDER BY 
        c.position, vote_count DESC;
        
    -- Get voter turnout by department
    SELECT 
        u.department,
        COUNT(DISTINCT u.id) AS eligible_voters,
        COUNT(DISTINCT v.user_id) AS actual_voters,
        ROUND((COUNT(DISTINCT v.user_id) / NULLIF(COUNT(DISTINCT u.id), 0)) * 100, 2) AS turnout_percentage
    FROM 
        users u
        LEFT JOIN votes v ON u.id = v.user_id AND v.election_id = p_election_id
    WHERE 
        u.role = 'student'
    GROUP BY 
        u.department
    ORDER BY 
        turnout_percentage DESC;
END //
DELIMITER ;

-- Create a trigger to log user updates
DELIMITER //
CREATE TRIGGER trg_users_after_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    DECLARE changes JSON;
    
    -- Only log if there are actual changes
    IF (NEW.name != OLD.name OR 
        NEW.email != OLD.email OR 
        NEW.role != OLD.role OR 
        NEW.is_active != OLD.is_active) THEN
        
        SET changes = JSON_OBJECT(
            'name', JSON_OBJECT('old', OLD.name, 'new', NEW.name),
            'email', JSON_OBJECT('old', OLD.email, 'new', NEW.email),
            'role', JSON_OBJECT('old', OLD.role, 'new', NEW.role),
            'is_active', JSON_OBJECT('old', OLD.is_active, 'new', NEW.is_active)
        );
        
        INSERT INTO audit_trail (
            user_id, 
            action, 
            table_name, 
            record_id, 
            old_values, 
            new_values
        ) VALUES (
            NULLIF(@current_user_id, ''),  -- Set by application before update
            'update', 
            'users', 
            NEW.id, 
            NULL,  -- For brevity, not storing full old values
            changes
        );
    END IF;
END //
DELIMITER ;

-- Create a trigger to log candidate changes
DELIMITER //
CREATE TRIGGER trg_candidates_after_update
AFTER UPDATE ON candidates
FOR EACH ROW
BEGIN
    DECLARE changes JSON;
    
    -- Only log if there are actual changes
    IF (NEW.position != OLD.position OR 
        NEW.name1 != OLD.name1 OR 
        NEW.department != OLD.department OR 
        NEW.is_active != OLD.is_active) THEN
        
        SET changes = JSON_OBJECT(
            'position', JSON_OBJECT('old', OLD.position, 'new', NEW.position),
            'name1', JSON_OBJECT('old', OLD.name1, 'new', NEW.name1),
            'department', JSON_OBJECT('old', OLD.department, 'new', NEW.department),
            'is_active', JSON_OBJECT('old', OLD.is_active, 'new', NEW.is_active)
        );
        
        INSERT INTO audit_trail (
            user_id, 
            action, 
            table_name, 
            record_id, 
            old_values, 
            new_values
        ) VALUES (
            NULLIF(@current_user_id, ''),  -- Set by application before update
            'update', 
            'candidates', 
            NEW.id, 
            NULL,  -- For brevity, not storing full old values
            changes
        );
    END IF;
END //
DELIMITER ;

-- Create a function to check if a user can vote in an election
DELIMITER //
CREATE FUNCTION fn_can_user_vote(
    p_user_id INT,
    p_election_id INT
) 
RETURNS BOOLEAN
DETERMINISTIC
BEGIN
    DECLARE user_dept VARCHAR(100);
    DECLARE election_type VARCHAR(20);
    DECLARE election_dept VARCHAR(100);
    DECLARE has_voted BOOLEAN;
    
    -- Get user department
    SELECT department INTO user_dept FROM users WHERE id = p_user_id;
    
    -- Get election details
    SELECT e.election_type, e.department 
    INTO election_type, election_dept 
    FROM elections e 
    WHERE e.id = p_election_id AND e.status = 'active';
    
    -- Check if user has already voted in this election
    SELECT COUNT(*) > 0 INTO has_voted 
    FROM votes 
    WHERE user_id = p_user_id AND election_id = p_election_id;
    
    -- Check conditions
    RETURN (
        -- Election exists and is active
        election_type IS NOT NULL AND 
        -- User hasn't voted yet
        NOT has_voted AND
        -- Either it's an SRC election or user is in the same department
        (election_type = 'SRC' OR 
         (election_type = 'DEPARTMENT' AND user_dept = election_dept))
    );
END //
DELIMITER ;

-- Create a function to get the current active election for a department
DELIMITER //
CREATE FUNCTION fn_get_active_election(
    p_department VARCHAR(100)
) 
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE v_election_id INT;
    
    -- Try to find a department-specific election first
    SELECT id INTO v_election_id 
    FROM elections 
    WHERE status = 'active' 
      AND (election_type = 'DEPARTMENT' AND department = p_department)
    LIMIT 1;
    
    -- If no department election found, look for an SRC election
    IF v_election_id IS NULL THEN
        SELECT id INTO v_election_id 
        FROM elections 
        WHERE status = 'active' 
          AND election_type = 'SRC'
        LIMIT 1;
    END IF;
    
    RETURN v_election_id;
END //
DELIMITER ;

-- Create an event to automatically close expired elections
DELIMITER //
CREATE EVENT IF NOT EXISTS event_close_expired_elections
ON SCHEDULE EVERY 1 HOUR
DO
BEGIN
    -- Close elections that have ended
    UPDATE elections 
    SET status = 'completed', 
        updated_at = NOW() 
    WHERE status = 'active' 
      AND ends_at <= NOW();
      
    -- Log the event
    INSERT INTO audit_trail (action, table_name, notes, created_at)
    SELECT 
        'auto_close', 
        'elections', 
        CONCAT('Automatically closed election ID ', id, ' (', election_type, ')'),
        NOW()
    FROM elections 
    WHERE status = 'completed' 
      AND updated_at >= NOW() - INTERVAL 65 MINUTE;  -- Only log recently closed elections
END //
DELIMITER ;

-- Enable the event scheduler
SET GLOBAL event_scheduler = ON;

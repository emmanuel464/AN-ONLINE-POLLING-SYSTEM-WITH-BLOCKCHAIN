-- Create settings table for controlling results publication
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT INTO settings (setting_key, value, description) VALUES 
('results_published', '0', 'Whether election results should be visible to public (0=hidden, 1=visible)')
ON DUPLICATE KEY UPDATE value=value;

-- Create vote_history table to track all voting transactions
CREATE TABLE IF NOT EXISTS vote_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    candidate_id INT NOT NULL,
    contract_candidate_id INT NOT NULL,
    position VARCHAR(100) NOT NULL,
    candidate_name VARCHAR(255) NOT NULL,
    transaction_hash VARCHAR(66) NOT NULL,
    block_number BIGINT,
    gas_used BIGINT,
    gas_price BIGINT,
    election_id INT DEFAULT 1,
    vote_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'confirmed', 'failed') DEFAULT 'pending',
    error_message TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    INDEX idx_user_votes (user_id),
    INDEX idx_candidate_votes (candidate_id),
    INDEX idx_transaction (transaction_hash),
    INDEX idx_election (election_id)
);

-- Create admin_actions table to track admin activities
CREATE TABLE IF NOT EXISTS admin_actions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action_type ENUM('start_election', 'close_election', 'toggle_election', 'publish_results', 'unpublish_results') NOT NULL,
    description TEXT,
    transaction_hash VARCHAR(66) NULL,
    election_id INT NULL,
    action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_actions (admin_id),
    INDEX idx_action_type (action_type)
);

<?php
require_once 'db_connect.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "Creating missing tables...\n";
    
    // Create settings table
    $sql = "CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        value TEXT,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $conn->exec($sql);
    echo "✅ Settings table created\n";
    
    // Insert default settings
    $stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, value, description) VALUES (?, ?, ?)");
    $stmt->execute(['results_published', '0', 'Whether election results should be visible to public (0=hidden, 1=visible)']);
    echo "✅ Default settings inserted\n";
    
    // Create vote_history table
    $sql = "CREATE TABLE IF NOT EXISTS vote_history (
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
        INDEX idx_user_votes (user_id),
        INDEX idx_candidate_votes (candidate_id),
        INDEX idx_transaction (transaction_hash),
        INDEX idx_election (election_id)
    )";
    
    $conn->exec($sql);
    echo "✅ Vote history table created\n";
    
    // Create admin_actions table
    $sql = "CREATE TABLE IF NOT EXISTS admin_actions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        action_type ENUM('start_election', 'close_election', 'toggle_election', 'publish_results', 'unpublish_results') NOT NULL,
        description TEXT,
        transaction_hash VARCHAR(66) NULL,
        election_id INT NULL,
        action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_admin_actions (admin_id),
        INDEX idx_action_type (action_type)
    )";
    
    $conn->exec($sql);
    echo "✅ Admin actions table created\n";
    
    echo "\n🎉 All tables created successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>

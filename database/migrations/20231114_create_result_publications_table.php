<?php
/**
 * Creates the result_publications table for tracking result publications
 */

class CreateResultPublicationsTable {
    public function up($conn) {
        $sql = "
        CREATE TABLE IF NOT EXISTS result_publications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            token VARCHAR(64) NOT NULL UNIQUE,
            published_by INT NOT NULL,
            published_at DATETIME NOT NULL,
            email_sent_count INT DEFAULT 0,
            email_failed_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (published_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        
        -- Add index on token for faster lookups
        CREATE INDEX idx_result_publication_token ON result_publications(token);
        
        -- Add index on published_at for sorting
        CREATE INDEX idx_result_publication_date ON result_publications(published_at);
        ";
        
        $conn->exec($sql);
        
        // Check and add status column to elections table if it doesn't exist
        $checkStatus = $conn->query("SHOW COLUMNS FROM elections LIKE 'status'");
        if ($checkStatus->rowCount() === 0) {
            $conn->exec("ALTER TABLE elections ADD COLUMN status ENUM('draft', 'active', 'closed', 'published') DEFAULT 'draft' AFTER description");
        }
        
        // Check and add published_at column to elections table if it doesn't exist
        $checkPublishedAt = $conn->query("SHOW COLUMNS FROM elections LIKE 'published_at'");
        if ($checkPublishedAt->rowCount() === 0) {
            $conn->exec("ALTER TABLE elections ADD COLUMN published_at DATETIME NULL");
            // If we just added the column, update existing published elections
            $conn->exec("UPDATE elections SET published_at = NOW() WHERE status = 'published'");
        }
    }
    
    public function down($conn) {
        $sql = "DROP TABLE IF EXISTS result_publications";
        $conn->exec($sql);
    }
}

// Run the migration if this file is executed directly
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    require_once __DIR__ . '/../db_connect.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    $migration = new self();
    $migration->up($conn);
    
    echo "Migration completed successfully.\n";
}
?>

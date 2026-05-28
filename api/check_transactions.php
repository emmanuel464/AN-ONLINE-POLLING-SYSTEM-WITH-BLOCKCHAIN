<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$db = new Database();
$updated = false;

try {
    $conn = $db->getConnection();
    
    // Get votes with pending or missing transaction details
    $stmt = $conn->prepare("
        SELECT id, tx_hash, block_number 
        FROM votes 
        WHERE user_id = ? AND (tx_hash IS NULL OR block_number IS NULL)
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $pending_votes = $stmt->fetchAll();
    
    // For demo purposes, we'll simulate transaction confirmation
    // In a real implementation, you would query the blockchain network
    foreach ($pending_votes as $vote) {
        if (!$vote['tx_hash']) {
            // Generate a mock transaction hash
            $mock_tx_hash = '0x' . bin2hex(random_bytes(32));
            
            $update_stmt = $conn->prepare("
                UPDATE votes 
                SET tx_hash = ?, block_number = ? 
                WHERE id = ?
            ");
            $update_stmt->execute([
                $mock_tx_hash,
                rand(1000000, 9999999), // Mock block number
                $vote['id']
            ]);
            
            $updated = true;
            
            // Log the audit trail
            $db->logAudit($_SESSION['user_id'], 'transaction_confirmed', 'votes', $vote['id'], [
                'tx_hash' => $mock_tx_hash,
                'action' => 'Transaction hash updated'
            ]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'updated' => $updated,
        'pending_count' => count($pending_votes),
        'message' => $updated ? 'Transaction details updated' : 'No updates needed'
    ]);
    
} catch (Exception $e) {
    error_log("Check transactions error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to check transaction status'
    ]);
}
?>

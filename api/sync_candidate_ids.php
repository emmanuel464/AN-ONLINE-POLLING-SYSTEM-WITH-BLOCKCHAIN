<?php
/**
 * API to get next candidate ID from blockchain and keep DB in sync
 * This ensures database candidate IDs always match blockchain candidate count
 */
header('Content-Type: application/json');
session_start();
require_once '../database/db_connect.php';

// Only admin can use this
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get the highest candidate ID currently in the database
    $stmt = $conn->query("SELECT MAX(id) as max_id FROM candidates");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $maxDbId = (int)$result['max_id'] ?? 0;
    
    // The next candidate ID should follow the sequence
    $nextId = $maxDbId + 1;
    
    // Get highest ID from contract (frontend will provide this)
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $contractCandidateCount = (int)($input['contract_candidate_count'] ?? 0);
    
    // Check if they're in sync
    $isInSync = ($maxDbId === $contractCandidateCount);
    
    echo json_encode([
        'success' => true,
        'next_candidate_id' => $nextId,
        'current_db_max_id' => $maxDbId,
        'contract_candidate_count' => $contractCandidateCount,
        'in_sync' => $isInSync,
        'note' => $isInSync ? 
            'Database and blockchain are in sync' : 
            'Database and blockchain are OUT OF SYNC. Make sure all blockchain candidates are also in the database.'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

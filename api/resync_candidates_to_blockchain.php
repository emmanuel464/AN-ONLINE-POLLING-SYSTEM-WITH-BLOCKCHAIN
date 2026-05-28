<?php
/**
 * This endpoint helps resync candidate positions from database to blockchain
 * It's a utility for fixing candidates that were added with incorrect positions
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

// GET request returns info about candidates
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get all candidates from database
        $stmt = $conn->query("SELECT id, position, name1, picture1, department, position_on_ballot, active FROM candidates WHERE active = 1 ORDER BY position, id");
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by position
        $byPosition = [];
        $contractIds = [];
        $contractPositions = [];
        
        $currentId = 1;
        foreach ($candidates as $cand) {
            $pos = $cand['position'];
            if (!isset($byPosition[$pos])) {
                $byPosition[$pos] = [];
            }
            $byPosition[$pos][] = [
                'db_id' => $cand['id'],
                'contract_id' => $currentId,
                'name' => $cand['name1'],
                'position' => $pos,
                'position_on_ballot' => $cand['position_on_ballot']
            ];
            
            $contractIds[] = $currentId;
            $contractPositions[] = $pos;
            $currentId++;
        }
        
        echo json_encode([
            'success' => true,
            'total_candidates' => count($candidates),
            'by_position' => $byPosition,
            'contract_ids' => $contractIds,
            'contract_positions' => $contractPositions,
            'script' => 'Use POST request with contract_ids and contract_positions to update the blockchain'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// POST request executes the batch update on blockchain (must be called from browser with Web3)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'This endpoint must be called from browser console with Web3. Use GET first to see the data, then run the batchUpdatePositions from your browser console.'
    ]);
}
?>

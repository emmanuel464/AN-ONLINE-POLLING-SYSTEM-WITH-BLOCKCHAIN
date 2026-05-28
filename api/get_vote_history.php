<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

session_start();
require_once '../database/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'User not logged in']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $user_id = $_SESSION['user_id'];
    
    // Get user's vote history
    $stmt = $conn->prepare("
        SELECT 
            vh.*,
            c.picture1 as candidate_picture,
            c.department as candidate_department
        FROM vote_history vh
        LEFT JOIN candidates c ON vh.candidate_id = c.id
        WHERE vh.user_id = ?
        ORDER BY vh.vote_timestamp DESC
    ");
    
    $stmt->execute([$user_id]);
    $votes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the data
    $formatted_votes = [];
    foreach ($votes as $vote) {
        $formatted_votes[] = [
            'id' => (int)$vote['id'],
            'candidate_id' => (int)$vote['candidate_id'],
            'contract_candidate_id' => (int)$vote['contract_candidate_id'],
            'position' => $vote['position'],
            'candidate_name' => $vote['candidate_name'],
            'candidate_picture' => $vote['candidate_picture'],
            'candidate_department' => $vote['candidate_department'],
            'transaction_hash' => $vote['transaction_hash'],
            'block_number' => $vote['block_number'] ? (int)$vote['block_number'] : null,
            'gas_used' => $vote['gas_used'] ? (int)$vote['gas_used'] : null,
            'gas_price' => $vote['gas_price'] ? (int)$vote['gas_price'] : null,
            'election_id' => (int)$vote['election_id'],
            'vote_timestamp' => $vote['vote_timestamp'],
            'status' => $vote['status'],
            'error_message' => $vote['error_message']
        ];
    }
    
    // Get user info
    $userStmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'user' => [
            'name' => $user['name'],
            'email' => $user['email']
        ],
        'votes' => $formatted_votes,
        'total_votes' => count($formatted_votes)
    ]);
    
} catch (Exception $e) {
    error_log("Error getting vote history: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to get vote history: ' . $e->getMessage()
    ]);
}
?>

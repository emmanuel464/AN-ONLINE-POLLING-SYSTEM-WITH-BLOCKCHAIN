<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();
require_once '../database/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'User not logged in']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    $required_fields = ['candidate_id'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    $user_id      = $_SESSION['user_id'];
    $candidate_id = (int)$input['candidate_id'];
    $election_id  = isset($input['election_id']) ? (int)$input['election_id'] : null;
    $position     = isset($input['position']) ? trim($input['position']) : null;
    $tx_hash      = isset($input['transaction_hash']) ? trim($input['transaction_hash']) : null;

    // If we know the position, enforce one vote per position per user (named parameters only)
    if ($position !== null && $position !== '') {
        $dupStmt = $conn->prepare("SELECT 1
            FROM votes v
            JOIN candidates c ON c.id = v.candidate_id
            WHERE v.user_id = :user_id
              AND c.position = :position
              AND (:electionId IS NULL OR v.election_id = :electionId)
            LIMIT 1");
        $dupStmt->execute([
            ':user_id'    => $user_id,
            ':position'   => $position,
            ':electionId' => $election_id
        ]);
        if ($dupStmt->fetch()) {
            echo json_encode(['success' => true, 'message' => 'Vote already logged for this position']);
            exit;
        }
    }

    // Insert vote record into votes table with election_id and position_cached
    $stmt = $conn->prepare("INSERT INTO votes 
        (user_id, candidate_id, election_id, position_id, position_cached, tx_hash, created_at)
        VALUES (?, ?, ?, NULL, ?, ?, NOW())");

    $stmt->execute([
        $user_id,
        $candidate_id,
        $election_id,
        $position,
        $tx_hash
    ]);
    
    $vote_id = $conn->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Vote logged successfully',
        'vote_id' => $vote_id
    ]);
    
} catch (Exception $e) {
    error_log("Error logging vote: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to log vote: ' . $e->getMessage()
    ]);
}
?>

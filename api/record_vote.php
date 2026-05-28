<?php
session_start();
require_once '../database/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get JSON data
    $data = json_decode(file_get_contents('php://input'), true);
    $candidate_id = $data['candidate_id'] ?? null;
    $tx_hash = $data['tx_hash'] ?? null;
    
    if (!$candidate_id || !$tx_hash) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Enforce active election window
        $stmt = $conn->query("SELECT id, election_type, department, starts_at, ends_at FROM elections WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$election) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Voting is currently closed']);
            exit();
        }
        
        // Check time window
        $nowStmt = $conn->query("SELECT NOW() AS nowtime");
        $now = $nowStmt->fetch(PDO::FETCH_ASSOC)['nowtime'];
        if ($now < $election['starts_at'] || $now > $election['ends_at']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Voting window has expired']);
            exit();
        }
        
        // If departmental election, ensure user belongs to department
        if ($election['election_type'] === 'DEPARTMENT') {
            $userStmt = $conn->prepare("SELECT department FROM users WHERE id = ?");
            $userStmt->execute([$_SESSION['user_id']]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || strcasecmp($user['department'] ?? '', $election['department'] ?? '') !== 0) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'You are not eligible to vote in this departmental election']);
                exit();
            }
        }
        
        // Determine the position of the candidate being voted for
        $candStmt = $conn->prepare("SELECT position, department AS cand_department FROM candidates WHERE id = ?");
        $candStmt->execute([$candidate_id]);
        $candRow = $candStmt->fetch(PDO::FETCH_ASSOC);
        if (!$candRow) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid candidate']);
            exit();
        }

        $positionText = $candRow['position'];

        // If departmental election, ensure candidate department aligns with election department (defensive)
        if ($election['election_type'] === 'DEPARTMENT' && !empty($election['department'])) {
            if (strcasecmp($candRow['cand_department'] ?? '', $election['department']) !== 0) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Candidate not in this departmental election']);
                exit();
            }
        }

        // Check if user has already voted for this POSITION (not just any candidate)
        // We join through candidates to compare positions, in case legacy rows lack position_cached
        $dupStmt = $conn->prepare(
            "SELECT 1
             FROM votes v
             JOIN candidates c ON c.id = v.candidate_id
             WHERE v.user_id = ? AND c.position = ?
             LIMIT 1"
        );
        $dupStmt->execute([$_SESSION['user_id'], $positionText]);
        if ($dupStmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'You have already voted for this position']);
            exit();
        }
        
        // Record the vote (cache position and store election id)
        $ins = $conn->prepare("INSERT INTO votes (user_id, candidate_id, election_id, position_id, position_cached, tx_hash) VALUES (?, ?, ?, NULL, ?, ?)");
        $ins->execute([$_SESSION['user_id'], $candidate_id, (int)$election['id'], $positionText, $tx_hash]);
        
        echo json_encode(['success' => true, 'message' => 'Vote recorded successfully']);
    } catch (PDOException $e) {
        // Handle duplicate key (unique index on user_id+position_cached)
        if ((int)$e->errorInfo[1] === 1062) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'You have already voted for this position']);
            return;
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to record vote']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
} 
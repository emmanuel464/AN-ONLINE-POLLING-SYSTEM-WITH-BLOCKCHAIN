<?php
require_once '../database/db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['candidate_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Candidate ID required']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Update candidate with blockchain verification status
    $sql = "UPDATE candidates SET 
            blockchain_verified = 1, 
            verification_date = NOW()";
    
    // Add transaction hash if provided
    if (isset($data['transaction_hash'])) {
        $sql .= ", blockchain_tx_hash = ?";
        $params = [$data['transaction_hash'], $data['candidate_id']];
    } else {
        $params = [$data['candidate_id']];
    }
    
    $sql .= " WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Candidate verified for blockchain voting',
            'transaction_hash' => $data['transaction_hash'] ?? null
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Candidate not found']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

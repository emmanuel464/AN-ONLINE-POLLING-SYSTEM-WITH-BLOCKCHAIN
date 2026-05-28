<?php
require_once '../database/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Candidate ID required']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

try {
    // Check if picture1 is provided, if not, don't update it
    if (isset($data['picture1'])) {
        $stmt = $conn->prepare("UPDATE candidates SET position=?, name1=?, picture1=?, department=?, ballotNo=?, matricNo=? WHERE id=?");
        $stmt->execute([
            $data['position'],
            $data['name1'],
            $data['picture1'],
            $data['department'],
            $data['ballotNo'],
            $data['matricNo'],
            $data['id']
        ]);
    } else {
        $stmt = $conn->prepare("UPDATE candidates SET position=?, name1=?, department=?, ballotNo=?, matricNo=? WHERE id=?");
        $stmt->execute([
            $data['position'],
            $data['name1'],
            $data['department'],
            $data['ballotNo'],
            $data['matricNo'],
            $data['id']
        ]);
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Candidate updated successfully',
        'blockchain_tx' => $data['blockchain_tx'] ?? null
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update candidate: ' . $e->getMessage()]);
}

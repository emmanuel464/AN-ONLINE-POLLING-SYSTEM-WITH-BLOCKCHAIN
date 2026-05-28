<?php
require_once '../database/db_connect.php';
header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

try {
    // Check election status - use latest published election, otherwise latest any
    $electionId = null;
    $electionActive = false;
    $electionStatus = 'unknown';
    
    $statusStmt = $conn->query("SELECT id, status, is_active FROM elections WHERE results_published = 1 ORDER BY id DESC LIMIT 1");
    $election = $statusStmt ? $statusStmt->fetch(PDO::FETCH_ASSOC) : false;
    if (!$election) {
        $statusStmt = $conn->query("SELECT id, status, is_active FROM elections ORDER BY id DESC LIMIT 1");
        $election = $statusStmt ? $statusStmt->fetch(PDO::FETCH_ASSOC) : false;
    }
    
    if ($election) {
        $electionId = (int)$election['id'];
        $electionStatus = $election['status'] ?? 'unknown';
        // Election is active ONLY if BOTH is_active = 1 AND status = 'active'
        $electionActive = ($election['is_active'] == 1 && $election['status'] === 'active');
    }
    
    // Get turnout data by department for this election only
    $turnout = [];
    if ($electionId) {
        $stmt = $conn->prepare("SELECT u.department, COUNT(*) AS votes
            FROM votes v
            JOIN users u ON v.user_id = u.id
            WHERE v.election_id = :electionId
            GROUP BY u.department
            ORDER BY u.department");
        $stmt->execute([':electionId' => $electionId]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $turnout[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'election_active' => $electionActive,
        'election_status' => $electionStatus,
        'turnout' => $turnout,
        'timestamp' => time()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch turnout data: ' . $e->getMessage()
    ]);
}


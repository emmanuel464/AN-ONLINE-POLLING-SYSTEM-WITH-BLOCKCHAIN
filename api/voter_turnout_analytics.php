<?php
require_once '../database/db_connect.php';
header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

try {
    // Check election status - get most recent election
    $statusStmt = $conn->query("SELECT status, is_active FROM elections ORDER BY id DESC LIMIT 1");
    $election = $statusStmt->fetch(PDO::FETCH_ASSOC);
    $electionActive = false;
    $electionStatus = 'unknown';
    
    if ($election) {
        $electionStatus = $election['status'] ?? 'unknown';
        // Election is active ONLY if BOTH is_active = 1 AND status = 'active'
        $electionActive = ($election['is_active'] == 1 && $election['status'] === 'active');
    }
    
    // Get analytics by department
    $stmt = $conn->query("SELECT users.department, COUNT(*) as votes FROM votes JOIN users ON votes.user_id = users.id GROUP BY users.department");
    $analytics = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'election_active' => $electionActive,
        'election_status' => $electionStatus,
        'analytics' => $analytics,
        'timestamp' => time()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch analytics: ' . $e->getMessage()
    ]);
}

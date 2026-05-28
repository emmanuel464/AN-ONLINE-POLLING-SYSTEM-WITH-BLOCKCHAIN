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
    
    // Get total registered voters (students)
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
    $totalVoters = (int)$stmt->fetchColumn();
    
    // Get total votes cast
    $stmt2 = $conn->query("SELECT COUNT(DISTINCT user_id) FROM votes");
    $totalVotes = (int)$stmt2->fetchColumn();
    
    // Calculate turnout percentage
    $turnoutPercent = $totalVoters > 0 ? round(($totalVotes / $totalVoters) * 100, 2) : 0;
    
    echo json_encode([
        'success' => true,
        'election_active' => $electionActive,
        'election_status' => $electionStatus,
        'total_voters' => $totalVoters,
        'total_votes' => $totalVotes,
        'turnout_percent' => $turnoutPercent,
        'timestamp' => time()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch live turnout: ' . $e->getMessage()
    ]);
}

<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/notifications.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$election_type = $input['election_type'] ?? 'SRC';
$department = $input['department'] ?? null;

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Close any existing active elections
    $conn->prepare("UPDATE elections SET status = 'closed', is_active = 0 WHERE status = 'active' OR is_active = 1")->execute();
    
    // Create new active election (no end time) and mark is_active = 1
    $stmt = $conn->prepare("INSERT INTO elections (election_type, department, starts_at, status, is_active) VALUES (?, ?, NOW(), 'active', 1)");
    $stmt->execute([$election_type, $department]);
    
    // Notify students that voting has started for the specified scope
    $notifiedCount = NotificationSystem::notifyVotingStarted($election_type, $department);
    
    echo json_encode(['success' => true, 'message' => 'Election opened successfully!', 'notified' => $notifiedCount]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to open election: ' . $e->getMessage()]);
}
?>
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
    
    // Close active election(s) for the given scope
    if ($election_type === 'DEPARTMENT' && $department) {
        $stmt = $conn->prepare("UPDATE elections SET status = 'closed', is_active = 0, ends_at = NOW() WHERE election_type = 'DEPARTMENT' AND department = ? AND (status = 'active' OR is_active = 1)");
        $stmt->execute([$department]);
    } else {
        // Close SRC/global elections
        $stmt = $conn->prepare("UPDATE elections SET status = 'closed', is_active = 0, ends_at = NOW() WHERE election_type = 'SRC' AND (status = 'active' OR is_active = 1)");
        $stmt->execute();
    }
    
    if ($stmt->rowCount() > 0) {
        // Notify students in the appropriate scope
        $notified = NotificationSystem::notifyResultsPublished($election_type, $department);

        echo json_encode(['success' => true, 'message' => 'Election closed successfully!', 'notified' => $notified]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No active election found to close.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to close election: ' . $e->getMessage()]);
}
?>
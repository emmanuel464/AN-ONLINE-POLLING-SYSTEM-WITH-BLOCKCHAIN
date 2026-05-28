<?php
require_once '../database/db_connect.php';
require_once '../utils/notifications.php';

date_default_timezone_set('UTC');

header('Content-Type: application/json');

try {
    $db = new Database();
    $conn = $db->getConnection();

    // FIX: Use 'status' column and remove time-based expiration
    $stmt = $conn->query("SELECT id, election_type, department, starts_at, status FROM elections WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $election = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$election) {
        echo json_encode(['active' => false]);
        exit();
    }

    // FIX: Remove 24-hour countdown, election stays open until manually closed
    echo json_encode([
        'active' => true,
        'election_type' => $election['election_type'],
        'department' => $election['department'],
        'starts_at' => $election['starts_at'],
        'status' => $election['status']
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['active' => false, 'error' => 'Database error']);
}
?>
<?php
session_start();
require_once '../database/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$payload = json_decode(file_get_contents('php://input'), true);
$ballotNo = $payload['ballotNo'] ?? null;

if (!$ballotNo) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing ballotNo']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare('DELETE FROM candidates WHERE ballotNo = ?');
    $stmt->execute([$ballotNo]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error']);
}

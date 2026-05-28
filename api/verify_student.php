<?php
require_once '../database/db_connect.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['matricNo'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Matric number required']);
    exit();
}
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->prepare("SELECT id FROM users WHERE matricNo = ?");
$stmt->execute([$data['matricNo']]);
if ($stmt->rowCount() > 0) {
    echo json_encode(['success' => true, 'verified' => true]);
} else {
    echo json_encode(['success' => true, 'verified' => false]);
}

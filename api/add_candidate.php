<?php
session_start();
require_once '../database/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Accept JSON input
$data = json_decode(file_get_contents('php://input'), true);

// Debug logging
error_log("Received data: " . print_r($data, true));

// Extract data with the correct field names from JavaScript
$position = $data['position'] ?? '';
$name1 = $data['name1'] ?? '';
$picture1 = $data['picture1'] ?? '';
$department = $data['department'] ?? '';
$ballotNo = $data['ballotNo'] ?? '';
$matricNo = $data['matricNo'] ?? '';

// Validate required fields
if (empty($position) || empty($name1) || empty($picture1) || empty($department) || empty($ballotNo) || empty($matricNo)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();

try {
    // Insert candidate using DB column name position_on_ballot
    $stmt = $conn->prepare("INSERT INTO candidates (position, name1, picture1, department, position_on_ballot, matricNo) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$position, $name1, $picture1, $department, $ballotNo, $matricNo]);
    echo json_encode(['success' => true, 'message' => 'Candidate added successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to add candidate: ' . $e->getMessage()]);
} 
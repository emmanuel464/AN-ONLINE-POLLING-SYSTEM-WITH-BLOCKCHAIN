<?php
require_once '../database/db_connect.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'CSV file required']);
    exit();
}
$db = new Database();
$conn = $db->getConnection();
$file = $_FILES['csv']['tmp_name'];
$handle = fopen($file, 'r');
$header = fgetcsv($handle);
$count = 0;
while (($row = fgetcsv($handle)) !== false) {
    $data = array_combine($header, $row);
    // Insert student if not exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE matricNo = ?");
    $stmt->execute([$data['matricNo']]);
    if ($stmt->rowCount() == 0) {
        $stmt = $conn->prepare("INSERT INTO users (name, email, department, matricNo, role, is_verified) VALUES (?, ?, ?, ?, 'student', 1)");
        $stmt->execute([
            $data['name'],
            $data['email'],
            $data['department'],
            $data['matricNo']
        ]);
        $count++;
    }
}
fclose($handle);
echo json_encode(['success' => true, 'imported' => $count]);

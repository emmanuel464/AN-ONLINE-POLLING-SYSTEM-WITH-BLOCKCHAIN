<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/mail.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare('SELECT email FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['error' => 'User not found']);
    exit();
}

$otp = rand(100000, 999999);
$_SESSION['voting_otp'] = $otp;
$_SESSION['otp_expiry'] = time() + 600; // 10 minutes

if (sendOTP($user['email'], $otp)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Failed to send OTP']);
}

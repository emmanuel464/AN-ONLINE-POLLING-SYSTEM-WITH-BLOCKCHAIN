<?php
require_once '../database/db_connect.php';

if (!isset($_GET['token'])) {
    die('Invalid verification link.');
}
$token = $_GET['token'];
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->prepare("SELECT id, is_verified FROM users WHERE verification_token = ?");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    die('Invalid or expired verification link.');
}
if ($user['is_verified']) {
    die('Your email is already verified. You can log in.');
}
$stmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
$stmt->execute([$user['id']]);
echo '<h2>Email verified!</h2><p>Your account is now active. You can <a href="login.php">log in</a>.</p>';

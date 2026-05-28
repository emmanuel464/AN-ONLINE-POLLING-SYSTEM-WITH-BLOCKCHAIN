<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$otp = isset($data['otp']) ? $data['otp'] : null;

if (!isset($_SESSION['voting_otp']) || !isset($_SESSION['otp_expiry'])) {
    echo json_encode(['error' => 'OTP not set']);
    exit();
}

if (time() > $_SESSION['otp_expiry']) {
    unset($_SESSION['voting_otp']);
    unset($_SESSION['otp_expiry']);
    echo json_encode(['error' => 'OTP expired']);
    exit();
}

if ($otp == $_SESSION['voting_otp']) {
    $_SESSION['otp_verified'] = true;
    unset($_SESSION['voting_otp']);
    unset($_SESSION['otp_expiry']);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Invalid OTP']);
}

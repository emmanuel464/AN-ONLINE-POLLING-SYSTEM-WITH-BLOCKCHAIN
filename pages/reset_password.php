<?php
session_start();
require_once '../database/db_connect.php';

if (!isset($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = $_POST['otp'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $error = '';
    if (!isset($_SESSION['reset_otp']) || !isset($_SESSION['reset_otp_expiry']) || time() > $_SESSION['reset_otp_expiry']) {
        $error = 'OTP expired. Please try again.';
    } elseif ($otp != $_SESSION['reset_otp']) {
        $error = 'Invalid OTP.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE email = ?');
        $stmt->execute([$hashed, $_SESSION['reset_email']]);
        unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_otp_expiry']);
        $success = 'Password reset successful. You can now <a href="login.php">login</a>.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1>Reset Password</h1>
        </div>
    </header>
    <main class="container">
        <div class="card">
            <div class="card-header"><h2>Set New Password</h2></div>
            <?php if (isset($error) && $error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php else: ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="otp">Enter OTP sent to your email</label>
                    <input type="text" id="otp" name="otp" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/mail.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            $stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $otp = rand(100000, 999999);
                $_SESSION['reset_otp'] = $otp;
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_otp_expiry'] = time() + 600; // 10 minutes
                
                if (sendOTP($email, $otp)) {
                    header('Location: reset_password.php');
                    exit();
                } else {
                    $error = 'Failed to send OTP. Please try again later.';
                }
            } else {
                $error = 'No account found with that email address.';
            }
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1>Forgot Password</h1>
        </div>
    </header>
    <main class="container">
        <div class="card">
            <div class="card-header"><h2>Reset Your Password</h2></div>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Enter your registered email</label>
                    <input type="email" id="email" name="email" placeholder="your-email@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Send OTP</button>
            </form>
            <div style="margin-top: 20px; text-align: center;">
                <a href="login.php" class="btn btn-secondary">Back to Login</a>
            </div>
        </div>
    </main>
</body>
</html>


<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';
$status = '';

try {
    $stmt = $conn->query("SELECT status FROM elections ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $status = $row ? $row['status'] : 'closed';
} catch (PDOException $e) {
    $status = 'unknown';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // FIX: Close election by updating status
        $stmt = $conn->prepare("UPDATE elections SET status = 'closed' WHERE status = 'active'");
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $success = 'Election closed successfully. Voting is now closed.';
            $status = 'closed';
        } else {
            $error = 'No active election found to close.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to close election: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Close Election - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card shadow-lg mb-5">
            <div class="card-header bg-primary text-white d-flex align-items-center">
                <h2 class="mb-0"><i class="fas fa-door-closed"></i> Close Election</h2>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <form method="POST" class="mb-3">
                    <button type="submit" name="close_election" class="btn btn-danger" <?php echo ($status !== 'active') ? 'disabled' : ''; ?>>Close Election</button>
                </form>
                <div class="card p-3">
                    <strong>Current Election Status:</strong> <?php echo ucfirst($status); ?>
                </div>
                <a href="../index.php" class="btn btn-secondary mt-3">Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>

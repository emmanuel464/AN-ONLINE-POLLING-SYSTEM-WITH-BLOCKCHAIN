<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$error = '';
$results = [];
try {
    $stmt = $conn->query("SELECT * FROM historical_results ORDER BY date DESC");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Failed to fetch historical results: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Historical Results - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>View Historical Results</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>Election Name</th>
                    <th>Date</th>
                    <th>Position</th>
                    <th>Winner</th>
                    <th>Votes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['election_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['date']); ?></td>
                    <td><?php echo htmlspecialchars($row['position']); ?></td>
                    <td><?php echo htmlspecialchars($row['winner']); ?></td>
                    <td><?php echo htmlspecialchars($row['votes']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <a href="../index.php" class="btn btn-secondary mt-3">Back to Home</a>
    </div>
</body>
</html>

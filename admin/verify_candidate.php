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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    $candidate_id = $_POST['candidate_id'];
    try {
        $stmt = $conn->prepare("UPDATE candidates SET verified = 1 WHERE id = ?");
        $stmt->execute([$candidate_id]);
        $success = 'Candidate verified successfully!';
    } catch (PDOException $e) {
        $error = 'Failed to verify candidate: ' . $e->getMessage();
    }
}
// Fetch all unverified candidates
$candidates = [];
try {
    $stmt = $conn->query("SELECT * FROM candidates WHERE verified = 0");
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Failed to fetch candidates: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Candidate - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card shadow-lg">
            <div class="card-header bg-info text-white d-flex align-items-center">
                <h2 class="mb-0"><i class="fas fa-user-check"></i> Verify Candidate</h2>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-3"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success mb-3"><?php echo $success; ?></div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Position on Ballot</th>
                                <th>Matric No</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($candidates as $candidate): ?>
                            <tr>
                                <form method="POST">
                                    <td><?php echo $candidate['id']; ?></td>
                                    <td><?php echo htmlspecialchars($candidate['name1']); ?></td>
                                    <td><?php echo htmlspecialchars($candidate['department']); ?></td>
                                    <td><?php echo htmlspecialchars($candidate['position_on_ballot']); ?></td>
                                    <td><?php echo htmlspecialchars($candidate['matricNo']); ?></td>
                                    <td><span class="badge bg-warning">Pending</span></td>
                                    <td>
                                        <input type="hidden" name="candidate_id" value="<?php echo $candidate['id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Verify</button>
                                    </td>
                                </form>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="../index.php" class="btn btn-secondary mt-3">Back to Admin Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>

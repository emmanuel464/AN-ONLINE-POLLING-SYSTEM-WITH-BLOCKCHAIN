<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$success = '';
$error = '';
if (isset($_POST['import']) && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    if (($handle = fopen($file, 'r')) !== false) {
        $db = new Database();
        $conn = $db->getConnection();
        $rowCount = 0;
        // Clear previous import table
        $conn->query("TRUNCATE TABLE imported_students_staging");
        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            // Expecting: name, department, matricNo
            if (count($data) < 3) continue;
            $name = $data[0];
            $department = $data[1];
            $matricNo = $data[2];
            try {
                $stmt = $conn->prepare("INSERT INTO imported_students_staging (name, department, matricNo, status) VALUES (?, ?, ?, 'pending')");
                $stmt->execute([$name, $department, $matricNo]);
                $rowCount++;
            } catch (PDOException $e) {
                continue;
            }
        }
        fclose($handle);
        $success = "$rowCount students imported successfully.";
    } else {
        $error = 'Failed to open CSV file.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Students (CSV) - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#f6f7fa;">
    <div style="display:flex;min-height:100vh;">
        <!-- Sidebar -->
        <nav class="bg-dark text-white p-4 vh-100" style="min-width:220px;">
            <h4 class="mb-4"><i class="fas fa-cogs"></i> Admin Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="add_candidate.php" style="display:block;padding:12px 32px;color:#fff;text-decoration:none;font-weight:500;">Add Candidate</a></li>
                <li><a href="edit_candidate.php" style="display:block;padding:12px 32px;color:#fff;text-decoration:none;font-weight:500;">Edit Candidate</a></li>
                <li><a href="deactivate_candidate.php" style="display:block;padding:12px 32px;color:#fff;text-decoration:none;font-weight:500;">Delete Candidate</a></li>
                <li><a href="strong_room.php" style="display:block;padding:12px 32px;color:#fff;text-decoration:none;font-weight:500;">Strong Room</a></li>
                <li><a href="../pages/logout.php" style="display:block;padding:12px 32px;color:#fff;text-decoration:none;font-weight:500;">Logout</a></li>
            </ul>
        </nav>
        <!-- Main Content -->
        <main style="flex:1;padding:40px 0 0 0;display:flex;justify-content:center;align-items:flex-start;">
            <div style="width:90%;max-width:900px;margin:0 auto;">
                <div style="background:#fff;border-radius:8px;box-shadow:0 4px 24px #0001;padding:0 0 32px 0;">
                    <div class="card-header bg-primary text-white d-flex align-items-center">
                        <h2 class="mb-0"><i class="fas fa-file-import"></i> Import Students (CSV)</h2>
                    </div>
                    <div style="padding:32px;">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php elseif ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="csv_file" class="form-label">CSV File</label>
                                <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                            </div>
                            <button type="submit" name="import" class="btn btn-primary">Import</button>
                        </form>
                        <p class="mt-3">CSV format: <strong>name, department, matricNo</strong></p>
                        <div id="election-status" class="mt-4"></div>
                        <script>
                        // Example AJAX to fetch election status and handle 'no active election' case
                        fetch('../api/election_status.php')
                            .then(response => response.json())
                            .then(data => {
                                const statusDiv = document.getElementById('election-status');
                                if (!data.active) {
                                    statusDiv.innerHTML = '<div class="alert alert-warning">No active election at the moment.</div>';
                                } else {
                                    statusDiv.innerHTML = `<div class="alert alert-info">Election Status: <strong>Active</strong><br>Ends at: ${data.ends_at}</div>`;
                                }
                            })
                            .catch(() => {
                                document.getElementById('election-status').innerHTML = '<div class="alert alert-danger">Failed to load election status.</div>';
                            });
                        </script>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

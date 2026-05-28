<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$backupSuccess = false;
$backupFile = '';
$error = '';
if (isset($_POST['backup'])) {
    $dbHost = 'localhost';
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'polling_system';
    $backupFile = '../database/backup_' . date('Ymd_His') . '.sql';
    $command = "mysqldump -h$dbHost -u$dbUser " . ($dbPass ? "-p$dbPass " : "") . "$dbName > $backupFile";
    $output = null;
    $result = null;
    @exec($command, $output, $result);
    if ($result === 0 && file_exists($backupFile)) {
        $backupSuccess = true;
    } else {
        $error = 'Backup failed. Please check server permissions and mysqldump path.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Database - Admin</title>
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
                        <h2 class="mb-0"><i class="fas fa-database"></i> Backup Database</h2>
                    </div>
                    <div style="padding:32px;">
                        <?php if ($backupSuccess): ?>
                            <div class="alert alert-success">Backup successful! <a href="<?php echo $backupFile; ?>" download>Download SQL Backup</a></div>
                        <?php elseif ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <button type="submit" name="backup" class="btn btn-primary">Create Backup</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

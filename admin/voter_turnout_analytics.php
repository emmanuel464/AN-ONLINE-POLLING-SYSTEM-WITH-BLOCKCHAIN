<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$error = '';
$analytics = [];
$electionStatus = 'unknown';
$electionActive = false;

try {
    // Check election status - get most recent election
    $statusStmt = $conn->query("SELECT status, is_active FROM elections ORDER BY id DESC LIMIT 1");
    $election = $statusStmt->fetch(PDO::FETCH_ASSOC);
    if ($election) {
        $electionStatus = $election['status'] ?? 'unknown';
        // Election is active ONLY if BOTH is_active = 1 AND status = 'active'
        $electionActive = ($election['is_active'] == 1 && $election['status'] === 'active');
    }
    
    $stmt = $conn->query("SELECT users.department, COUNT(*) as votes FROM votes JOIN users ON votes.user_id = users.id GROUP BY users.department");
    $analytics = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Failed to fetch analytics: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Turnout Analytics - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white">
                        <h2 class="mb-0"><i class="fas fa-chart-line"></i> Voter Turnout Analytics</h2>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-3"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Election Status Alert -->
                <div class="alert <?php echo $electionActive ? 'alert-success' : 'alert-warning'; ?> mb-3">
                    <strong>Election Status:</strong> 
                    <?php if ($electionActive): ?>
                        <i class="fas fa-circle text-success"></i> <strong>ACTIVE</strong> - Voting is currently open
                    <?php else: ?>
                        <i class="fas fa-times-circle text-warning"></i> <strong><?php echo strtoupper($electionStatus); ?></strong> - Voting is currently closed
                    <?php endif; ?>
                </div>
                <?php if (empty($analytics)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No voting data available yet. Votes will appear here once voting begins.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th>Department</th>
                                    <th>Votes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analytics as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['department'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['votes'] ?? 0); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <a href="../index.php" class="btn btn-secondary mt-3">Back to Home</a>
            </div>
        </div>
    </div>
    
    <script>
        let refreshInterval = null;
        const electionActive = <?php echo $electionActive ? 'true' : 'false'; ?>;
        
        function updateAnalytics() {
            fetch('../api/voter_turnout_analytics.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update election status
                        const statusAlert = document.querySelector('.alert');
                        if (data.election_active) {
                            statusAlert.className = 'alert alert-success mb-3';
                            statusAlert.innerHTML = '<strong>Election Status:</strong> <i class="fas fa-circle text-success"></i> <strong>ACTIVE</strong> - Voting is currently open';
                        } else {
                            statusAlert.className = 'alert alert-warning mb-3';
                            statusAlert.innerHTML = '<strong>Election Status:</strong> <i class="fas fa-times-circle text-warning"></i> <strong>' + data.election_status.toUpperCase() + '</strong> - Voting is currently closed';
                        }
                        
                        // Update table
                        const tableContainer = document.querySelector('.table-responsive');
                        if (data.analytics && data.analytics.length > 0) {
                            if (!tableContainer) {
                                // Create table if it doesn't exist
                                const alertDiv = document.querySelector('.alert-info');
                                if (alertDiv) alertDiv.remove();
                                
                                const tableHtml = `
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Department</th>
                                                    <th>Votes</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                `;
                                const statusAlert = document.querySelector('.alert');
                                statusAlert.insertAdjacentHTML('afterend', tableHtml);
                            }
                            
                            const tbody = document.querySelector('tbody');
                            if (tbody) {
                                tbody.innerHTML = '';
                                data.analytics.forEach(row => {
                                    const tr = document.createElement('tr');
                                    tr.innerHTML = `
                                        <td>${row.department || 'N/A'}</td>
                                        <td>${row.votes || 0}</td>
                                    `;
                                    tbody.appendChild(tr);
                                });
                            }
                        } else {
                            // Show no data message
                            if (tableContainer) {
                                tableContainer.outerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No voting data available yet. Votes will appear here once voting begins.</div>';
                            }
                        }
                        
                        // Stop polling if election is closed
                        if (!data.election_active && refreshInterval) {
                            clearInterval(refreshInterval);
                            refreshInterval = null;
                        }
                    }
                })
                .catch(error => console.error('Error updating analytics:', error));
        }
        
        // Start real-time updates if election is active
        if (electionActive) {
            // Update immediately
            updateAnalytics();
            // Then update every 5 seconds
            refreshInterval = setInterval(updateAnalytics, 5000);
        }
        
        // Clean up on page unload
        window.addEventListener('beforeunload', function() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        });
    </script>
</body>
</html>

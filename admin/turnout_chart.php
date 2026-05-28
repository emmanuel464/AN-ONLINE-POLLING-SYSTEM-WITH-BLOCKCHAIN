<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

// Check if user is admin
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();

// Fetch turnout data by department for latest published (or latest) election
$turnout = [];
$electionStatus = 'unknown';
$electionActive = false;
$error = '';

try {
    // 1) Find latest published election, otherwise latest any
    $electionId = null;
    $statusStmt = $conn->query("SELECT id, status, is_active FROM elections WHERE results_published = 1 ORDER BY id DESC LIMIT 1");
    $election = $statusStmt ? $statusStmt->fetch(PDO::FETCH_ASSOC) : false;
    if (!$election) {
        $statusStmt = $conn->query("SELECT id, status, is_active FROM elections ORDER BY id DESC LIMIT 1");
        $election = $statusStmt ? $statusStmt->fetch(PDO::FETCH_ASSOC) : false;
    }
    if ($election) {
        $electionId = (int)$election['id'];
        $electionStatus = $election['status'] ?? 'unknown';
        // Election is active ONLY if BOTH is_active = 1 AND status = 'active'
        $electionActive = ($election['is_active'] == 1 && $election['status'] === 'active');
    }
    
    // 2) Aggregate turnout by department for that election (or no data if none)
    if ($electionId) {
        $stmt = $conn->prepare("SELECT u.department, COUNT(*) AS votes
            FROM votes v
            JOIN users u ON v.user_id = u.id
            WHERE v.election_id = :electionId
            GROUP BY u.department
            ORDER BY u.department");
        $stmt->execute([':electionId' => $electionId]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $turnout[] = $row;
        }
    }
} catch (PDOException $e) {
    $error = 'Failed to fetch turnout data: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Turnout Chart - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
    <div class="d-flex">
        <!-- Sidebar -->
        <nav class="bg-dark text-white p-4 vh-100" style="min-width:220px;">
            <h4 class="mb-4"><i class="fas fa-cogs"></i> Admin Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="../admin_users.php"><i class="fas fa-user-friends me-2"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="add_candidate.php"><i class="fas fa-user-plus me-2"></i> Add Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="edit_candidate.php"><i class="fas fa-edit me-2"></i> Edit Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="deactivate_candidate.php"><i class="fas fa-trash me-2"></i> Delete Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="strong_room.php"><i class="fas fa-shield-alt me-2"></i> Strong Room</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="publish_results.php"><i class="fas fa-bullhorn me-2"></i> Publish Results</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="export_results.php"><i class="fas fa-file-export me-2"></i> Export Results</a></li>
                <li class="nav-item"><a class="nav-link text-white active" href="turnout_chart.php"><i class="fas fa-chart-bar me-2"></i> Voter Turnout Chart</a></li>
            </ul>
        </nav>
        <!-- Main Content -->
        <main class="flex-grow-1 p-4">
            <div class="container-fluid">
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white d-flex align-items-center">
                        <h2 class="mb-0"><i class="fas fa-chart-bar"></i> Voter Turnout by Department</h2>
                    </div>
                    <div class="card-body">
                        <!-- Election Status Alert -->
                        <div class="alert <?php echo $electionActive ? 'alert-success' : 'alert-warning'; ?> mb-3">
                            <strong>Election Status:</strong> 
                            <?php if ($electionActive): ?>
                                <i class="fas fa-circle text-success"></i> <strong>ACTIVE</strong> - Voting is currently open
                            <?php else: ?>
                                <i class="fas fa-times-circle text-warning"></i> <strong><?php echo strtoupper($electionStatus); ?></strong> - Voting is currently closed
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger mb-3"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <div id="chart-container">
                            <?php if (empty($turnout)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No voting data available yet. The chart will appear here once voting begins.
                                </div>
                            <?php else: ?>
                                <canvas id="turnoutChart" width="600" height="300"></canvas>
                            <?php endif; ?>
                        </div>
                        <script>
                            let turnoutChart = null;
                            let refreshInterval = null;
                            const electionActive = <?php echo $electionActive ? 'true' : 'false'; ?>;
                            
                            function initChart(labels, votes) {
                                let canvas = document.getElementById('turnoutChart');
                                if (!canvas) {
                                    // Create canvas if it doesn't exist
                                    const chartContainer = document.getElementById('chart-container');
                                    canvas = document.createElement('canvas');
                                    canvas.id = 'turnoutChart';
                                    canvas.width = 600;
                                    canvas.height = 300;
                                    chartContainer.appendChild(canvas);
                                }
                                
                                const ctx = canvas.getContext('2d');
                                
                                if (turnoutChart) {
                                    turnoutChart.destroy();
                                }
                                
                                turnoutChart = new Chart(ctx, {
                                    type: 'bar',
                                    data: {
                                        labels: labels,
                                        datasets: [{
                                            label: 'Votes',
                                            data: votes,
                                            backgroundColor: 'rgba(54, 162, 235, 0.5)',
                                            borderColor: 'rgba(54, 162, 235, 1)',
                                            borderWidth: 1
                                        }]
                                    },
                                    options: {
                                        scales: {
                                            y: { beginAtZero: true }
                                        }
                                    }
                                });
                            }
                            
                            function updateChart() {
                                fetch('../api/turnout_chart.php')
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
                                            
                                            // Update chart
                                            const chartContainer = document.getElementById('chart-container');
                                            if (data.turnout && data.turnout.length > 0) {
                                                const labels = data.turnout.map(t => t.department || 'N/A');
                                                const votes = data.turnout.map(t => parseInt(t.votes) || 0);
                                                
                                                // Remove empty state message if exists
                                                const alertDiv = chartContainer.querySelector('.alert-info');
                                                if (alertDiv) {
                                                    alertDiv.remove();
                                                    // Create canvas if it doesn't exist
                                                    if (!document.getElementById('turnoutChart')) {
                                                        const canvas = document.createElement('canvas');
                                                        canvas.id = 'turnoutChart';
                                                        canvas.width = 600;
                                                        canvas.height = 300;
                                                        chartContainer.appendChild(canvas);
                                                    }
                                                }
                                                
                                                initChart(labels, votes);
                                            } else {
                                                // Show empty state if no data
                                                if (chartContainer && !chartContainer.querySelector('.alert-info')) {
                                                    if (document.getElementById('turnoutChart')) {
                                                        document.getElementById('turnoutChart').remove();
                                                    }
                                                    chartContainer.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No voting data available yet. The chart will appear here once voting begins.</div>';
                                                }
                                            }
                                            
                                            // Stop polling if election is closed
                                            if (!data.election_active && refreshInterval) {
                                                clearInterval(refreshInterval);
                                                refreshInterval = null;
                                            }
                                        }
                                    })
                                    .catch(error => console.error('Error updating chart:', error));
                            }
                            
                            // Initialize chart with current data
                            const initialLabels = <?php echo json_encode(array_column($turnout, 'department')); ?>;
                            const initialVotes = <?php echo json_encode(array_column($turnout, 'votes')); ?>;
                            
                            if (initialLabels.length > 0) {
                                initChart(initialLabels, initialVotes);
                            }
                            
                            // Start real-time updates if election is active
                            if (electionActive) {
                                // Update immediately
                                updateChart();
                                // Then update every 5 seconds
                                refreshInterval = setInterval(updateChart, 5000);
                            }
                            
                            // Clean up on page unload
                            window.addEventListener('beforeunload', function() {
                                if (refreshInterval) {
                                    clearInterval(refreshInterval);
                                }
                                if (turnoutChart) {
                                    turnoutChart.destroy();
                                }
                            });
                        </script>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

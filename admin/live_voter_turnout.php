<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$error = '';
$totalVoters = 0;
$totalVotes = 0;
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
    
    $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
    $totalVoters = $stmt->fetchColumn();
    $stmt2 = $conn->query("SELECT COUNT(DISTINCT user_id) FROM votes");
    $totalVotes = $stmt2->fetchColumn();
} catch (PDOException $e) {
    $error = 'Failed to fetch live turnout: ' . $e->getMessage();
}
$turnoutPercent = $totalVoters > 0 ? round(($totalVotes / $totalVoters) * 100, 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Voter Turnout - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card shadow-lg">
            <div class="card-header bg-success text-white">
                <h2 class="mb-0">Live Voter Turnout</h2>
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
                <div class="row text-center">
                    <div class="col-md-4">
                        <h4>Total Registered Voters</h4>
                        <div class="display-6 fw-bold text-primary"><?php echo $totalVoters; ?></div>
                    </div>
                    <div class="col-md-4">
                        <h4>Total Votes Cast</h4>
                        <div class="display-6 fw-bold text-success"><?php echo $totalVotes; ?></div>
                    </div>
                    <div class="col-md-4">
                        <h4>Turnout Percentage</h4>
                        <div class="display-6 fw-bold text-info"><?php echo $turnoutPercent; ?>%</div>
                    </div>
                </div>
            <a href="../index.php" class="btn btn-secondary mt-4">Back to Home</a>
            </div>
        </div>
    </div>
    
    <script>
        let refreshInterval = null;
        const electionActive = <?php echo $electionActive ? 'true' : 'false'; ?>;
        
        function updateLiveTurnout() {
            fetch('../api/live_voter_turnout.php')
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
                        
                        // Update stats
                        document.querySelector('.display-6.text-primary').textContent = data.total_voters;
                        document.querySelector('.display-6.text-success').textContent = data.total_votes;
                        document.querySelector('.display-6.text-info').textContent = data.turnout_percent + '%';
                        
                        // Stop polling if election is closed
                        if (!data.election_active && refreshInterval) {
                            clearInterval(refreshInterval);
                            refreshInterval = null;
                        }
                    }
                })
                .catch(error => console.error('Error updating live turnout:', error));
        }
        
        // Start real-time updates if election is active
        if (electionActive) {
            // Update immediately
            updateLiveTurnout();
            // Then update every 5 seconds
            refreshInterval = setInterval(updateLiveTurnout, 5000);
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

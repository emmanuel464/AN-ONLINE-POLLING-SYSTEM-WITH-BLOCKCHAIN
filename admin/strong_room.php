<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$electionStatus = 'unknown';
$electionActive = false;
$electionId = null;

try {
    // 1) Find latest published election, otherwise latest any
    $electionStmt = $conn->query("SELECT id, status, is_active FROM elections WHERE results_published = 1 ORDER BY id DESC LIMIT 1");
    $election = $electionStmt ? $electionStmt->fetch(PDO::FETCH_ASSOC) : false;
    if (!$election) {
        $electionStmt = $conn->query("SELECT id, status, is_active FROM elections ORDER BY id DESC LIMIT 1");
        $election = $electionStmt ? $electionStmt->fetch(PDO::FETCH_ASSOC) : false;
    }
    if ($election) {
        $electionId = (int)$election['id'];
        $electionStatus = $election['status'] ?? 'unknown';
        // Election is active ONLY if BOTH is_active = 1 AND status = 'active'
        $electionActive = ($election['is_active'] == 1 && $election['status'] === 'active');
    }
} catch (PDOException $e) {
    // Continue even if status check fails
}

// 2) Compute Strong Room metrics based on real votes for this election
$totalBallotBoxes = 0;   // interpreted as number of positions with votes
$totalSensitiveDocs = 0; // interpreted as number of vote records
$lastAccessLog = [];

if ($electionId) {
    try {
        // Number of distinct positions that have at least one vote in this election
        $posStmt = $conn->prepare("SELECT COUNT(DISTINCT c.position) 
            FROM candidates c 
            JOIN votes v ON v.candidate_id = c.id 
            WHERE v.election_id = :electionId");
        $posStmt->execute([':electionId' => $electionId]);
        $totalBallotBoxes = (int)$posStmt->fetchColumn();

        // Total number of votes in this election
        $votesStmt = $conn->prepare("SELECT COUNT(*) FROM votes WHERE election_id = :electionId");
        $votesStmt->execute([':electionId' => $electionId]);
        $totalSensitiveDocs = (int)$votesStmt->fetchColumn();

        // Last 5 votes as access logs
        $logStmt = $conn->prepare("SELECT 
            v.created_at AS timestamp,
            CONCAT(u.name, ' voted for ', c.name1, ' (', c.position, ')') AS event,
            u.name AS user
        FROM votes v
        JOIN users u ON u.id = v.user_id
        JOIN candidates c ON c.id = v.candidate_id
        WHERE v.election_id = :electionId
        ORDER BY v.created_at DESC
        LIMIT 5");
        $logStmt->execute([':electionId' => $electionId]);
        $lastAccessLog = $logStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // If anything fails, keep defaults (0 / empty)
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Strong Room - Secure Storage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
	<link rel="stylesheet" href="../assets/css/style.css">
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
				<li class="nav-item"><a class="nav-link text-white active" href="strong_room.php"><i class="fas fa-shield-alt me-2"></i> Strong Room</a></li>
				<li class="nav-item"><a class="nav-link text-white" href="publish_results.php"><i class="fas fa-bullhorn me-2"></i> Publish Results</a></li>
				<li class="nav-item"><a class="nav-link text-white" href="export_results.php"><i class="fas fa-file-export me-2"></i> Export Results</a></li>
				<li class="nav-item"><a class="nav-link text-white" href="turnout_chart.php"><i class="fas fa-chart-bar me-2"></i> Voter Turnout Chart</a></li>
			</ul>
		</nav>
		<!-- Main Content -->
		<main class="flex-grow-1 p-4">
			<div class="container-fluid">
				<div class="card shadow-lg">
					<div class="card-header bg-primary text-white d-flex align-items-center">
						<h2 class="mb-0"><i class="fas fa-shield-alt"></i> Strong Room - Secure Vote Storage</h2>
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
						
						<div class="row mb-4">
							<div class="col-md-6">
								<div class="alert alert-success">
									<strong><i class="fas fa-box"></i> Ballot Boxes Secured:</strong> <?php echo $totalBallotBoxes; ?>
								</div>
							</div>
							<div class="col-md-6">
								<div class="alert alert-info">
									<strong><i class="fas fa-file-alt"></i> Sensitive Documents Secured:</strong> <?php echo $totalSensitiveDocs; ?>
								</div>
							</div>
						</div>
						
						<h5><i class="fas fa-history"></i> Recent Strong Room Access Logs</h5>
						<?php if (empty($lastAccessLog)): ?>
							<div class="alert alert-info">
								<i class="fas fa-info-circle"></i> No access logs found yet.
							</div>
						<?php else: ?>
							<div class="table-responsive">
								<table class="table table-bordered table-striped">
									<thead>
										<tr>
											<th>Timestamp</th>
											<th>Event</th>
											<th>User</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach($lastAccessLog as $log): ?>
											<tr>
												<td><?php echo htmlspecialchars($log['timestamp']); ?></td>
												<td><?php echo htmlspecialchars($log['event']); ?></td>
												<td><?php echo htmlspecialchars($log['user']); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
						
						<div class="mt-4">
							<a href="../index.php" class="btn btn-secondary">
								<i class="fas fa-arrow-left"></i> Back to Home
							</a>
						</div>
					</div>
				</div>
			</div>
		</main>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

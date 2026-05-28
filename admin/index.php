
<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">

	<title>Tamale Technical University Student Elections</title>
	<link rel="stylesheet" href="../assets/css/style.css">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<!-- Top Navbar -->
	<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
		<div class="container-fluid">
			<a class="navbar-brand d-flex align-items-center" href="index.php">
				<img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="40" class="me-2">
				<span class="fw-bold">Tamale Technical University Student Elections</span>
			</a>
			<div class="d-flex align-items-center ms-auto">
				<span class="text-white me-3"><i class="fas fa-user-circle"></i> Emmanuel Esther</span>
				<a href="../pages/profile.php" class="btn btn-outline-light btn-sm me-2"><i class="fas fa-user"></i> Profile</a>
				<a href="../pages/results.php" class="btn btn-outline-light btn-sm me-2"><i class="fas fa-chart-bar"></i> Results</a>
				<a href="../pages/logout.php" class="btn btn-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</a>
			</div>
		</div>
	</nav>
	<div class="d-flex">
		<!-- Sidebar -->
		<nav class="bg-white border-end p-3 vh-100" style="width:260px;min-width:220px;">
			<ul class="nav flex-column gap-2">
				<li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home me-2"></i> Home</a></li>
				<li class="nav-item"><a class="nav-link" href="../admin_users.php"><i class="fas fa-user-friends me-2"></i> Users</a></li>
				<li class="nav-item"><a class="nav-link" href="add_candidate.php"><i class="fas fa-user-plus me-2"></i> Add Candidate</a></li>
				<li class="nav-item"><a class="nav-link" href="edit_candidate.php"><i class="fas fa-edit me-2"></i> Edit Candidate</a></li>
				<li class="nav-item"><a class="nav-link" href="deactivate_candidate.php"><i class="fas fa-trash me-2"></i> Delete Candidate</a></li>
				<li class="nav-item"><a class="nav-link" href="strong_room.php"><i class="fas fa-shield-alt me-2"></i> Strong Room</a></li>
				<li class="nav-item"><a class="nav-link" href="verify_candidate.php"><i class="fas fa-user-check me-2"></i> Verify Candidate</a></li>
				<li class="nav-item"><a class="nav-link" href="open_election.php"><i class="fas fa-door-open me-2"></i> Open Election</a></li>
				<li class="nav-item"><a class="nav-link" href="close_election.php"><i class="fas fa-door-closed me-2"></i> Close Election</a></li>
				<li class="nav-item"><a class="nav-link" href="publish_results.php"><i class="fas fa-bullhorn me-2"></i> Publish Results</a></li>
				<li class="nav-item"><a class="nav-link" href="backup_database.php"><i class="fas fa-database me-2"></i> Backup Database</a></li>
					<li class="nav-item"><a class="nav-link" href="import_students.php"><i class="fas fa-file-import me-2"></i> Import Voters</a></li>
					<li class="nav-item"><a class="nav-link" href="election_templates.php"><i class="fas fa-clipboard-list me-2"></i> Election Templates</a></li>
					<li class="nav-item"><a class="nav-link" href="sync_candidates.php"><i class="fas fa-sync-alt me-2"></i> Sync to Blockchain</a></li>
				<li class="nav-item"><a class="nav-link" href="historical_results.php"><i class="fas fa-history me-2"></i> Historical Results</a></li>
				<li class="nav-item"><a class="nav-link" href="voter_turnout_analytics.php"><i class="fas fa-chart-line me-2"></i> Voter Turnout Analytics</a></li>
				<li class="nav-item"><a class="nav-link" href="turnout_chart.php"><i class="fas fa-chart-bar me-2"></i> Voter Turnout Chart</a></li>
				<li class="nav-item"><a class="nav-link" href="live_voter_turnout.php"><i class="fas fa-bolt me-2"></i> Live Voter Turnout</a></li>
			</ul>
		</nav>
		<!-- Main Content -->
		<main class="flex-grow-1 p-4">
			<div class="container-fluid">
				<div class="card shadow-lg">
					<div class="card-header bg-white border-bottom">
						<h2 class="mb-0 text-primary"><i class="fas fa-home"></i> Home</h2>
					</div>
					<div class="card-body">
						<p class="lead">Welcome to Tamale Technical University Student Elections Admin Home. Use the sidebar to navigate to different admin functions.</p>
						<div class="row g-4">
							<div class="col-md-4">
								<div class="card border-0 shadow-sm">
									<div class="card-body text-center">
										<i class="fas fa-user-plus fa-2x text-primary mb-2"></i>
										<h5 class="card-title">Add Candidate</h5>
										<a href="add_candidate.php" class="btn btn-outline-primary btn-sm">Go</a>
									</div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="card border-0 shadow-sm">
									<div class="card-body text-center">
										<i class="fas fa-edit fa-2x text-primary mb-2"></i>
										<h5 class="card-title">Edit Candidate</h5>
										<a href="edit_candidate.php" class="btn btn-outline-primary btn-sm">Go</a>
									</div>
								</div>
							</div>
							<div class="col-md-4">
								<div class="card border-0 shadow-sm">
									<div class="card-body text-center">
										<i class="fas fa-trash fa-2x text-primary mb-2"></i>
										<h5 class="card-title">Delete Candidate</h5>
										<a href="deactivate_candidate.php" class="btn btn-outline-primary btn-sm">Go</a>
									</div>
								</div>
							</div>
						</div>
						<!-- Add more dashboard cards as needed -->
					</div>
				</div>
			</div>
		</main>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

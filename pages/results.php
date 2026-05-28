<?php
session_start();

// SIMPLE DATABASE CONNECTION
$host = 'localhost';
$dbname = 'polling_system'; // Change to your database name
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ENHANCED RESULTS LOGIC - GET ALL CANDIDATES
try {
    // Get the latest election with results
    $stmt = $conn->query("
        SELECT e.id, e.status, e.starts_at, e.ends_at 
        FROM elections e 
        WHERE EXISTS (SELECT 1 FROM election_results WHERE election_id = e.id) 
        ORDER BY e.id DESC 
        LIMIT 1
    ");
    $election = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $positions = [];
    $totalVotes = 0;
    
    if ($election) {
        // Get ALL candidates with their vote counts for this election
        $candidatesStmt = $conn->prepare("
            SELECT 
                c.position,
                c.name1 AS candidate_name,
                c.department,
                c.position_on_ballot AS ballotNo,
                COALESCE(er.vote_count, 0) AS vote_count,
                CASE 
                    WHEN er.winner_candidate_id = c.id THEN 1 
                    ELSE 0 
                END AS is_winner
            FROM candidates c
            LEFT JOIN election_results er ON c.id = er.winner_candidate_id AND er.election_id = ?
            WHERE c.is_active = 1
            ORDER BY c.position, COALESCE(er.vote_count, 0) DESC, c.position_on_ballot ASC
        ");
        $candidatesStmt->execute([$election['id']]);
        $allCandidates = $candidatesStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organize by position and calculate totals
        foreach ($allCandidates as $candidate) {
            $position = $candidate['position'];
            if (!isset($positions[$position])) {
                $positions[$position] = [];
            }
            $positions[$position][] = $candidate;
            $totalVotes += $candidate['vote_count'];
        }
    }
} catch(Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - TaTU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .position-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        .winner-row {
            background: linear-gradient(135deg, #d4edda, #c3e6cb) !important;
            border-left: 4px solid #28a745;
        }
        .candidate-row:hover {
            background-color: #f8f9fa;
            transform: translateX(5px);
            transition: all 0.3s ease;
        }
        .position-badge {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
        }
        .vote-count {
            font-weight: bold;
            color: #28a745;
        }
        .trophy-icon {
            color: #ffc107;
        }
        .medal-1 { color: #ffc107; } /* Gold */
        .medal-2 { color: #c0c0c0; } /* Silver */
        .medal-3 { color: #cd7f32; } /* Bronze */
    </style>
</head>
<body>
    <!-- Beautiful Header -->
    <header class="bg-primary py-4 mb-4 shadow">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="50" class="me-3">
                    <div>
                        <h1 class="text-white mb-0"><i class="fas fa-chart-bar"></i> Detailed Election Results</h1>
                        <p class="text-white-50 mb-0">Tamale Technical University - Complete Results</p>
                    </div>
                </div>
                <a href="../index.php" class="btn btn-light">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>
    </header>

    <main class="container my-5">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                <h4>Error Loading Results</h4>
                <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if (empty($positions)): ?>
            <!-- No Results State -->
            <div class="text-center py-5">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle fa-3x mb-3 text-primary"></i>
                    <h4>No Results Available</h4>
                    <p class="mb-0">There are no published election results at this time.</p>
                </div>
                <a href="../index.php" class="btn btn-primary mt-3">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        <?php else: ?>
            <!-- Election Summary -->
            <div class="position-header text-center">
                <h2 class="mb-2">Election #<?php echo $election['id']; ?> - Complete Results</h2>
                <p class="mb-0">
                    <i class="fas fa-calendar-alt"></i> 
                    <?php echo date('F j, Y', strtotime($election['starts_at'])); ?> 
                    - 
                    <?php echo date('F j, Y', strtotime($election['ends_at'])); ?>
                </p>
            </div>

            <!-- Results Stats -->
            <div class="row mb-5">
                <div class="col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-vote-yea fa-2x text-primary mb-3"></i>
                            <h3 class="text-primary"><?php echo $totalVotes; ?></h3>
                            <p class="text-muted mb-0">Total Votes</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-users fa-2x text-info mb-3"></i>
                            <h3 class="text-info"><?php echo count($positions); ?></h3>
                            <p class="text-muted mb-0">Positions</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-user-friends fa-2x text-warning mb-3"></i>
                            <h3 class="text-warning"><?php echo array_sum(array_map('count', $positions)); ?></h3>
                            <p class="text-muted mb-0">Candidates</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <i class="fas fa-trophy fa-2x text-success mb-3"></i>
                            <h3 class="text-success"><?php echo count($positions); ?></h3>
                            <p class="text-muted mb-0">Winners</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Results by Position -->
            <?php foreach ($positions as $position => $candidates): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-bullhorn"></i>
                            <?php echo htmlspecialchars($position); ?>
                            <span class="badge position-badge float-end">
                                <?php echo count($candidates); ?> Candidates
                            </span>
                        </h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="60px">Rank</th>
                                        <th>Candidate</th>
                                        <th>Department</th>
                                        <th>Ballot No.</th>
                                        <th width="120px">Votes</th>
                                        <th width="100px">Percentage</th>
                                        <th width="80px">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $positionTotalVotes = array_sum(array_column($candidates, 'vote_count'));
                                    $rank = 0;
                                    $previousVotes = -1;
                                    
                                    foreach ($candidates as $index => $candidate): 
                                        $currentVotes = $candidate['vote_count'];
                                        if ($currentVotes != $previousVotes) {
                                            $rank = $index + 1;
                                        }
                                        $previousVotes = $currentVotes;
                                        
                                        $percentage = $positionTotalVotes > 0 ? round(($candidate['vote_count'] / $positionTotalVotes) * 100, 1) : 0;
                                        $isWinner = $candidate['is_winner'] || $rank === 1;
                                    ?>
                                        <tr class="<?php echo $isWinner ? 'winner-row' : 'candidate-row'; ?>">
                                            <td class="text-center">
                                                <?php if ($rank === 1): ?>
                                                    <i class="fas fa-trophy trophy-icon" title="Winner"></i>
                                                <?php elseif ($rank === 2): ?>
                                                    <i class="fas fa-medal medal-2" title="Second Place"></i>
                                                <?php elseif ($rank === 3): ?>
                                                    <i class="fas fa-medal medal-3" title="Third Place"></i>
                                                <?php else: ?>
                                                    <span class="text-muted"><?php echo $rank; ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($candidate['candidate_name']); ?></strong>
                                                <?php if ($isWinner): ?>
                                                    <span class="badge bg-success ms-2">Winner</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($candidate['department']); ?></td>
                                            <td>
                                                <span class="badge bg-secondary">#<?php echo htmlspecialchars($candidate['ballotNo']); ?></span>
                                            </td>
                                            <td class="vote-count"><?php echo $candidate['vote_count']; ?></td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-<?php echo $isWinner ? 'success' : 'primary'; ?>" 
                                                         style="width: <?php echo $percentage; ?>%"
                                                         title="<?php echo $percentage; ?>%">
                                                    </div>
                                                </div>
                                                <small class="text-muted"><?php echo $percentage; ?>%</small>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($isWinner): ?>
                                                    <i class="fas fa-crown text-warning" title="Elected"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-user text-muted" title="Candidate"></i>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Footer Navigation -->
        <div class="text-center mt-5">
            <a href="../index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-home"></i> Back to Home
            </a>
            <button onclick="window.print()" class="btn btn-outline-primary btn-lg ms-2">
                <i class="fas fa-print"></i> Print Results
            </button>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="container mt-5">
        <p class="text-center text-muted">
            &copy; <?php echo date('Y'); ?> Tamale Technical University Student Elections. All rights reserved.
        </p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
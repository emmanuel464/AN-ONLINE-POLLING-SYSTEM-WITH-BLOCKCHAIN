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

function columnExists(PDO $conn, string $table, string $column): bool {
    try {
        $stmt = $conn->prepare("SHOW COLUMNS FROM {$table} LIKE :column");
        $stmt->execute([':column' => $column]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('Failed checking column existence: ' . $e->getMessage());
        return false;
    }
}

if (!empty($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (!empty($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Check current election status
$status = 'unknown';
$total_votes = 0;
$publishedElection = null;
$currentElection = null;
$hasResultPublicationElectionId = columnExists($conn, 'result_publications', 'election_id');

try {
    $currentStmt = $conn->query("SELECT id, status, starts_at, ends_at, published_at FROM elections ORDER BY id DESC LIMIT 1");
    $currentElection = $currentStmt->fetch(PDO::FETCH_ASSOC);
    $status = $currentElection ? $currentElection['status'] : 'no_election';

    if ($currentElection) {
        $voteStmt = $conn->prepare("SELECT COUNT(*) as total FROM votes WHERE election_id = :electionId OR (:electionId IS NULL AND election_id IS NULL)");
        $voteStmt->execute([':electionId' => $currentElection['id']]);
        $voteRow = $voteStmt->fetch(PDO::FETCH_ASSOC);
        $total_votes = (int)($voteRow['total'] ?? 0);
    }

    $publishedStmt = $conn->query("SELECT id, status, published_at FROM elections WHERE status = 'published' ORDER BY published_at DESC LIMIT 1");
    $publishedElection = $publishedStmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

if (isset($_POST['publish_results'])) {
    try {
        // Start transaction
        $conn->beginTransaction();
        
        // First, check if there's an active or closed election
        $electionStmt = $conn->query("SELECT id, status, results_published FROM elections WHERE status IN ('active', 'closed', 'published') ORDER BY id DESC LIMIT 1");
        $election = $electionStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$election) {
            throw new Exception('No active or closed election found to publish results for.');
        }
        
        // If election is active, close it first
        if ($election['status'] === 'active') {
            $closeStmt = $conn->prepare("UPDATE elections SET status = 'closed', ends_at = NOW() WHERE id = ?");
            $closeStmt->execute([$election['id']]);
            $election['status'] = 'closed';
        }
        
        // Update election record: mark as published and flag results_published
        $updateStmt = $conn->prepare("UPDATE elections SET status = 'published', results_published = 1, published_at = NOW() WHERE id = ?");
        $updateStmt->execute([$election['id']]);

        if ($updateStmt->rowCount() > 0) {
    // ========== SIMPLER VERSION - No positions table needed ==========
    
    // Clear any existing results for this election
    $clearStmt = $conn->prepare("DELETE FROM election_results WHERE election_id = ?");
    $clearStmt->execute([$election['id']]);
    
    // Get all unique positions directly from candidates
    $positionsStmt = $conn->prepare("SELECT DISTINCT position FROM candidates WHERE is_active = 1");
    $positionsStmt->execute();
    $positions = $positionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($positions as $position) {
        $positionName = $position['position'];
        
        // Calculate winner for this position
        $winnerStmt = $conn->prepare("
            SELECT 
                c.id AS candidate_id,
                c.name1 AS candidate_name, 
                c.department,
                c.position_on_ballot AS ballotNo,
                COUNT(v.id) AS vote_count
            FROM candidates c 
            LEFT JOIN votes v ON c.id = v.candidate_id AND v.election_id = ?
            WHERE c.position = ? AND c.is_active = 1
            GROUP BY c.id, c.name1, c.department, c.position_on_ballot
            ORDER BY vote_count DESC, c.position_on_ballot ASC
            LIMIT 1
        ");
        $winnerStmt->execute([$election['id'], $positionName]);
        $winner = $winnerStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($winner && $winner['candidate_id']) {
            // Insert winner into election_results table
            $insertStmt = $conn->prepare("
                INSERT INTO election_results 
                (election_id, position, winner_candidate_id, winner_name, winner_department, winner_ballotNo, vote_count) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([
                $election['id'],
                $positionName,
                $winner['candidate_id'],
                $winner['candidate_name'],
                $winner['department'],
                $winner['ballotNo'],
                $winner['vote_count'] ?? 0
            ]);
            
            error_log("✅ Inserted winner for position {$positionName}: {$winner['candidate_name']} with {$winner['vote_count']} votes");
        }
    }
            // Get all voters' emails who have voted
            $voterStmt = $conn->prepare("SELECT DISTINCT u.email, u.name FROM users u JOIN votes v ON u.id = v.user_id WHERE v.election_id = :electionId OR (v.election_id IS NULL AND :electionId IS NULL)");
            $voterStmt->execute([':electionId' => $election['id']]);
            $voters = $voterStmt->fetchAll(PDO::FETCH_ASSOC);

            // Generate a unique token for this publication
            $publicationToken = bin2hex(random_bytes(16));

            // Store the token in the database
            if ($hasResultPublicationElectionId) {
                $tokenStmt = $conn->prepare("INSERT INTO result_publications (token, published_by, published_at, election_id) VALUES (?, ?, NOW(), ?)");
                $tokenStmt->execute([$publicationToken, $_SESSION['user_id'] ?? 0, $election['id']]);
            } else {
                $tokenStmt = $conn->prepare("INSERT INTO result_publications (token, published_by, published_at) VALUES (?, ?, NOW())");
                $tokenStmt->execute([$publicationToken, $_SESSION['user_id'] ?? 0]);
            }

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
            $basePath = preg_replace('#/admin$#i', '', $scriptDir);
            if ($basePath === '.') {
                $basePath = '';
            }
            $resultsPath = rtrim($basePath, '/') . '/pages/results.php';
            if ($resultsPath === '/pages/results.php' && strpos($basePath, '/') !== 0) {
                $resultsPath = '/pages/results.php';
            }

            $resultsUrl = sprintf(
                '%s://%s%s?token=%s&election_id=%d',
                $protocol,
                $_SERVER['HTTP_HOST'] ?? 'localhost',
                $resultsPath,
                $publicationToken,
                $election['id']
            );

            // Send email notifications in background
            if (!empty($voters)) {
                // Store email data for background processing
                $emailData = [
                    'voters' => $voters,
                    'publication_token' => $publicationToken,
                    'election_name' => 'Student Elections ' . date('Y'),
                    'results_url' => $resultsUrl
                ];
                
                // Store in a temporary file for background processing
                $tempFile = sys_get_temp_dir() . '/email_notifications_' . $publicationToken . '.json';
                file_put_contents($tempFile, json_encode($emailData));
                
                // Trigger background process (non-blocking)
                $scriptPath = realpath(__DIR__ . '/../scripts/send_result_notifications.php');
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    // Windows
                    pclose(popen("start /B php $scriptPath $tempFile > NUL", 'r'));
                } else {
                    // Linux/Unix
                    exec("php $scriptPath $tempFile > /dev/null &");
                }
            }
            
            $conn->commit();
            $_SESSION['success'] = 'Results published successfully! Voters have been notified.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } else {
            throw new Exception('No closed election found to publish results for.');
        }
    } catch (Exception $e) {
        $conn->rollBack();
        $error = 'Failed to publish results: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publish Results - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Publish Results</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" class="mb-3">
            <button type="submit" name="publish_results" class="btn btn-primary">
                <i class="fas fa-bullhorn"></i> Publish Results
            </button>
            <small class="text-info d-block mt-2">Click to view and publish election results.</small>
        </form>
        
        <div class="card p-3">
            <strong>Election Status:</strong> <?php echo ucfirst($status); ?>
            <?php if ($currentElection && !empty($currentElection['starts_at'])): ?>
                <br><strong>Started:</strong> <?php echo htmlspecialchars($currentElection['starts_at']); ?>
            <?php endif; ?>
            <?php if ($currentElection && !empty($currentElection['ends_at'])): ?>
                <br><strong>Ended:</strong> <?php echo htmlspecialchars($currentElection['ends_at']); ?>
            <?php endif; ?>
            <br>
            <strong>Total Votes Recorded:</strong> <?php echo $total_votes; ?>
        </div>

        <?php if ($publishedElection): ?>
            <div class="mt-4">
                <div class="alert alert-success">
                    <h5 class="alert-heading"><i class="fas fa-check-circle"></i> Latest Published Election</h5>
                    <p class="mb-1"><strong>Election ID:</strong> <?php echo $publishedElection['id']; ?></p>
                    <p class="mb-1"><strong>Published At:</strong> <?php echo htmlspecialchars($publishedElection['published_at']); ?></p>
                    <?php
                        $shareUrl = '';
                        $shareToken = null;
                        try {
                            if ($hasResultPublicationElectionId && !empty($publishedElection['id'])) {
                                $tokenLookup = $conn->prepare("SELECT token FROM result_publications WHERE election_id = :election_id ORDER BY published_at DESC LIMIT 1");
                                $tokenLookup->execute([':election_id' => $publishedElection['id']]);
                            } else {
                                $tokenLookup = $conn->query("SELECT token FROM result_publications ORDER BY published_at DESC LIMIT 1");
                            }
                            $tokenRow = $tokenLookup ? $tokenLookup->fetch(PDO::FETCH_ASSOC) : false;
                            if ($tokenRow && !empty($tokenRow['token'])) {
                                $shareToken = $tokenRow['token'];
                            }
                        } catch (PDOException $shareEx) {
                            error_log('Unable to fetch latest result publication token: ' . $shareEx->getMessage());
                        }
                        if (!empty($publishedElection['id'])) {
                            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                            $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
                            $basePath = preg_replace('#/admin$#i', '', $scriptDir);
                            if ($basePath === '.') {
                                $basePath = '';
                            }
                            $resultsPath = rtrim($basePath, '/') . '/pages/results.php';
                            if ($resultsPath === '/pages/results.php' && strpos($basePath, '/') !== 0) {
                                $resultsPath = '/pages/results.php';
                            }
                            $queryString = http_build_query(array_filter([
                                'election_id' => $publishedElection['id'],
                                'token' => $shareToken
                            ]));
                            $shareUrl = sprintf('%s://%s%s%s',
                                $protocol,
                                $_SERVER['HTTP_HOST'] ?? 'localhost',
                                $resultsPath,
                                $queryString ? ('?' . $queryString) : ''
                            );
                        }
                    ?>
                    <?php if ($shareUrl): ?>
                        <p class="mb-2">
                            <strong>Shareable Link:</strong><br>
                            <code style="word-break: break-all; display: block;"><?php echo htmlspecialchars($shareUrl); ?></code>
                        </p>
                        <a href="<?php echo htmlspecialchars($shareUrl); ?>" class="btn btn-success me-2">
                            <i class="fas fa-chart-bar"></i> View Published Results
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-3">
            <a href="../index.php" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>
</body>
</html>
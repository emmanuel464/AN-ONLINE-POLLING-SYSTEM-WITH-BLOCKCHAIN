<?php
session_start();
require_once '../database/db_connect.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get user's vote history
$stmt = $conn->prepare("
    SELECT 
        v.created_at,
        c.name1 as candidate_name,
        c.position,
        c.department,
        c.position_on_ballot as ballotNo,
        c.picture1
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$votes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_votes = count($votes);
$positions_voted = array_unique(array_column($votes, 'position'));
$stats = [
    'total_votes' => $total_votes,
    'positions_voted' => count($positions_voted),
    'latest_vote' => $total_votes > 0 ? $votes[0]['created_at'] : null
];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$total_pages = ceil($total_votes / $per_page);
$offset = ($page - 1) * $per_page;

// Get paginated votes (using safe integer values for LIMIT/OFFSET)
$stmt = $conn->prepare("
    SELECT 
        v.created_at,
        c.name1 as candidate_name,
        c.position,
        c.department,
        c.position_on_ballot as ballotNo,
        c.picture1
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
    LIMIT " . (int)$per_page . " OFFSET " . (int)$offset . "
");
$stmt->execute([$_SESSION['user_id']]);
$votes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote History - TaTU Student Elections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 40px 0;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            text-align: center;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #007bff;
        }
        .stat-label {
            color: #0056b3;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .vote-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .vote-card:hover {
            transform: translateY(-2px);
        }
        .candidate-photo {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
        }
        .position-badge {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .blockchain-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .tx-hash {
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            word-break: break-all;
            background: white;
            padding: 8px 12px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        .vote-timeline {
            position: relative;
            padding-left: 30px;
        }
        .vote-timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -23px;
            top: 20px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #2ecc71;
            border: 3px solid white;
            box-shadow: 0 0 0 3px #2ecc71;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center mb-2">
                        <img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="50" class="me-3">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-history"></i> Vote History</h1>
                            <small class="text-light">Tamale Technical University Student Elections</small>
                        </div>
                    </div>
                    <p class="mb-0">Your complete voting record and transaction history</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="../index.php" class="btn btn-light">
                        <i class="fas fa-home"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container my-5">
        <!-- Statistics -->
        <div class="row mb-5">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stat-number"><?php echo $stats['total_votes']; ?></div>
                    <div class="stat-label">Total Votes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stat-number"><?php echo $stats['positions_voted']; ?></div>
                    <div class="stat-label">Positions Voted</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stat-number">1</div>
                    <div class="stat-label">Elections</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stat-number">
                        <?php echo $stats['latest_vote'] ? date('M d', strtotime($stats['latest_vote'])) : '-'; ?>
                    </div>
                    <div class="stat-label">Latest Vote</div>
                </div>
            </div>
        </div>

        <?php if ($total_votes > 0): ?>
        <!-- Vote History -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-timeline"></i> Your Voting History</h3>
            <div class="d-flex gap-2">
                <select id="positionFilter" class="form-select" style="width: auto;">
                    <option value="">All Positions</option>
                    <?php foreach (array_unique(array_column($votes, 'position')) as $position): ?>
                        <option value="<?php echo htmlspecialchars($position); ?>"><?php echo htmlspecialchars($position); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="sortOrder" class="form-select" style="width: auto;">
                    <option value="desc">Newest First</option>
                    <option value="asc">Oldest First</option>
                </select>
            </div>
        </div>
        
        <div class="vote-timeline" id="voteTimeline">
            <?php foreach ($votes as $vote): ?>
            <div class="timeline-item vote-item" data-position="<?php echo htmlspecialchars($vote['position']); ?>">
                <div class="vote-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <?php if ($vote['picture1']): ?>
                                    <img src="../uploads/<?php echo htmlspecialchars($vote['picture1']); ?>" 
                                         alt="<?php echo htmlspecialchars($vote['candidate_name']); ?>" 
                                         class="candidate-photo">
                                <?php else: ?>
                                    <div class="candidate-photo bg-secondary d-flex align-items-center justify-content-center">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <h5 class="mb-2"><?php echo htmlspecialchars($vote['candidate_name']); ?></h5>
                                <span class="position-badge"><?php echo htmlspecialchars($vote['position']); ?></span>
                                <p class="text-muted mt-2 mb-0">
                                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($vote['department']); ?>
                                    <span class="ms-3">
                                        <i class="fas fa-hashtag"></i> Ballot <?php echo htmlspecialchars($vote['ballotNo']); ?>
                                    </span>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="mb-2">
                                    <strong><?php echo date('M d, Y', strtotime($vote['created_at'])); ?></strong>
                                </div>
                                <div class="text-muted">
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('H:i A', strtotime($vote['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
                
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Vote history pagination" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>

        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="fas fa-vote-yea"></i>
            <h3>No Voting History</h3>
            <p class="lead">You haven't cast any votes yet.</p>
            <p>Participate in elections to see your voting history here.</p>
            <a href="../index.php" class="btn btn-primary btn-lg">
                <i class="fas fa-vote-yea"></i> Cast Your First Vote
            </a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Filter functionality
        document.getElementById('positionFilter').addEventListener('change', filterVotes);
        document.getElementById('sortOrder').addEventListener('change', sortVotes);
        
        function filterVotes() {
            const selectedPosition = document.getElementById('positionFilter').value;
            const voteItems = document.querySelectorAll('.vote-item');
            
            voteItems.forEach(item => {
                const itemPosition = item.getAttribute('data-position');
                if (selectedPosition === '' || itemPosition === selectedPosition) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        function sortVotes() {
            const sortOrder = document.getElementById('sortOrder').value;
            const timeline = document.getElementById('voteTimeline');
            const items = Array.from(timeline.children);
            
            items.sort((a, b) => {
                const dateA = new Date(a.querySelector('.card-body .text-end strong').textContent);
                const dateB = new Date(b.querySelector('.card-body .text-end strong').textContent);
                
                return sortOrder === 'asc' ? dateA - dateB : dateB - dateA;
            });
            
            items.forEach(item => timeline.appendChild(item));
        }
    </script>
</body>
</html>

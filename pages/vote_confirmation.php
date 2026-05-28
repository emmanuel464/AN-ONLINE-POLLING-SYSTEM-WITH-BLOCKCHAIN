<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$auth = new AuthManager();
$user = $auth->getCurrentUser();
$db = new Database();

// Get user's vote history
$conn = $db->getConnection();
$stmt = $conn->prepare("
    SELECT v.*, c.name1 as candidate_name, c.position, c.picture1, v.created_at
    FROM votes v
    JOIN candidates c ON v.candidate_id = c.id
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$votes = $stmt->fetchAll();

// Check if user has voted
$has_voted = count($votes) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote Confirmation - TaTU Student Elections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .confirmation-header {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .confirmation-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: checkmark 0.6s ease-in-out;
        }
        @keyframes checkmark {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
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
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
        }
        .position-badge {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .vote-time {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .blockchain-hash {
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 5px;
            word-break: break-all;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            margin-bottom: 20px;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2ecc71;
        }
        .no-votes-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .no-votes-icon {
            font-size: 4rem;
            color: #6c757d;
            margin-bottom: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <?php if ($has_voted): ?>
    <!-- Success Header -->
    <div class="confirmation-header">
        <div class="container">
            <div class="d-flex align-items-center justify-content-center mb-3">
                <img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="60" class="me-3">
                <div class="confirmation-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <h1 class="display-4 mb-3">Vote Confirmed!</h1>
            <p class="lead mb-0">Thank you for participating in the TaTU Student Elections</p>
            <p class="mb-0">Your vote has been securely recorded on the blockchain</p>
        </div>
    </div>

    <div class="container my-5">
        <!-- Vote Summary -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stat-number"><?php echo count($votes); ?></div>
                    <div class="text-muted">Positions Voted</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stat-number">
                        <i class="fas fa-shield-alt text-success"></i>
                    </div>
                    <div class="text-muted">Blockchain Secured</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="stat-number">
                        <?php echo date('M d, Y', strtotime($votes[0]['created_at'])); ?>
                    </div>
                    <div class="text-muted">Vote Date</div>
                </div>
            </div>
        </div>

        <!-- Your Votes -->
        <div class="row">
            <div class="col-12">
                <h3 class="mb-4"><i class="fas fa-vote-yea text-primary"></i> Your Votes</h3>
                
                <?php foreach ($votes as $vote): ?>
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
                                <p class="vote-time mt-2 mb-0">
                                    <i class="fas fa-clock"></i>
                                    Voted on <?php echo date('M d, Y \a\t H:i', strtotime($vote['created_at'])); ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <div class="text-end">
                                    <div class="mb-2">
                                        <small class="text-muted">Transaction Hash:</small>
                                    </div>
                                    <div class="blockchain-hash">
                                        <?php if ($vote['tx_hash']): ?>
                                            <a href="https://etherscan.io/tx/<?php echo htmlspecialchars($vote['tx_hash']); ?>" 
                                               target="_blank" class="text-decoration-none">
                                                <?php echo substr($vote['tx_hash'], 0, 20) . '...'; ?>
                                                <i class="fas fa-external-link-alt ms-1"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Processing...</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Security Information -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <h5><i class="fas fa-shield-alt text-success"></i> Security & Transparency</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-lock text-primary me-3 fs-4"></i>
                                    <div>
                                        <strong>Encrypted</strong>
                                        <br>
                                        <small class="text-muted">Your vote is encrypted and secure</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-link text-primary me-3 fs-4"></i>
                                    <div>
                                        <strong>Blockchain</strong>
                                        <br>
                                        <small class="text-muted">Recorded on immutable ledger</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-eye text-primary me-3 fs-4"></i>
                                    <div>
                                        <strong>Verifiable</strong>
                                        <br>
                                        <small class="text-muted">Publicly auditable results</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- No Votes Yet -->
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="no-votes-card">
                    <div class="no-votes-icon">
                        <i class="fas fa-ballot-check"></i>
                    </div>
                    <h3 class="mb-3">No Votes Cast Yet</h3>
                    <p class="text-muted mb-4">You haven't participated in any elections yet. Your voice matters!</p>
                    <a href="../index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-vote-yea"></i> Cast Your Vote
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="container mb-5">
        <div class="text-center">
            <a href="../index.php" class="btn btn-outline-primary me-3">
                <i class="fas fa-home"></i> Back to Home
            </a>
            <a href="results.php" class="btn btn-primary me-3">
                <i class="fas fa-chart-bar"></i> View Results
            </a>
            <a href="vote_history.php" class="btn btn-outline-secondary">
                <i class="fas fa-history"></i> Vote History
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-refresh blockchain confirmation status
        document.addEventListener('DOMContentLoaded', function() {
            // Check for pending transactions every 30 seconds
            setInterval(checkPendingTransactions, 30000);
        });
        
        async function checkPendingTransactions() {
            const pendingElements = document.querySelectorAll('.blockchain-hash .text-muted');
            
            if (pendingElements.length > 0) {
                try {
                    const response = await fetch('../api/check_transactions.php');
                    const data = await response.json();
                    
                    if (data.success && data.updated) {
                        // Refresh page to show updated transaction hashes
                        window.location.reload();
                    }
                } catch (error) {
                    console.error('Error checking transactions:', error);
                }
            }
        }
        
        // Copy transaction hash to clipboard
        document.querySelectorAll('.blockchain-hash a').forEach(link => {
            link.addEventListener('click', function(e) {
                if (e.ctrlKey || e.metaKey) {
                    e.preventDefault();
                    navigator.clipboard.writeText(this.textContent.replace('...', ''));
                    
                    // Show tooltip or toast
                    const toast = document.createElement('div');
                    toast.className = 'toast align-items-center text-white bg-success border-0 position-fixed';
                    toast.style.top = '20px';
                    toast.style.right = '20px';
                    toast.style.zIndex = '9999';
                    toast.innerHTML = `
                        <div class="d-flex">
                            <div class="toast-body">
                                Transaction hash copied to clipboard!
                            </div>
                        </div>
                    `;
                    
                    document.body.appendChild(toast);
                    
                    setTimeout(() => {
                        toast.remove();
                    }, 3000);
                }
            });
        });
    </script>
</body>
</html>

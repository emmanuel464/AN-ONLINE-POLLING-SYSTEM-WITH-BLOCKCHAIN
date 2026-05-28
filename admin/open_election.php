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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $election_type = $input['election_type'] ?? 'SRC';
    $department = $input['department'] ?? null;

    try {
        $starts_at = date('Y-m-d H:i:s');
        
        // Close any existing active elections first
        $conn->prepare("UPDATE elections SET status = 'closed' WHERE status = 'active'")->execute();
        
        // Create new active election
        $stmt = $conn->prepare("INSERT INTO elections (election_type, department, starts_at, status) VALUES (?, ?, ?, 'active')");
        $stmt->execute([$election_type, $department, $starts_at]);
        
        echo json_encode(['success' => true, 'message' => 'Election opened successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to open election: ' . $e->getMessage()]);
    }
    exit();
}

// For GET requests, show current status
$status = 'closed';
try {
    $stmt = $conn->query("SELECT status FROM elections WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $status = $row ? $row['status'] : 'closed';
} catch (PDOException $e) {
    $status = 'unknown';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Election - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="../config/contract_config.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web3@1.8.0/dist/web3.min.js"></script>
    <script src="../assets/js/web3.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h2><i class="fas fa-door-open"></i> Open Election</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>What this does:</strong>
            <ul class="mt-2 mb-0">
                <li>Starts a new blockchain election session</li>
                <li>Resets all vote counts to zero</li>
                <li>Allows all users to vote again</li>
                <li>Updates database election status</li>
            </ul>
        </div>
        
        <div class="card p-3 mb-3">
            <strong>Current Election Status:</strong> <?php echo ucfirst($status); ?>
            <br>
            <strong>Total Votes in Database:</strong> <?php echo $total_votes; ?>
        </div>
        
        <div class="text-center">
            <button onclick="openElection()" class="btn btn-success btn-lg me-3">
                <i class="fas fa-door-open"></i> Open New Election
            </button>
            <a href="../index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Back to Home
            </a>
        </div>
        
        <div id="result" class="mt-4" style="display: none;"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        async function openElection() {
            const resultDiv = document.getElementById('result');
            
            try {
                // Show loading
                resultDiv.style.display = 'block';
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Starting new blockchain election session...
                    </div>
                `;
                
                // Initialize Web3 if needed
                if (!window.web3 || !window.contract) {
                    if (typeof window.ethereum !== 'undefined') {
                        await window.ethereum.request({ method: 'eth_requestAccounts' });
                        window.web3 = new Web3(window.ethereum);
                    } else {
                        window.web3 = new Web3(contractConfig.networks.ganache.rpcUrl);
                    }
                    
                    window.contract = new window.web3.eth.Contract(contractConfig.contractABI, contractConfig.contractAddress);
                    const accounts = await window.web3.eth.getAccounts();
                    window.userAccount = accounts[0];
                }
                
                // Call the smart contract function to start new election
                const receipt = await window.contract.methods.startNewElection().send({
                    from: window.userAccount
                });
                
                // Get the new election ID
                const electionInfo = await window.contract.methods.getCurrentElectionInfo().call();
                const newElectionId = electionInfo.electionId || electionInfo[0];
                
                // Update database election status
                const dbResponse = await fetch('', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        election_type: 'SRC',
                        blockchain_election_id: newElectionId
                    })
                });
                
                // Show success
                resultDiv.innerHTML = `
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Success!</strong> New election session started successfully!
                        <br><small><strong>Transaction:</strong> ${receipt.transactionHash}</small>
                        <br><small><strong>New Election ID:</strong> ${newElectionId}</small>
                        <br><br>
                        <strong>✅ Users can now vote again with the same wallet addresses!</strong>
                        <br><small>The blockchain has created a new election session, resetting all voting restrictions.</small>
                    </div>
                `;
                
                // Refresh page after 3 seconds to show updated status
                setTimeout(() => {
                    window.location.reload();
                }, 3000);
                
            } catch (error) {
                console.error('Error opening election:', error);
                resultDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Error:</strong> ${error.message}
                        <br><small>Make sure you're connected to MetaMask and have admin privileges.</small>
                    </div>
                `;
            }
        }
    </script>
</body>
</html>
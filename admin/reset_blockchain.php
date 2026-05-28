<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();

// Get all candidates from database
$stmt = $conn->query("SELECT id, name1, position, position_on_ballot FROM candidates ORDER BY position, position_on_ballot");
$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Blockchain - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="../config/contract_config.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web3@1.8.0/dist/web3.min.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h2><i class="fas fa-refresh"></i> Reset Blockchain & Start Fresh</h2>
        
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>This will:</strong>
            <ul class="mt-2 mb-0">
                <li>Start a completely new election session</li>
                <li>Reset all voting records</li>
                <li>Clear and re-add all candidates properly</li>
                <li>Fix the "already voted" issue</li>
            </ul>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h5>Database Candidates to Sync</h5>
            </div>
            <div class="card-body">
                <?php foreach ($candidates as $candidate): ?>
                    <div class="mb-2">
                        <strong>ID:</strong> <?php echo $candidate['id']; ?> | 
                        <strong>Name:</strong> <?php echo htmlspecialchars($candidate['name1']); ?> | 
                        <strong>Position:</strong> <?php echo htmlspecialchars($candidate['position']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="text-center">
            <button onclick="resetAndSync()" class="btn btn-danger btn-lg">
                <i class="fas fa-refresh"></i> Reset Blockchain & Start New Election
            </button>
        </div>

        <div id="result" class="mt-4" style="display: none;"></div>
    </div>

    <script>
        const candidates = <?php echo json_encode($candidates); ?>;
        
        async function resetAndSync() {
            const resultDiv = document.getElementById('result');
            
            try {
                resultDiv.style.display = 'block';
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Connecting to blockchain...
                    </div>
                `;

                // Initialize Web3
                if (typeof window.ethereum !== 'undefined') {
                    await window.ethereum.request({ method: 'eth_requestAccounts' });
                    window.web3 = new Web3(window.ethereum);
                } else {
                    window.web3 = new Web3(contractConfig.networks.ganache.rpcUrl);
                }
                
                window.contract = new window.web3.eth.Contract(contractConfig.contractABI, contractConfig.contractAddress);
                const accounts = await window.web3.eth.getAccounts();
                window.userAccount = accounts[0];

                // Step 1: Start new election (this resets votes)
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Step 1: Starting new election session...
                    </div>
                `;

                const newElectionReceipt = await window.contract.methods.startNewElection().send({
                    from: window.userAccount
                });

                // Get new election ID
                const electionInfo = await window.contract.methods.getCurrentElectionInfo().call();
                const newElectionId = electionInfo.electionId || electionInfo[0];

                // Step 2: Clear existing candidates (if possible)
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Step 2: Clearing old candidates...
                    </div>
                `;

                // Try to clear candidates (this might not exist in your contract)
                try {
                    await window.contract.methods.clearAllCandidates().send({
                        from: window.userAccount
                    });
                } catch (e) {
                    console.log('Clear candidates not available, continuing...');
                }

                // Step 3: Add candidates properly
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Step 3: Adding candidates to blockchain...
                    </div>
                `;

                let results = [];
                let successCount = 0;

                for (let candidate of candidates) {
                    try {
                        console.log(`Adding candidate: ID=${candidate.id}, Name=${candidate.name1}, Position=${candidate.position}`);
                        
                        const receipt = await window.contract.methods.addCandidate(
                            candidate.position,           // _position
                            candidate.name1,              // _name1  
                            "",                           // _picture1 (empty string)
                            candidate.department || "",   // _department
                            candidate.position_on_ballot.toString()  // _ballotNo
                        ).send({
                            from: window.userAccount
                        });
                        
                        results.push(`✅ ${candidate.name1} for ${candidate.position} - Added successfully`);
                        successCount++;
                    } catch (error) {
                        if (error.message.includes('Candidate already exists')) {
                            results.push(`ℹ️ ${candidate.name1} for ${candidate.position} - Already exists`);
                            successCount++;
                        } else {
                            results.push(`❌ ${candidate.name1} for ${candidate.position} - Error: ${error.message}`);
                            console.error('Add candidate error:', error);
                        }
                    }
                }

                // Show final results
                resultDiv.innerHTML = `
                    <div class="alert alert-success">
                        <h5><i class="fas fa-check-circle"></i> Reset Complete!</h5>
                        <p><strong>New Election ID:</strong> ${newElectionId}</p>
                        <p><strong>Candidates Processed:</strong> ${successCount}/${candidates.length}</p>
                        <hr>
                        <div style="max-height: 300px; overflow-y: auto;">
                            ${results.map(result => `<div>${result}</div>`).join('')}
                        </div>
                        <hr>
                        <div class="alert alert-success">
                            <strong>🎉 You can now vote for all positions!</strong>
                            <br>All voting restrictions have been reset.
                        </div>
                    </div>
                `;

            } catch (error) {
                console.error('Reset failed:', error);
                resultDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Reset Failed:</strong> ${error.message}
                    </div>
                `;
            }
        }
    </script>
</body>
</html>

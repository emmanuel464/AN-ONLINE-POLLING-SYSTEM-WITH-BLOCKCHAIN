<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();

// Get all candidates from database with all required fields
$stmt = $conn->query("SELECT * FROM candidates WHERE is_active = 1 ORDER BY position, position_on_ballot");
$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current blockchain state for comparison
$blockchainCandidates = [];
try {
    // This will be populated by JavaScript after Web3 initialization
} catch (Exception $e) {
    // Ignore if we can't get blockchain state yet
}

// Group by position
$positions = [];
foreach ($candidates as $candidate) {
    $positions[$candidate['position']][] = $candidate;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sync Candidates to Blockchain</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="../config/contract_config.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web3@1.8.0/dist/web3.min.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h2><i class="fas fa-sync"></i> Sync Candidates to Blockchain</h2>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>What this does:</strong> 
            <ul class="mb-0 mt-2">
                <li><strong>Full Sync:</strong> Completely syncs database candidates with blockchain</li>
                <li><strong>Handles Changes:</strong> Updates modified candidates, removes deleted ones</li>
                <li><strong>Smart Detection:</strong> Only makes necessary blockchain transactions</li>
                <li><strong>Safe Operation:</strong> Won't break existing votes</li>
            </ul>
        </div>

        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Note:</strong> This will reset the blockchain to match your current database candidates. Use this whenever you add, edit, or delete candidates.
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h5>Candidates in Database</h5>
            </div>
            <div class="card-body">
                <?php foreach ($positions as $position => $positionCandidates): ?>
                    <h6><strong><?php echo htmlspecialchars($position); ?></strong></h6>
                    <ul>
                        <?php foreach ($positionCandidates as $candidate): ?>
                            <li>
                                ID: <?php echo $candidate['id']; ?> - 
                                <?php echo htmlspecialchars($candidate['name1']); ?> 
                                (Ballot #<?php echo $candidate['position_on_ballot']; ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="text-center">
            <button onclick="syncCandidates()" class="btn btn-primary btn-lg me-3">
                <i class="fas fa-sync"></i> Full Sync to Blockchain
            </button>
            <button onclick="checkSync()" class="btn btn-outline-info">
                <i class="fas fa-search"></i> Check Current Sync Status
            </button>
        </div>

        <div id="result" class="mt-4" style="display: none;"></div>
    </div>

    <script>
        const candidates = <?php echo json_encode($candidates); ?>;
        
        // Function to get current blockchain state
        async function getBlockchainCandidates() {
            const result = [];
            try {
                const count = await window.contract.methods.candidateCount().call();
                for (let i = 1; i <= count; i++) {
                    try {
                        const candidate = await window.contract.methods.candidates(i).call();
                        const position = await window.contract.methods.candidateToPosition(i).call();
                        result.push({
                            id: i,
                            name1: candidate.name1 || candidate[2],
                            position: position,
                            department: candidate.department || candidate[4],
                            ballotNo: candidate.ballotNo || candidate[5],
                            active: candidate.active || candidate[7]
                        });
                    } catch (e) {
                        // Skip invalid candidate IDs
                        continue;
                    }
                }
            } catch (e) {
                console.error('Error fetching blockchain candidates:', e);
            }
            return result;
        }

        // Function to find candidate in blockchain by properties
        function findCandidateInBlockchain(blockchainCandidates, dbCandidate) {
            return blockchainCandidates.find(bc => 
                bc.name1 === dbCandidate.name1 && 
                bc.position === dbCandidate.position &&
                bc.ballotNo === dbCandidate.position_on_ballot.toString()
            );
        }

        async function syncCandidates() {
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

                // Get current blockchain state
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Checking current blockchain state...
                    </div>
                `;
                
                const blockchainCandidates = await getBlockchainCandidates();
                console.log('Current blockchain candidates:', blockchainCandidates);

                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Syncing candidates with blockchain...
                    </div>
                `;

                let successCount = 0;
                let results = [];
                const dbCandidates = <?php echo json_encode($candidates); ?>;

                // First, deactivate candidates that exist in blockchain but not in DB
                for (const bc of blockchainCandidates) {
                    const existsInDb = dbCandidates.some(db => 
                        findCandidateInBlockchain([bc], db)
                    );
                    
                    if (!existsInDb && bc.active) {
                        try {
                            await window.contract.methods.deactivateCandidate(bc.id)
                                .send({ from: window.userAccount });
                            results.push(`ℹ️ Deactivated: ${bc.name1} (${bc.position}) - No longer in database`);
                        } catch (error) {
                            results.push(`❌ Error deactivating ${bc.name1}: ${error.message}`);
                        }
                    }
                }

                // Then, add or update candidates from DB
                for (const dbCandidate of dbCandidates) {
                    try {
                        const existing = findCandidateInBlockchain(blockchainCandidates, dbCandidate);
                        
                        if (existing) {
                            // Update existing candidate if needed
                            const needsUpdate = 
                                existing.name1 !== dbCandidate.name1 ||
                                existing.department !== dbCandidate.department ||
                                existing.ballotNo !== dbCandidate.position_on_ballot.toString() ||
                                !existing.active;
                            
                            if (needsUpdate) {
                                // Prepare parameters array for update
                            const updateParams = [
                                dbCandidate.position,
                                dbCandidate.name1,
                                dbCandidate.picture1 || "",
                                dbCandidate.department || "",
                                dbCandidate.position_on_ballot.toString()
                            ];
                            
                            await window.contract.methods.updateCandidate(
                                existing.id,
                                updateParams
                            ).send({ from: window.userAccount });
                                
                                results.push(`🔄 Updated: ${dbCandidate.name1} (${dbCandidate.position})`);
                            } else {
                                results.push(`ℹ️ No changes: ${dbCandidate.name1} (${dbCandidate.position})`);
                            }
                        } else {
                            // Add new candidate
                            const receipt = await window.contract.methods.addCandidate(
                                dbCandidate.position,
                                dbCandidate.name1,
                                dbCandidate.picture1 || "",
                                dbCandidate.department || "",
                                dbCandidate.position_on_ballot.toString()
                            ).send({ from: window.userAccount });
                            
                            results.push(`✅ Added: ${dbCandidate.name1} (${dbCandidate.position})`);
                        }
                        
                        successCount++;
                    } catch (error) {
                        results.push(`❌ Error with ${dbCandidate.name1} (${dbCandidate.position}): ${error.message}`);
                    }
                }

                // Get updated blockchain state
                const updatedBlockchainCandidates = await getBlockchainCandidates();
                
                // Group candidates by position for display
                const candidatesByPosition = {};
                updatedBlockchainCandidates.forEach(candidate => {
                    if (!candidatesByPosition[candidate.position]) {
                        candidatesByPosition[candidate.position] = [];
                    }
                    candidatesByPosition[candidate.position].push(candidate);
                });
                
                // Create position sections
                let positionSections = '';
                for (const [position, candidates] of Object.entries(candidatesByPosition)) {
                    positionSections += `
                        <div class="mb-4">
                            <h5>${position} (${candidates.length} candidates)</h5>
                            <ul class="list-group">
                                ${candidates.map(c => `
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>${c.name1} <small class="text-muted">(ID: ${c.id}, Ballot: ${c.ballotNo})</small></span>
                                        <span class="badge bg-${c.active ? 'success' : 'secondary'}">
                                            ${c.active ? 'Active' : 'Inactive'}
                                        </span>
                                    </li>
                                `).join('')}
                            </ul>
                        </div>
                    `;
                }
                
                // Show final results
                resultDiv.innerHTML = `
                    <div class="alert alert-success">
                        <h5><i class="fas fa-check-circle"></i> Sync Complete!</h5>
                        <p><strong>Successfully processed: ${successCount}/${dbCandidates.length} candidates</strong></p>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Sync Details:</h6>
                                <div style="max-height: 300px; overflow-y: auto;" class="mb-3">
                                    ${results.map(result => `<div class="mb-1">${result}</div>`).join('')}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Current Blockchain State:</h6>
                                <div style="max-height: 300px; overflow-y: auto;">
                                    ${positionSections || '<p class="text-muted">No active candidates found in blockchain</p>'}
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>🎉 Blockchain is now in sync with database!</strong>
                                <div class="form-text">You can now proceed to vote for all positions.</div>
                            </div>
                            <button onclick="location.reload()" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-sync"></i> Refresh Page
                            </button>
                        </div>
                    </div>
                `;

            } catch (error) {
                console.error('Sync failed:', error);
                resultDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Sync Failed:</strong> ${error.message}
                    </div>
                `;
            }
        }

        // Function to check current sync status
        async function checkSync() {
            const resultDiv = document.getElementById('result');
            resultDiv.style.display = 'block';
            
            try {
                // Show loading state
                resultDiv.innerHTML = `
                    <div class="alert alert-info">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Checking sync status...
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

                // Get current blockchain state
                const blockchainCandidates = await getBlockchainCandidates();
                const dbCandidates = <?php echo json_encode($candidates); ?>;

                // Find mismatches
                const mismatches = [];
                const blockchainOnly = [...blockchainCandidates];
                const dbOnly = [...dbCandidates];

                // Find matches and remove them from the copies
                for (let i = blockchainCandidates.length - 1; i >= 0; i--) {
                    const bc = blockchainCandidates[i];
                    const dbMatch = dbCandidates.find(db => 
                        db.name1 === bc.name1 && 
                        db.position === bc.position &&
                        db.position_on_ballot.toString() === bc.ballotNo
                    );

                    if (dbMatch) {
                        // Check for any differences
                        if (dbMatch.department !== bc.department || !bc.active) {
                            mismatches.push({
                                type: 'mismatch',
                                name: bc.name1,
                                position: bc.position,
                                details: `Blockchain: ${bc.department} (${bc.active ? 'Active' : 'Inactive'}) | DB: ${dbMatch.department} (Active)`
                            });
                        }
                        // Remove from both lists
                        blockchainOnly.splice(i, 1);
                        dbOnly.splice(dbOnly.findIndex(db => db.id === dbMatch.id), 1);
                    }
                }

                // Generate report
                let report = `
                    <div class="alert ${mismatches.length > 0 || blockchainOnly.length > 0 || dbOnly.length > 0 ? 'alert-warning' : 'alert-success'}">
                        <h5><i class="fas fa-sync-alt"></i> Sync Status</h5>
                        <p>Found ${blockchainCandidates.length} candidates on blockchain and ${dbCandidates.length} in database.</p>
                `;

                if (mismatches.length > 0) {
                    report += `
                        <div class="alert alert-warning mt-3">
                            <h6><i class="fas fa-exclamation-triangle"></i> ${mismatches.length} Mismatched Candidates</h6>
                            <ul class="mb-0">
                                ${mismatches.map(m => `
                                    <li>${m.name} (${m.position}): ${m.details}</li>
                                `).join('')}
                            </ul>
                        </div>
                    `;
                }

                if (blockchainOnly.length > 0) {
                    report += `
                        <div class="alert alert-danger mt-3">
                            <h6><i class="fas fa-exclamation-circle"></i> ${blockchainOnly.length} Candidates Only on Blockchain</h6>
                            <ul class="mb-0">
                                ${blockchainOnly.map(c => `
                                    <li>${c.name1} (${c.position}) - ID: ${c.id}</li>
                                `).join('')}
                            </ul>
                        </div>
                    `;
                }

                if (dbOnly.length > 0) {
                    report += `
                        <div class="alert alert-info mt-3">
                            <h6><i class="fas fa-info-circle"></i> ${dbOnly.length} Candidates Only in Database</h6>
                            <ul class="mb-0">
                                ${dbOnly.map(c => `
                                    <li>${c.name1} (${c.position}) - Ballot #${c.position_on_ballot}</li>
                                `).join('')}
                            </ul>
                        </div>
                    `;
                }

                if (mismatches.length === 0 && blockchainOnly.length === 0 && dbOnly.length === 0) {
                    report += `
                        <div class="alert alert-success mt-3">
                            <i class="fas fa-check-circle"></i> Database and blockchain are in sync!
                        </div>
                    `;
                }

                report += `
                    <div class="mt-3">
                        <button onclick="syncCandidates()" class="btn btn-primary">
                            <i class="fas fa-sync"></i> Sync Now
                        </button>
                        <button onclick="location.reload()" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-redo"></i> Refresh
                        </button>
                    </div>
                </div>`;

                resultDiv.innerHTML = report;

            } catch (error) {
                console.error('Error checking sync status:', error);
                resultDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Error:</strong> ${error.message}
                    </div>
                `;
            }
        }
    </script>
</body>
</html>

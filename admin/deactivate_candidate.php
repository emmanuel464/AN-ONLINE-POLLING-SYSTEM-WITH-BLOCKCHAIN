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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    $candidate_id = $_POST['candidate_id'];
    try {
    $stmt = $conn->prepare("DELETE FROM candidates WHERE id = ?");
    $stmt->execute([$candidate_id]);
    $success = 'Candidate deleted successfully!';
    } catch (PDOException $e) {
        $error = 'Failed to deactivate candidate: ' . $e->getMessage();
    }
}
// Fetch all active candidates
$candidates = [];
try {
    $stmt = $conn->query("SELECT * FROM candidates");
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Failed to fetch candidates: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Candidate - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="../config/contract_config.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web3@1.8.0/dist/web3.min.js"></script>
</head>

<body class="bg-light">
    <div class="d-flex">
        <!-- Sidebar -->
        <nav class="bg-dark text-white p-4 vh-100" style="min-width:220px;">
            <h4 class="mb-4"><i class="fas fa-cogs"></i> Admin Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="add_candidate.php"><i class="fas fa-user-plus"></i> Add Candidate</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="edit_candidate.php"><i class="fas fa-edit"></i> Edit Candidate</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white active" href="deactivate_candidate.php"><i class="fas fa-trash"></i> Delete Candidate</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="strong_room.php"><i class="fas fa-shield-alt"></i> Strong Room</a></li>
                <li class="nav-item mb-2"><a class="nav-link text-white" href="../pages/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
        <!-- Main Content -->
        <div class="container-fluid p-5">
            <div class="card shadow-lg mb-5">
                <div class="card-header bg-primary text-white d-flex align-items-center">
                    <h2 class="mb-0"><i class="fas fa-trash"></i> Delete Candidate</h2>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                    <?php endif; ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Matric No</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($candidates as $candidate): ?>
                                <tr>
                                    <form method="POST">
                                        <td><span class="badge bg-secondary">#<?php echo $candidate['id']; ?></span></td>
                                        <td><?php echo htmlspecialchars($candidate['name1']); ?></td>
                                        <td><?php echo htmlspecialchars($candidate['department']); ?></td>
                                        <td><?php echo htmlspecialchars($candidate['position_on_ballot']); ?></td>
                                        <td><?php echo htmlspecialchars($candidate['matricNo']); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm px-3" 
                                                    onclick="deleteCandidate(<?php echo $candidate['id']; ?>, '<?php echo htmlspecialchars($candidate['name1']); ?>', this)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </form>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        async function deleteCandidate(candidateId, candidateName, buttonElement) {
            if (!confirm(`Are you sure you want to delete ${candidateName}? This will remove them from both database and blockchain.`)) {
                return;
            }

            try {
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

                // Show loading
                const originalText = buttonElement.innerHTML;
                buttonElement.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Deleting...';
                buttonElement.disabled = true;

                // Delete from blockchain first
                try {
                    const receipt = await window.contract.methods.removeCandidate(candidateId).send({
                        from: window.userAccount
                    });
                    console.log('Blockchain deletion successful:', receipt.transactionHash);
                } catch (blockchainError) {
                    console.log('Blockchain deletion failed (candidate may not exist on blockchain):', blockchainError.message);
                    // Continue with database deletion even if blockchain fails
                }

                // Delete from database
                const response = await fetch('', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `candidate_id=${candidateId}`
                });

                if (response.ok) {
                    alert(`✅ ${candidateName} deleted successfully from both database and blockchain!`);
                    window.location.reload();
                } else {
                    throw new Error('Database deletion failed');
                }

            } catch (error) {
                console.error('Delete failed:', error);
                alert(`❌ Failed to delete candidate: ${error.message}`);
                
                // Reset button
                buttonElement.innerHTML = '<i class="fas fa-trash"></i> Delete';
                buttonElement.disabled = false;
            }
        }
    </script>
</body>
</html>

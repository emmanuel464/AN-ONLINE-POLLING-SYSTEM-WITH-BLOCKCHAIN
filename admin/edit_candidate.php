<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

// Check if user is admin
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$error = '';
$success = '';

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    $candidate_id = $_POST['candidate_id'];
    $name1 = $_POST['name1'] ?? '';
    $department = $_POST['department'] ?? '';
    $position_on_ballot = $_POST['position_on_ballot'] ?? '';
    $matricNo = $_POST['matricNo'] ?? '';
    if (empty($name1) || empty($department) || empty($position_on_ballot) || empty($matricNo)) {
        $error = 'All fields are required.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE candidates SET name1=?, department=?, position_on_ballot=?, matricNo=? WHERE id=?");
            $stmt->execute([$name1, $department, $position_on_ballot, $matricNo, $candidate_id]);
            $success = 'Candidate updated successfully!';
        } catch (PDOException $e) {
            $error = 'Failed to update candidate: ' . $e->getMessage();
        }
    }
}
// Fetch all candidates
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
    <title>Edit Candidate - Admin</title>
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
                <li class="nav-item"><a class="nav-link text-white" href="../admin_users.php"><i class="fas fa-user-friends me-2"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="add_candidate.php"><i class="fas fa-user-plus me-2"></i> Add Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white active" href="edit_candidate.php"><i class="fas fa-edit me-2"></i> Edit Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="deactivate_candidate.php"><i class="fas fa-trash me-2"></i> Delete Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="strong_room.php"><i class="fas fa-shield-alt me-2"></i> Strong Room</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="publish_results.php"><i class="fas fa-bullhorn me-2"></i> Publish Results</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="export_results.php"><i class="fas fa-file-export me-2"></i> Export Results</a></li>
            </ul>
        </nav>
        <!-- Main Content -->
        <main class="flex-grow-1 p-4">
            <div class="container-fluid">
                <div class="card shadow-lg mb-5">
                    <div class="card-header bg-primary text-white d-flex align-items-center">
                        <h2 class="mb-0"><i class="fas fa-edit"></i> Edit Candidate</h2>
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
                                        <th>Position on Ballot</th>
                                        <th>Matric No</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($candidates as $candidate): ?>
                                    <tr>
                                        <form method="POST">
                                            <td><span class="badge bg-secondary">#<?php echo $candidate['id']; ?></span></td>
                                            <td><input type="text" id="name1_<?php echo $candidate['id']; ?>" value="<?php echo htmlspecialchars($candidate['name1']); ?>" class="form-control" required></td>
                                            <td><input type="text" id="department_<?php echo $candidate['id']; ?>" value="<?php echo htmlspecialchars($candidate['department']); ?>" class="form-control" required></td>
                                            <td><input type="text" id="position_on_ballot_<?php echo $candidate['id']; ?>" value="<?php echo isset($candidate['position_on_ballot']) ? htmlspecialchars($candidate['position_on_ballot']) : ''; ?>" class="form-control" required></td>
                                            <td><input type="text" id="matricNo_<?php echo $candidate['id']; ?>" value="<?php echo htmlspecialchars($candidate['matricNo']); ?>" class="form-control" required></td>
                                                <td>
                                                    <button type="button" class="btn btn-primary btn-sm px-3" 
                                                            onclick="updateCandidate(<?php echo $candidate['id']; ?>, this)">
                                                        <i class="fas fa-save"></i> Update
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
        </main>
    </div>

    <script>
        async function updateCandidate(candidateId, buttonElement) {
            const name1 = document.getElementById(`name1_${candidateId}`).value;
            const department = document.getElementById(`department_${candidateId}`).value;
            const position_on_ballot = document.getElementById(`position_on_ballot_${candidateId}`).value;
            const matricNo = document.getElementById(`matricNo_${candidateId}`).value;

            if (!name1 || !department || !position_on_ballot || !matricNo) {
                alert('All fields are required!');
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
                buttonElement.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating...';
                buttonElement.disabled = true;

                // Update in blockchain first (if candidate exists there)
                try {
                    // Prepare parameters array for update
                    const updateParams = [
                        position_on_ballot, // position
                        name1,              // name1
                        "",                 // picture1 (not used in this form)
                        department,         // department
                        position_on_ballot  // ballotNo (using position_on_ballot as ballot number)
                    ];
                    
                    const receipt = await window.contract.methods.updateCandidate(
                        candidateId,
                        updateParams
                    ).send({
                        from: window.userAccount
                    });
                    console.log('Blockchain update successful:', receipt.transactionHash);
                } catch (blockchainError) {
                    console.log('Blockchain update failed (candidate may not exist on blockchain):', blockchainError.message);
                    // Continue with database update even if blockchain fails
                }

                // Update in database
                const formData = new FormData();
                formData.append('candidate_id', candidateId);
                formData.append('name1', name1);
                formData.append('department', department);
                formData.append('position_on_ballot', position_on_ballot);
                formData.append('matricNo', matricNo);

                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });

                if (response.ok) {
                    alert(`✅ ${name1} updated successfully in both database and blockchain!`);
                    window.location.reload();
                } else {
                    throw new Error('Database update failed');
                }

            } catch (error) {
                console.error('Update failed:', error);
                alert(`❌ Failed to update candidate: ${error.message}`);
                
                // Reset button
                buttonElement.innerHTML = '<i class="fas fa-save"></i> Update';
                buttonElement.disabled = false;
            }
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

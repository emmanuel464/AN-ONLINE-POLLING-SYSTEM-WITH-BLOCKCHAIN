<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

// Check if user is admin
$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $scope = $_POST['scope'] ?? 'SRC';
    $position = $_POST['position'] ?? '';
    $name1 = $_POST['name1'] ?? '';
    $department = $_POST['department'] ?? '';
    $position_on_ballot = $_POST['position_on_ballot'] ?? '';
    $matricNo = $_POST['matricNo'] ?? '';
    $picture1 = '';
    if (isset($_FILES['picture1']) && $_FILES['picture1']['error'] === UPLOAD_ERR_OK) {
        $uploads_dir = '../assets/images/candidates';
        if (!is_dir($uploads_dir)) {
            mkdir($uploads_dir, 0777, true);
        }
        $picture1 = $uploads_dir . '/' . uniqid() . '_' . basename($_FILES['picture1']['name']);
        move_uploaded_file($_FILES['picture1']['tmp_name'], $picture1);
    }
    // Changed: department is optional for both scopes; do not require it only for DEPARTMENT
    if (empty($position) || empty($name1) || empty($position_on_ballot) || empty($matricNo) || empty($picture1)) {
        $error = 'All fields are required.';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        try {
            // IMPORTANT: Get the next candidate ID from the blockchain to stay in sync
            // For now, just insert into DB - candidate must be added to blockchain separately
            // In future, this should call blockchain addCandidate first
            
            $stmt = $conn->prepare("INSERT INTO candidates (position, name1, picture1, department, position_on_ballot, matricNo, scope) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$position, $name1, $picture1, $department, $position_on_ballot, $matricNo, $scope]);
            $candidateId = $conn->lastInsertId();
            
            $success = 'Candidate added to database (ID: ' . $candidateId . '). Now add to blockchain via admin panel.';

            // Email notifications disabled - no longer notify students when candidates are added
            // require_once '../utils/notifications.php';
            // $notified = NotificationSystem::notifyCandidateAdded($scope, $scope === 'DEPARTMENT' ? $department : null, $name1);

        } catch (PDOException $e) {
            $error = 'Failed to add candidate: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Candidate - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Web3 and wallet libraries -->
    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script src="https://unpkg.com/@walletconnect/web3-provider@1.8.0/dist/umd/index.min.js"></script>
    <script src="../config/contract_config.js"></script>
    <script src="../assets/js/web3.js"></script>
</head>
<body class="bg-light">
    <div class="d-flex">
        <!-- Sidebar -->
        <nav class="bg-dark text-white p-4 vh-100" style="min-width:220px;">
            <h4 class="mb-4"><i class="fas fa-cogs"></i> Admin Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item mb-2"><a class="nav-link text-white" href="../index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="../admin_users.php"><i class="fas fa-user-friends me-2"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link text-white active" href="add_candidate.php"><i class="fas fa-user-plus me-2"></i> Add Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="edit_candidate.php"><i class="fas fa-edit me-2"></i> Edit Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="deactivate_candidate.php"><i class="fas fa-trash me-2"></i> Delete Candidate</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="strong_room.php"><i class="fas fa-shield-alt me-2"></i> Strong Room</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="publish_results.php"><i class="fas fa-bullhorn me-2"></i> Publish Results</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="export_results.php"><i class="fas fa-file-export me-2"></i> Export Results</a></li>
                <li class="nav-item"><a class="nav-link text-white" href="turnout_chart.php"><i class="fas fa-chart-bar me-2"></i> Voter Turnout Chart</a></li>
            </ul>
        </nav>
        <!-- Main Content -->
        <main class="flex-grow-1 p-4">
            <div class="container-fluid">
                <div class="card shadow-lg mb-5">
                    <div class="card-header bg-primary text-white d-flex align-items-center">
                        <h2 class="mb-0"><i class="fas fa-user-plus"></i> Add Candidate</h2>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                        <?php endif; ?>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="position" class="form-label">Position</label>
                                    <input type="text" class="form-control" id="position" name="position" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="name1" class="form-label">Candidate Name</label>
                                    <input type="text" class="form-control" id="name1" name="name1" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="department" class="form-label">Department</label>
                                    <input type="text" class="form-control" id="department" name="department" <?php echo 'value=""'; ?> >
                                </div>
                                <div class="col-md-6">
                                    <label for="position_on_ballot" class="form-label">Position on Ballot</label>
                                    <input type="text" class="form-control" id="position_on_ballot" name="position_on_ballot" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="matricNo" class="form-label">Matric Number</label>
                                    <input type="text" class="form-control" id="matricNo" name="matricNo" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="picture1" class="form-label">Candidate Picture</label>
                                    <input type="file" class="form-control" id="picture1" name="picture1" accept="image/*" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="scope" class="form-label">Election Scope</label>
                                    <select class="form-control" id="scope" name="scope">
                                        <option value="SRC">SRC</option>
                                        <option value="DEPARTMENT">Departmental</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-4">
                                <button type="button" class="btn btn-primary px-4" onclick="submitCandidate();">
                                    <i class="fas fa-save"></i> Add Candidate
                                </button>
                                <a href="../index.php" class="btn btn-outline-secondary ms-2">
                                    <i class="fas fa-arrow-left"></i> Back to Home
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
                <script>
                async function submitCandidate() {
                    await initWeb3();
                    const position = document.getElementById('position').value;
                    const name = document.getElementById('name1').value;
                    const department = document.getElementById('department').value;
                    const ballotPosition = document.getElementById('position_on_ballot').value;
                    const matricNo = document.getElementById('matricNo').value;
                    const pictureInput = document.getElementById('picture1');
                    let pictureUrl = '';
                    // Optionally handle image upload here
                    try {
                        const accounts = await web3.eth.getAccounts();
                        // Solidity signature: addCandidate(string _position, string _name1, string _picture1, string _department, string _ballotNo)
                        await contract.methods.addCandidate(position, name, pictureUrl, department, ballotPosition)
                             .send({ from: accounts[0] })
                             .on('transactionHash', function(hash){
                                 alert('MetaMask confirmation sent! Tx Hash: ' + hash);
                             })
                             .on('receipt', function(receipt){
                                 alert('Candidate added on blockchain! Now saving to database...');
                                 // After blockchain success, save to DB via AJAX
                                 saveCandidateToDB(position, name, department, ballotPosition, matricNo, pictureInput);
                             })
                             .on('error', function(error){
                                 alert('Error: ' + error.message);
                             });
                    } catch (err) {
                        alert('Blockchain error: ' + err.message);
                    }
                }

                function saveCandidateToDB(position, name, department, ballotPosition, matricNo, pictureInput) {
                    const formData = new FormData();
                    formData.append('position', position);
                    formData.append('name1', name);
                    formData.append('department', department);
                    formData.append('position_on_ballot', ballotPosition);
                    formData.append('matricNo', matricNo);
                    if (pictureInput && pictureInput.files.length > 0) {
                        formData.append('picture1', pictureInput.files[0]);
                    }
                    fetch(window.location.pathname, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(data => {
                        alert('Candidate saved to database!');
                        window.location.reload();
                    })
                    .catch(error => {
                        alert('Database error: ' + error.message);
                    });
                }
                </script>
                            <!-- Candidate Block: List all candidates -->
                            <hr class="my-5">
                            <h3 class="mb-4"><i class="fas fa-users"></i> All Candidates</h3>
                            <div class="row g-4">
                            <?php
                            // Fetch all candidates
                            $db = new Database();
                            $conn = $db->getConnection();
                            $stmt = $conn->query("SELECT * FROM candidates ORDER BY position, name1");
                            $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            if (empty($candidates)) {
                                echo '<div class="col-12"><div class="alert alert-info"><i class="fas fa-info-circle"></i> No candidates added yet.</div></div>';
                            } else {
                                foreach ($candidates as $candidate): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card h-100 shadow-sm">
                                            <div class="card-body text-center">
                                                <div class="mb-3">
                                                    <?php if ($candidate['picture1'] && file_exists($candidate['picture1'])): ?>
                                                        <img src="<?php echo $candidate['picture1']; ?>" alt="<?php echo htmlspecialchars($candidate['name1']); ?>" class="rounded-circle" style="width:80px;height:80px;object-fit:cover;">
                                                    <?php else: ?>
                                                        <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center" style="width:80px;height:80px;">
                                                            <i class="fas fa-user text-white fa-2x"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <h5 class="card-title mb-1"><?php echo htmlspecialchars($candidate['name1']); ?></h5>
                                                <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($candidate['position']); ?></span>
                                                <p class="mb-1 text-muted">Dept: <?php echo htmlspecialchars($candidate['department']); ?></p>
                                                <p class="mb-1"><span class="badge bg-info">Ballot: <?php echo isset($candidate['position_on_ballot']) ? htmlspecialchars($candidate['position_on_ballot']) : 'N/A'; ?></span></p>
                                                <p class="mb-1"><span class="badge bg-secondary">Matric: <?php echo htmlspecialchars($candidate['matricNo']); ?></span></p>
                                                <span class="badge bg-success">Active</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach;
                            }
                            ?>
                            </div>
                        </div>
                    </div>
                </div>
            </body>
            </html>

<?php
session_start();
require_once '../database/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploads_dir = '../assets/images/users';
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $other_names = isset($_POST['other_names']) ? $_POST['other_names'] : '';
    $name = trim($first_name . ' ' . $last_name . ($other_names ? ' ' . $other_names : ''));
    $email = $_POST['email'];
    $department = isset($_POST['department']) ? $_POST['department'] : '';
    $matricNo = $_POST['matricNo'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'student'; // Default role for registration
    $blockchain_address = isset($_POST['blockchain_address']) ? $_POST['blockchain_address'] : null;

    // Only require matricNo and blockchain_address for students
    if (!is_dir($uploads_dir)) {
        mkdir($uploads_dir, 0777, true);
    }
    if ($role === 'student') {
        if (empty($matricNo) || empty($blockchain_address)) {
            $error = "Matric Number and Blockchain Address are required for students.";
        }
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already registered";
        } else {
            // Generate verification token
            $verification_token = bin2hex(random_bytes(32));
            // Handle file uploads
            $user_picture = '';
            $id_card_front = '';
            $id_card_back = '';
            if (isset($_FILES['user_picture']) && $_FILES['user_picture']['error'] === UPLOAD_ERR_OK) {
                $user_picture = $uploads_dir . '/' . uniqid() . '_' . basename($_FILES['user_picture']['name']);
                move_uploaded_file($_FILES['user_picture']['tmp_name'], $user_picture);
            }
            if (isset($_FILES['id_card_front']) && $_FILES['id_card_front']['error'] === UPLOAD_ERR_OK) {
                $id_card_front = $uploads_dir . '/' . uniqid() . '_' . basename($_FILES['id_card_front']['name']);
                move_uploaded_file($_FILES['id_card_front']['tmp_name'], $id_card_front);
            }
            if (isset($_FILES['id_card_back']) && $_FILES['id_card_back']['error'] === UPLOAD_ERR_OK) {
                $id_card_back = $uploads_dir . '/' . uniqid() . '_' . basename($_FILES['id_card_back']['name']);
                move_uploaded_file($_FILES['id_card_back']['tmp_name'], $id_card_back);
            }
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, department, matricNo, blockchain_address, role, user_picture, id_card_front, id_card_back, is_verified, verification_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)");
            $stmt->execute([$name, $email, $password, $department, $matricNo, $blockchain_address, $role, $user_picture, $id_card_front, $id_card_back, $verification_token]);
            // Send verification email
            require_once '../utils/mail.php';
            $verify_link = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/verify_email.php?token=' . $verification_token;
            sendVerificationEmail($email, $verify_link);
            $success = "Registration successful! Please check your email to verify your account.";
        }
    } catch (PDOException $e) {
        $error = "Registration failed. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - TaTU Student Elections</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f8fb; }
        .card { border-radius: 18px; }
        .card-header { background: linear-gradient(90deg, #1976d2 0%, #2196f3 100%); }
        .form-label { color: #1976d2; font-weight: 500; }
        .btn-primary { background: #1976d2; border: none; }
        .btn-primary:hover { background: #1565c0; }
        .btn-info { background: #2196f3; border: none; }
        .btn-info:hover { background: #1976d2; }
        .toggle-password { cursor: pointer; color: #1976d2; }
    </style>
</head>
<body>
    <header class="py-3 mb-4" style="background: linear-gradient(90deg, #1976d2 0%, #2196f3 100%);">
        <div class="container">
            <div class="d-flex align-items-center">
                <img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="50" class="me-3">
                <h1 class="text-white">Tamale Technical University Student Elections</h1>
            </div>
        </div>
    </header>

    <main class="container">
        <div class="card shadow-lg">
            <div class="card-header text-white">
                <h2 class="mb-0">Register</h2>
            </div>
            <div class="card-body bg-white">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger mb-3">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateForm();">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" id="first_name" name="first_name" class="form-control" 
                                   required pattern="[A-Za-z\s]+" title="Letters only (A–Z or a–z)">
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" id="last_name" name="last_name" class="form-control" 
                                   required pattern="[A-Za-z\s]+" title="Letters only (A–Z or a–z)">
                        </div>
                        <div class="col-md-12">
                            <label for="other_names" class="form-label">Other Names (optional)</label>
                            <input type="text" id="other_names" name="other_names" class="form-control"
                                   pattern="[A-Za-z\s]*" title="Letters only (A–Z or a–z)">
                        </div>
                        <div class="col-md-12">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" id="department" name="department" class="form-control" 
                                   required pattern="[A-Za-z\s]+" title="Letters only (A–Z or a–z)">
                        </div>
                        <div class="col-md-6">
                            <label for="matricNo" class="form-label">Matric Number</label>
                            <input type="text" id="matricNo" name="matricNo" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label for="blockchain_address" class="form-label">Blockchain Address</label>
                            <input type="text" id="blockchain_address" name="blockchain_address" class="form-control" required readonly placeholder="Connect Wallet to autofill">
                            <div class="d-flex gap-2 mt-2">
                                <button type="button" class="btn btn-secondary" onclick="connectMetaMask()">Connect MetaMask</button>
                                <button type="button" class="btn btn-info" onclick="connectWalletConnect()">Connect with WalletConnect</button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="user_picture" class="form-label">Upload Your Picture</label>
                            <input type="file" id="user_picture" name="user_picture" accept="image/*" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label for="id_card_front" class="form-label">Upload Student ID Card (Front)</label>
                            <input type="file" id="id_card_front" name="id_card_front" accept="image/*" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label for="id_card_back" class="form-label">Upload Student ID Card (Back)</label>
                            <input type="file" id="id_card_back" name="id_card_back" accept="image/*" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" class="form-control" required>
                                <span class="input-group-text toggle-password" onclick="togglePassword('password', this)" title="Show/Hide Password">&#128065;</span>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-4">Register</button>
                </form>
                <p class="mt-4">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            </div>
        </div>
    </main>

    <footer class="container">
        <p>&copy; <?php echo date('Y'); ?> Tamale Technical University. All rights reserved.</p>
    </footer>

    <script src="../assets/js/show-password.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/web3@1.10.0/dist/web3.min.js"></script>
    <script src="https://unpkg.com/@walletconnect/web3-provider@1.8.0/dist/umd/index.min.js"></script>

    <script>
    // Connect MetaMask
    async function connectMetaMask() {
        if (window.ethereum) {
            try {
                await window.ethereum.request({ method: 'eth_requestAccounts' });
                const accounts = await window.ethereum.request({ method: 'eth_accounts' });
                if (accounts && accounts.length > 0) {
                    document.getElementById('blockchain_address').value = accounts[0];
                }
            } catch (err) {
                alert('MetaMask connection failed.');
            }
        } else {
            alert('MetaMask is not installed.');
        }
    }

    // Connect WalletConnect
    async function connectWalletConnect() {
        const provider = new window.WalletConnectProvider.default({
            rpc: {
                1: "https://mainnet.infura.io/v3/"
            }
        });
        await provider.enable();
        const web3 = new window.Web3(provider);
        const accounts = await web3.eth.getAccounts();
        if (accounts && accounts.length > 0) {
            document.getElementById('blockchain_address').value = accounts[0];
        }
        provider.disconnect();
    }

    // ✅ Form validation for letter-only fields
    function validateForm() {
        const fields = ['first_name', 'last_name', 'other_names', 'department'];
        const regex = /^[A-Za-z\s]+$/;
        for (let id of fields) {
            const input = document.getElementById(id);
            if (input.value.trim() !== '' && !regex.test(input.value.trim())) {
                alert(`${input.previousElementSibling.innerText} must contain letters only.`);
                input.focus();
                return false;
            }
        }
        return true;
    }

    // ✅ Prevent numbers in real-time typing
    document.querySelectorAll('#first_name, #last_name, #other_names, #department').forEach(input => {
        input.addEventListener('keypress', e => {
            if (!/[a-zA-Z\s]/.test(e.key)) e.preventDefault();
        });
    });
    </script>

</body>
</html>

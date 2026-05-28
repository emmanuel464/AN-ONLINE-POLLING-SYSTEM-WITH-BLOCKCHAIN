<?php
session_start();
require_once '../database/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Get user information
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $blockchain_address = trim($_POST['blockchain_address'] ?? '');
    
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is already taken by another user
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Email is already taken by another user.';
            } else {
                // Update user information including blockchain address
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, blockchain_address = ? WHERE id = ?");
                $stmt->execute([$name, $email, $blockchain_address, $_SESSION['user_id']]);
                
                // Update session
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                
                $success = 'Profile updated successfully!';
                
                // Refresh user data
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $error = 'An error occurred while updating your profile.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - TaTU Student Elections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #007bff;
            box-shadow: 0 5px 15px rgba(0,0,0,0.12);
        }
        .info-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #007bff;
            margin-bottom: 5px;
        }
        .info-value {
            color: #2c3e50;
            font-size: 1.1rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            border: none;
        }
        .btn-outline-secondary {
            border-radius: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Page Header -->
    <div class="profile-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center mb-2">
                        <img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="50" class="me-3">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-user"></i> My Profile</h1>
                            <small class="text-light">Tamale Technical University</small>
                        </div>
                    </div>
                    <p class="mb-0">Manage your account information</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="../index.php" class="btn btn-light">
                        <i class="fas fa-home"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <!-- Profile Summary -->
                <div class="profile-card text-center">
                    <?php if ($user['user_picture'] && file_exists('../' . $user['user_picture'])): ?>
                        <img src="../<?php echo htmlspecialchars($user['user_picture']); ?>" alt="Profile Picture" class="profile-avatar mb-3">
                    <?php else: ?>
                        <div class="profile-avatar mx-auto mb-3 d-flex align-items-center justify-content-center bg-secondary">
                            <i class="fas fa-user fa-3x text-white"></i>
                        </div>
                    <?php endif; ?>
                    <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                    <p class="text-muted"><?php echo ucfirst($user['role']); ?></p>
                    <span class="badge bg-<?php echo ($user['is_verified'] || $user['role'] === 'admin') ? 'success' : 'warning'; ?>">
                        <?php echo ($user['is_verified'] || $user['role'] === 'admin') ? 'Verified' : 'Pending Verification'; ?>
                    </span>
                </div>
            </div>
            
            <div class="col-md-8">
                <!-- Profile Information -->
                <div class="profile-card">
                    <h5 class="mb-4"><i class="fas fa-info-circle"></i> Account Information</h5>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Matric Number</div>
                                    <div class="info-value"><?php echo htmlspecialchars($user['matricNo'] ?? 'N/A'); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Role</div>
                                    <div class="info-value"><?php echo ucfirst($user['role']); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="blockchain_address" class="form-label">Blockchain Address</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="blockchain_address" name="blockchain_address" 
                                       value="<?php echo htmlspecialchars($user['blockchain_address'] ?? ''); ?>" 
                                       placeholder="Connect MetaMask to autofill" style="font-family: monospace; font-size: 0.9rem;">
                                <button type="button" class="btn btn-outline-secondary" onclick="connectWallet()">
                                    <i class="fas fa-wallet"></i> Connect MetaMask
                                </button>
                            </div>
                            <small class="text-muted">Your Ethereum wallet address for blockchain voting</small>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Member Since</div>
                                    <div class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Last Login</div>
                                    <div class="info-value">
                                        <?php echo $user['last_login'] ? date('F j, Y g:i A', strtotime($user['last_login'])) : 'Never'; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <a href="vote_history.php" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-history"></i> Vote History
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        async function connectWallet() {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    // Request account access
                    const accounts = await window.ethereum.request({ method: 'eth_requestAccounts' });
                    
                    if (accounts.length > 0) {
                        // Set the first account as the blockchain address
                        document.getElementById('blockchain_address').value = accounts[0];
                        
                        // Show success message
                        const alertDiv = document.createElement('div');
                        alertDiv.className = 'alert alert-success alert-dismissible fade show mt-2';
                        alertDiv.innerHTML = `
                            <i class="fas fa-check-circle"></i> MetaMask connected successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        `;
                        
                        // Insert after the blockchain address input group
                        const inputGroup = document.querySelector('#blockchain_address').closest('.input-group');
                        inputGroup.parentNode.insertBefore(alertDiv, inputGroup.nextSibling);
                        
                        // Auto-dismiss after 3 seconds
                        setTimeout(() => {
                            if (alertDiv.parentNode) {
                                alertDiv.remove();
                            }
                        }, 3000);
                    }
                } catch (error) {
                    console.error('Error connecting to MetaMask:', error);
                    alert('Error connecting to MetaMask. Please try again.');
                }
            } else {
                alert('MetaMask is not installed. Please install MetaMask to connect your wallet.');
            }
        }
    </script>
</body>
</html>

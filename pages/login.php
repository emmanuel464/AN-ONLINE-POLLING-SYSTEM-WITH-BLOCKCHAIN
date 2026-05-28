<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';
require_once '../utils/mail.php';

$db = new Database();
$auth = new AuthManager();

// Initialize variables to prevent undefined errors
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);
    
    // Input validation
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Rate limiting
        $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!$auth->checkRateLimit($client_ip . '_' . $email, 5, 15)) {
            $error = 'Too many login attempts. Please try again in 15 minutes.';
        } else {
            try {
                $conn = $db->getConnection();
                
                $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    // Check if account is verified (except for admins)
                    if ($user['role'] !== 'admin' && !$user['is_verified']) {
                        $error = 'Your email is not verified. Please check your email for the verification link.';
                    } else {
                        // Check if MFA is enabled
                        $mfa_required = $user['mfa_enabled'] || $db->getSetting('mfa_required', false);
                        
                        if ($mfa_required) {
                            // Generate and send MFA token
                            $mfa_token = $auth->generateMFAToken($user['id'], 'email');
                            
                            if ($mfa_token && sendMFAToken($user['email'], $mfa_token, 'login')) {
                                // Set MFA session variables
                                $_SESSION['mfa_user_id'] = $user['id'];
                                $_SESSION['mfa_required'] = true;
                                
                                // Log MFA initiation
                                $db->logAudit($user['id'], 'mfa_initiated', 'users', $user['id']);
                                
                                // Redirect to MFA verification
                                header('Location: mfa_verify.php');
                                exit();
                            } else {
                                $error = 'Failed to send verification code. Please try again.';
                            }
                        } else {
                            // Complete login without MFA
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['name'] = $user['name'];
                            $_SESSION['email'] = $user['email'];
                            $_SESSION['preferred_language'] = $user['preferred_language'] ?? 'en';
                            
                            // Update last login
                            $auth->updateLastLogin($user['id']);
                            
                            // Create login notification
                            $db->createNotification($user['id'], 'Login Successful', 'You have successfully logged in to your account.', 'success');
                            
                            // Redirect based on role
                            header('Location: ../index.php');
                            exit();
                        }
                    }
                } else {
                    $error = 'Invalid email or password.';
                    
                    // Log failed login attempt
                    if ($user) {
                        $db->logAudit($user['id'], 'login_failed', 'users', $user['id']);
                    }
                }
            } catch (Exception $e) {
                error_log('Login error: ' . $e->getMessage());
                $error = 'An error occurred during login. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TaTU Student Elections</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-container {
            max-width: 450px;
            margin: 0 auto;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .login-body {
            padding: 40px 30px;
        }
        .form-control {
            border-radius: 25px;
            padding: 12px 20px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #2ecc71;
            box-shadow: 0 0 0 0.2rem rgba(46, 204, 113, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
        }
        .password-container {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
        }
        .security-info {
            background: #f8f9fa;
            border-left: 4px solid #17a2b8;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <img src="../assets/images/TaTU_logo.png" alt="TaTU Logo" height="60" class="mb-3">
                    <h2>TaTU Elections</h2>
                    <p class="mb-0">Secure Login Portal</p>
                </div>
                
                <div class="login-body">
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" id="loginForm">
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope"></i> Email Address
                            </label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   placeholder="Enter your email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                   required autocomplete="email">
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i> Password
                            </label>
                            <div class="password-container">
                                <input type="password" id="password" name="password" class="form-control" 
                                       placeholder="Enter your password" required autocomplete="current-password">
                                <span class="toggle-password" onclick="togglePassword('password', this)" 
                                      title="Show/Hide Password">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-login">
                                <i class="fas fa-sign-in-alt"></i> Login Securely
                            </button>
                        </div>
                    </form>
                    
                    <div class="security-info">
                        <small>
                            <i class="fas fa-shield-alt text-info"></i>
                            <strong>Security Notice:</strong> 
                            This system uses multi-factor authentication and monitors login attempts for your security.
                        </small>
                    </div>
                    
                    <div class="text-center mt-4">
                        <div class="row">
                            <div class="col-6 text-end">
                                <a href="forgot_password.php" class="text-decoration-none">
                                    <i class="fas fa-key"></i> Forgot Password?
                                </a>
                            </div>
                            <div class="col-6 text-start">
                                <a href="register.php" class="text-decoration-none">
                                    <i class="fas fa-user-plus"></i> Register
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4 pt-3 border-top">
                        <small class="text-muted">
                            &copy; <?php echo date('Y'); ?> Tamale Technical University
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(inputId, toggleElement) {
            const input = document.getElementById(inputId);
            const icon = toggleElement.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Form validation and enhancement
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'danger');
                return false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showAlert('Please enter a valid email address.', 'danger');
                return false;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
            submitBtn.disabled = true;
            
            // Re-enable button after 10 seconds (failsafe)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 10000);
        });
        
        // Show alert function
        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'danger' ? 'exclamation-circle' : 'info-circle'}"></i> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const form = document.getElementById('loginForm');
            form.parentNode.insertBefore(alertDiv, form);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
        // Auto-focus on email field
        document.getElementById('email').focus();
        
        // Enter key navigation
        document.getElementById('email').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('password').focus();
            }
        });
        
        // Caps lock detection
        document.getElementById('password').addEventListener('keypress', function(e) {
            const capsLockOn = e.getModifierState && e.getModifierState('CapsLock');
            const warningElement = document.getElementById('capsLockWarning');
            
            if (capsLockOn && !warningElement) {
                const warning = document.createElement('small');
                warning.id = 'capsLockWarning';
                warning.className = 'text-warning';
                warning.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Caps Lock is on';
                this.parentNode.appendChild(warning);
            } else if (!capsLockOn && warningElement) {
                warningElement.remove();
            }
        });
        
        // Auto-dismiss alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.style.transition = 'opacity 0.5s';
                        alert.style.opacity = '0';
                        setTimeout(() => alert.remove(), 500);
                    }
                }, 5000);
            });
        });
        
        // Prevent multiple form submissions
        let formSubmitted = false;
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (formSubmitted) {
                e.preventDefault();
                return false;
            }
            formSubmitted = true;
        });
    </script>
</body>
</html>
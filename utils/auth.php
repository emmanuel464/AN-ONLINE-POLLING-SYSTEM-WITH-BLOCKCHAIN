<?php
require_once __DIR__ . '/../database/db_connect.php';

class AuthManager {
    // Store remember me token in DB
    public function storeRememberToken($user_id, $token) {
        try {
            $conn = $this->db->getConnection();
            $expires = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60)); // 30 days
            $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)");
            $stmt->execute([$user_id, $token, $expires]);
            return true;
        } catch (Exception $e) {
            error_log('Failed to store remember token: ' . $e->getMessage());
            return false;
        }
    }

    // Validate remember me token and return user_id if valid
    public function validateRememberToken($token) {
        try {
            $conn = $this->db->getConnection();
            $stmt = $conn->prepare("SELECT user_id FROM remember_tokens WHERE token = ? AND expires_at > NOW()");
            $stmt->execute([$token]);
            $row = $stmt->fetch();
            return $row ? $row['user_id'] : false;
        } catch (Exception $e) {
            error_log('Failed to validate remember token: ' . $e->getMessage());
            return false;
        }
    }
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Check if user is authenticated
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    // Check if user is admin
    public function isAdmin() {
        return $this->isAuthenticated() && $_SESSION['role'] === 'admin';
    }
    
    // Check if user is student
    public function isStudent() {
        return $this->isAuthenticated() && $_SESSION['role'] === 'student';
    }
    
    // Require authentication
    public function requireAuth($redirect_to = '../pages/login.php') {
        if (!$this->isAuthenticated()) {
            header("Location: $redirect_to");
            exit();
        }
    }
    
    // Require admin privileges
    public function requireAdmin($redirect_to = '../pages/login.php') {
        if (!$this->isAdmin()) {
            header("Location: $redirect_to");
            exit();
        }
    }
    

    
    // Get current user info
    public function getCurrentUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        try {
            $conn = $this->db->getConnection();
            $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Failed to get current user: " . $e->getMessage());
            return null;
        }
    }
    
    // Update last login
    public function updateLastLogin($user_id) {
        try {
            $conn = $this->db->getConnection();
            $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user_id]);
            
            // Log audit trail
            $this->db->logAudit($user_id, 'login', 'users', $user_id);
            
            return true;
        } catch (Exception $e) {
            error_log("Failed to update last login: " . $e->getMessage());
            return false;
        }
    }
    
    // Check password strength
    public function isPasswordStrong($password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
        return strlen($password) >= 8 && 
               preg_match('/[A-Z]/', $password) && 
               preg_match('/[a-z]/', $password) && 
               preg_match('/[0-9]/', $password);
    }
    
    // Generate secure token
    public function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    // Rate limiting for login attempts
    public function checkRateLimit($identifier, $max_attempts = 5, $window_minutes = 15) {
        $cache_key = "login_attempts_" . md5($identifier);
        $cache_file = sys_get_temp_dir() . "/" . $cache_key;
        
        $attempts = [];
        if (file_exists($cache_file)) {
            $attempts = json_decode(file_get_contents($cache_file), true) ?: [];
        }
        
        // Remove old attempts
        $cutoff = time() - ($window_minutes * 60);
        $attempts = array_filter($attempts, function($timestamp) use ($cutoff) {
            return $timestamp > $cutoff;
        });
        
        if (count($attempts) >= $max_attempts) {
            return false; // Rate limited
        }
        
        // Add current attempt
        $attempts[] = time();
        file_put_contents($cache_file, json_encode($attempts));
        
        return true; // Not rate limited
    }
}

// Helper functions
function requireAuth($redirect_to = '../pages/login.php') {
    $auth = new AuthManager();
    $auth->requireAuth($redirect_to);
}

function requireAdmin($redirect_to = '../pages/login.php') {
    $auth = new AuthManager();
    $auth->requireAdmin($redirect_to);
}

function isAdmin() {
    $auth = new AuthManager();
    return $auth->isAdmin();
}

function getCurrentUser() {
    $auth = new AuthManager();
    return $auth->getCurrentUser();
}

function t($key, $language = null, $default = null) {
    if (!$language) {
        $language = $_SESSION['preferred_language'] ?? 'en';
    }
    
    $db = new Database();
    return $db->getTranslation($key, $language, $default);
}
?>

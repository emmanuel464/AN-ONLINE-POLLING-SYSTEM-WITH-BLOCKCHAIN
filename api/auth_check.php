<?php
session_start();
require_once '../utils/auth.php';

header('Content-Type: application/json');

try {
    $authenticated = isset($_SESSION['user_id']);
    $user_info = null;
    
    if ($authenticated) {
        $auth = new AuthManager();
        $user_info = $auth->getCurrentUser();
        
        // Remove sensitive information
        if ($user_info) {
            unset($user_info['password']);
            unset($user_info['remember_token']);
        }
    }
    
    echo json_encode([
        'success' => true,
        'authenticated' => $authenticated,
        'user' => $user_info,
        'session_id' => session_id(),
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    error_log("Auth check error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'authenticated' => false,
        'error' => 'Authentication check failed'
    ]);
}
?>

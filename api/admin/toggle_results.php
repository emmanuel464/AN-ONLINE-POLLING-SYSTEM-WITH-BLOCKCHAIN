<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();
require_once '../../database/db_connect.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? 'toggle'; // 'publish', 'unpublish', or 'toggle'
    
    // Get current status
    $stmt = $conn->prepare("SELECT value FROM settings WHERE setting_key = 'results_published'");
    $stmt->execute();
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentValue = $current ? (int)$current['value'] : 0;
    
    // Determine new value
    $newValue = $currentValue;
    if ($action === 'publish') {
        $newValue = 1;
    } elseif ($action === 'unpublish') {
        $newValue = 0;
    } else { // toggle
        $newValue = $currentValue ? 0 : 1;
    }
    
    // Update setting
    $updateStmt = $conn->prepare("
        INSERT INTO settings (setting_key, value, description) 
        VALUES ('results_published', ?, 'Whether election results should be visible to public (0=hidden, 1=visible)')
        ON DUPLICATE KEY UPDATE value = ?, updated_at = CURRENT_TIMESTAMP
    ");
    $updateStmt->execute([$newValue, $newValue]);
    
    // Log admin action
    $actionType = $newValue ? 'publish_results' : 'unpublish_results';
    $description = $newValue ? 'Published election results to public' : 'Unpublished election results from public';
    
    $logStmt = $conn->prepare("
        INSERT INTO admin_actions (admin_id, action_type, description) 
        VALUES (?, ?, ?)
    ");
    $logStmt->execute([$_SESSION['user_id'], $actionType, $description]);
    
    echo json_encode([
        'success' => true,
        'message' => $newValue ? 'Results published successfully' : 'Results unpublished successfully',
        'results_published' => (bool)$newValue,
        'previous_value' => (bool)$currentValue
    ]);
    
} catch (Exception $e) {
    error_log("Error toggling results: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to toggle results: ' . $e->getMessage()
    ]);
}
?>

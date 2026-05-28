<?php
require_once '../database/db_connect.php';

header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

try {
    // Get all active candidates grouped by position
    // Try to get all candidates first (might not have is_active column)
    $stmt = $conn->query("
        SELECT 
            id, 
            position, 
            name1, 
            picture1, 
            department, 
            position_on_ballot AS ballotNo,
            matricNo
        FROM candidates 
        ORDER BY position ASC, position_on_ballot ASC
    ");
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group candidates by position
    $positions = [];
    
    foreach ($candidates as $candidate) {
        $positionName = $candidate['position'];
        
        // Create position entry if it doesn't exist
        if (!isset($positions[$positionName])) {
            $positions[$positionName] = [
                'position_name' => $positionName,
                'position_description' => $positionName,
                'candidates' => []
            ];
        }
        
        // Add candidate to position
        $positions[$positionName]['candidates'][] = $candidate;
    }
    
    // Convert to indexed array
    $finalPositions = array_values($positions);
    
    echo json_encode([
        'success' => true,
        'positions' => $finalPositions,
        'data' => $candidates  // Also include flat candidate array for refresh function
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get_candidates.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'positions' => []
    ]);
} catch (Exception $e) {
    error_log("General error in get_candidates.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage(),
        'positions' => []
    ]);
}
?>

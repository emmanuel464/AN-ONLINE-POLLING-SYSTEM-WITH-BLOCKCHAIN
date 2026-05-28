<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

$db = new Database();
header('Content-Type: application/json');

// Check if results are public or user is authenticated
$results_public = $db->getSetting('results_public', true);
if (!$results_public && !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$action = $_GET['action'] ?? 'get_results';

switch ($action) {
    case 'get_results':
        getElectionResults($db);
        break;
        
    case 'get_live_stats':
        getLiveStats($db);
        break;
        
    case 'get_position_results':
        getPositionResults($db);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}

function getElectionResults($db) {
    try {
        $conn = $db->getConnection();
        
        // Get results grouped by position
        $stmt = $conn->prepare("
            SELECT 
                c.position,
                c.id as candidate_id,
                c.name1 as candidate_name,
                c.picture1,
                c.department,
                c.ballotNo,
                COUNT(v.id) as vote_count,
                ROUND((COUNT(v.id) * 100.0 / total_votes.total), 2) as vote_percentage
            FROM candidates c
            LEFT JOIN votes v ON c.id = v.candidate_id
            CROSS JOIN (
                SELECT COUNT(*) as total 
                FROM votes v2 
                JOIN candidates c2 ON v2.candidate_id = c2.id 
                WHERE c2.position = c.position
            ) as total_votes
            WHERE c.is_active = 1
            GROUP BY c.id, c.position, c.name1, c.picture1, c.department, c.ballotNo, total_votes.total
            ORDER BY c.position, vote_count DESC, c.ballotNo
        ");
        
        $stmt->execute();
        $results = $stmt->fetchAll();
        
        // Group results by position
        $grouped_results = [];
        $position_stats = [];
        
        foreach ($results as $result) {
            $position = $result['position'];
            
            if (!isset($grouped_results[$position])) {
                $grouped_results[$position] = [];
                $position_stats[$position] = [
                    'total_votes' => 0,
                    'total_candidates' => 0,
                    'leading_candidate' => null
                ];
            }
            
            $grouped_results[$position][] = [
                'candidate_id' => $result['candidate_id'],
                'name' => $result['candidate_name'],
                'picture' => $result['picture1'],
                'department' => $result['department'],
                'ballot_no' => $result['ballotNo'],
                'votes' => (int)$result['vote_count'],
                'percentage' => (float)$result['vote_percentage']
            ];
            
            $position_stats[$position]['total_votes'] += (int)$result['vote_count'];
            $position_stats[$position]['total_candidates']++;
            
            // Set leading candidate (first in sorted order)
            if ($position_stats[$position]['leading_candidate'] === null) {
                $position_stats[$position]['leading_candidate'] = [
                    'name' => $result['candidate_name'],
                    'votes' => (int)$result['vote_count'],
                    'percentage' => (float)$result['vote_percentage']
                ];
            }
        }
        
        // Get overall statistics
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT v.user_id) as total_voters,
                COUNT(v.id) as total_votes,
                COUNT(DISTINCT c.position) as total_positions,
                COUNT(DISTINCT c.id) as total_candidates
            FROM votes v
            JOIN candidates c ON v.candidate_id = c.id
            WHERE c.is_active = 1
        ");
        
        $stmt->execute();
        $overall_stats = $stmt->fetch();
        
        // Get registered voters count
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND is_active = 1");
        $stmt->execute();
        $registered_voters = $stmt->fetch()['count'];
        
        $turnout_percentage = $registered_voters > 0 
            ? round(($overall_stats['total_voters'] / $registered_voters) * 100, 2)
            : 0;
        
        echo json_encode([
            'success' => true,
            'results' => $grouped_results,
            'position_stats' => $position_stats,
            'overall_stats' => [
                'total_voters' => (int)$overall_stats['total_voters'],
                'total_votes' => (int)$overall_stats['total_votes'],
                'total_positions' => (int)$overall_stats['total_positions'],
                'total_candidates' => (int)$overall_stats['total_candidates'],
                'registered_voters' => (int)$registered_voters,
                'turnout_percentage' => $turnout_percentage
            ],
            'last_updated' => date('Y-m-d H:i:s')
        ]);
        
    } catch (Exception $e) {
        error_log("Get election results error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch election results']);
    }
}

function getLiveStats($db) {
    try {
        $conn = $db->getConnection();
        
        // Get live voting statistics
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT v.user_id) as voters_today,
                COUNT(v.id) as votes_today,
                AVG(TIMESTAMPDIFF(SECOND, v.created_at, NOW())) as avg_vote_age_seconds
            FROM votes v
            WHERE DATE(v.created_at) = CURDATE()
        ");
        
        $stmt->execute();
        $today_stats = $stmt->fetch();
        
        // Get voting activity by hour (last 24 hours)
        $stmt = $conn->prepare("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as votes
            FROM votes 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        
        $stmt->execute();
        $hourly_activity = $stmt->fetchAll();
        
        // Get recent votes (last 10)
        $stmt = $conn->prepare("
            SELECT 
                c.name1 as candidate_name,
                c.position,
                v.created_at
            FROM votes v
            JOIN candidates c ON v.candidate_id = c.id
            ORDER BY v.created_at DESC
            LIMIT 10
        ");
        
        $stmt->execute();
        $recent_votes = $stmt->fetchAll();
        
        // Format recent votes
        foreach ($recent_votes as &$vote) {
            $vote['time_ago'] = timeAgo($vote['created_at']);
        }
        
        echo json_encode([
            'success' => true,
            'live_stats' => [
                'voters_today' => (int)$today_stats['voters_today'],
                'votes_today' => (int)$today_stats['votes_today'],
                'avg_vote_age_minutes' => round($today_stats['avg_vote_age_seconds'] / 60, 1)
            ],
            'hourly_activity' => $hourly_activity,
            'recent_votes' => $recent_votes,
            'timestamp' => time()
        ]);
        
    } catch (Exception $e) {
        error_log("Get live stats error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch live statistics']);
    }
}

function getPositionResults($db) {
    $position = $_GET['position'] ?? '';
    
    if (empty($position)) {
        http_response_code(400);
        echo json_encode(['error' => 'Position parameter required']);
        return;
    }
    
    try {
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT 
                c.id as candidate_id,
                c.name1 as candidate_name,
                c.picture1,
                c.department,
                c.ballotNo,
                c.manifesto,
                c.experience,
                c.year_of_study,
                c.gpa,
                c.social_media,
                COUNT(v.id) as vote_count,
                ROUND((COUNT(v.id) * 100.0 / NULLIF(total_votes.total, 0)), 2) as vote_percentage
            FROM candidates c
            LEFT JOIN votes v ON c.id = v.candidate_id
            CROSS JOIN (
                SELECT COUNT(*) as total 
                FROM votes v2 
                JOIN candidates c2 ON v2.candidate_id = c2.id 
                WHERE c2.position = ?
            ) as total_votes
            WHERE c.position = ? AND c.is_active = 1
            GROUP BY c.id, c.name1, c.picture1, c.department, c.ballotNo, 
                     c.manifesto, c.experience, c.year_of_study, c.gpa, c.social_media, total_votes.total
            ORDER BY vote_count DESC, c.ballotNo
        ");
        
        $stmt->execute([$position, $position]);
        $candidates = $stmt->fetchAll();
        
        // Parse social media JSON
        foreach ($candidates as &$candidate) {
            $candidate['social_media'] = json_decode($candidate['social_media'], true) ?? [];
            $candidate['vote_count'] = (int)$candidate['vote_count'];
            $candidate['vote_percentage'] = (float)$candidate['vote_percentage'];
        }
        
        echo json_encode([
            'success' => true,
            'position' => $position,
            'candidates' => $candidates,
            'total_candidates' => count($candidates),
            'last_updated' => date('Y-m-d H:i:s')
        ]);
        
    } catch (Exception $e) {
        error_log("Get position results error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch position results']);
    }
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . 'm ago';
    if ($time < 86400) return floor($time/3600) . 'h ago';
    if ($time < 2592000) return floor($time/86400) . 'd ago';
    if ($time < 31536000) return floor($time/2592000) . 'mo ago';
    return floor($time/31536000) . 'y ago';
}
?>

<?php
session_start();
require_once '../database/db_connect.php';

default_timezone_set('UTC');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$payload = json_decode(file_get_contents('php://input'), true);
$electionId = $payload['election_id'] ?? null;

try {
    $db = new Database();
    $conn = $db->getConnection();
    $conn->beginTransaction();

    // Determine election
    if (!$electionId) {
        $stmt = $conn->query("SELECT id, election_type, department FROM elections WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $conn->prepare("SELECT id, election_type, department FROM elections WHERE id = ?");
        $stmt->execute([$electionId]);
        $election = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$election) {
        throw new Exception('No election found');
    }

    $electionId = (int)$election['id'];

    // Get all candidates grouped by position (filter by department if departmental election)
    if ($election['election_type'] === 'DEPARTMENT') {
        $candStmt = $conn->prepare("SELECT id, position, name1, department, ballotNo FROM candidates WHERE department = ?");
        $candStmt->execute([$election['department']]);
    } else {
        $candStmt = $conn->query("SELECT id, position, name1, department, ballotNo FROM candidates");
    }
    $candidates = $candStmt->fetchAll(PDO::FETCH_ASSOC);

    // Tally votes from blockchain perspective is on-chain; we use DB votes table for publishing summary
    // Compute winners per position based on votes table counts
    $positions = [];
    foreach ($candidates as $c) {
        $positions[$c['position']][] = $c;
    }

    foreach ($positions as $position => $candList) {
        // Count votes by candidate id
        $ids = array_map(fn($c) => (int)$c['id'], $candList);
        if (empty($ids)) continue;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $voteStmt = $conn->prepare("SELECT candidate_id, COUNT(*) as cnt FROM votes WHERE candidate_id IN ($placeholders) GROUP BY candidate_id");
        $voteStmt->execute($ids);
        $counts = [];
        while ($row = $voteStmt->fetch(PDO::FETCH_ASSOC)) {
            $counts[(int)$row['candidate_id']] = (int)$row['cnt'];
        }

        // Pick winner (max votes). Tie-breaker: lowest candidate id
        $winnerId = null; $maxVotes = -1;
        foreach ($candList as $c) {
            $cid = (int)$c['id'];
            $vc = $counts[$cid] ?? 0;
            if ($vc > $maxVotes || ($vc === $maxVotes && ($winnerId === null || $cid < $winnerId))) {
                $winnerId = $cid;
                $maxVotes = $vc;
                $winnerRow = $c;
            }
        }

        if ($winnerId !== null) {
            $ins = $conn->prepare("INSERT INTO election_results (election_id, position, winner_candidate_id, winner_name, winner_department, winner_ballotNo, vote_count) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([$electionId, $position, $winnerId, $winnerRow['name1'], $winnerRow['department'], $winnerRow['ballotNo'], $maxVotes]);
        }
    }

    // Close the election and mark results as published
    $conn->prepare("UPDATE elections SET is_active = 0, status = 'closed', results_published = 1 WHERE id = ?")->execute([$electionId]);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Results published and election closed']);
} catch (Exception $e) {
    if ($conn && $conn->inTransaction()) $conn->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

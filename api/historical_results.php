<?php
require_once '../database/db_connect.php';
header('Content-Type: application/json');
$db = new Database();
$conn = $db->getConnection();
// Get all completed elections
$elections = $conn->query("SELECT id, name, start_date, end_date FROM elections WHERE is_active = 0 ORDER BY end_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$results = [];
foreach ($elections as $election) {
    $candidates = $conn->prepare("SELECT c.position, c.name1, COUNT(v.id) as votes FROM candidates c LEFT JOIN votes v ON c.id = v.candidate_id WHERE c.election_id = ? GROUP BY c.id");
    $candidates->execute([$election['id']]);
    $results[] = [
        'election' => $election,
        'candidates' => $candidates->fetchAll(PDO::FETCH_ASSOC)
    ];
}
echo json_encode($results);

<?php
// Database backup script
require_once '../database/db_connect.php';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="ttu_election_backup_' . date('Ymd_His') . '.sql"');
$db = new Database();
$conn = $db->getConnection();
$dbname = $conn->query('SELECT DATABASE()')->fetchColumn();
$cmd = "mysqldump --user=root --password= --host=localhost $dbname";
$dump = shell_exec($cmd);
echo $dump;

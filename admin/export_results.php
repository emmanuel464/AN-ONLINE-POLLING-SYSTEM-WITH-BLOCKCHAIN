<?php
session_start();
require_once '../database/db_connect.php';
require_once '../utils/auth.php';

$auth = new AuthManager();
$auth->requireAdmin('../pages/login.php');

$db = new Database();
$conn = $db->getConnection();
$success = '';
$error = '';

// Fetch results with real vote counts from votes table for latest published election
$results = [];
try {
    // 1) Find the election to use: latest published, otherwise latest any
    $electionId = null;
    $electionStmt = $conn->query("SELECT id FROM elections WHERE results_published = 1 ORDER BY id DESC LIMIT 1");
    $electionRow = $electionStmt ? $electionStmt->fetch(PDO::FETCH_ASSOC) : false;
    if ($electionRow && !empty($electionRow['id'])) {
        $electionId = (int)$electionRow['id'];
    } else {
        $electionStmt = $conn->query("SELECT id FROM elections ORDER BY id DESC LIMIT 1");
        $electionRow = $electionStmt ? $electionStmt->fetch(PDO::FETCH_ASSOC) : false;
        if ($electionRow && !empty($electionRow['id'])) {
            $electionId = (int)$electionRow['id'];
        }
    }

    // 2) Aggregate votes per candidate for that election (or all votes if no election found)
    if ($electionId) {
        $stmt = $conn->prepare("SELECT 
            c.position,
            c.name1,
            c.department,
            c.position_on_ballot,
            COUNT(v.id) AS vote_count
        FROM candidates c
        LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = :electionId
        WHERE c.is_active = 1
        GROUP BY c.id, c.position, c.name1, c.department, c.position_on_ballot
        ORDER BY c.position, vote_count DESC, c.position_on_ballot");
        $stmt->execute([':electionId' => $electionId]);
    } else {
        // Fallback: no elections found, just return candidates with 0 votes
        $stmt = $conn->query("SELECT position, name1, department, position_on_ballot, 0 AS vote_count
            FROM candidates
            WHERE is_active = 1
            ORDER BY position, position_on_ballot");
    }

    $results = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (PDOException $e) {
    $error = 'Failed to fetch results: ' . $e->getMessage();
}

// Export as CSV (no library required)
if (isset($_POST['export_csv'])) {
    try {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="election_results_' . date('Ymd_His') . '.csv"');
        header('Cache-Control: max-age=0');
        
        // Output BOM for UTF-8 (helps Excel open CSV correctly)
        echo "\xEF\xBB\xBF";
        
        // Open output stream
        $output = fopen('php://output', 'w');
        
        // Add headers
        fputcsv($output, ['Position', 'Name', 'Department', 'Position on Ballot', 'Vote Count']);
        
        // Add data
        foreach ($results as $result) {
            fputcsv($output, [
                $result['position'],
                $result['name1'],
                $result['department'],
                $result['position_on_ballot'],
                $result['vote_count']
            ]);
        }
        
        fclose($output);
        exit();
        
    } catch (Exception $e) {
        $error = 'CSV export failed: ' . $e->getMessage();
    }
}

// Export as Excel
if (isset($_POST['export_excel'])) {
    try {
        // Load autoloader first
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($autoloadPath)) {
            require_once $autoloadPath;
        } else {
            throw new Exception('Composer autoloader not found at: ' . $autoloadPath . '. Please run: composer install');
        }
        
        // Check if PhpSpreadsheet is available (use fully qualified name)
        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            throw new Exception('PhpSpreadsheet library not found. Please install via: composer require phpoffice/phpspreadsheet');
        }
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $headers = ['Position', 'Name', 'Department', 'Position on Ballot', 'Vote Count'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col.'1', $header);
            $col++;
        }
        
        // Add data
        $row = 2;
        foreach ($results as $result) {
            $sheet->setCellValue('A'.$row, $result['position']);
            $sheet->setCellValue('B'.$row, $result['name1']);
            $sheet->setCellValue('C'.$row, $result['department']);
            $sheet->setCellValue('D'.$row, $result['position_on_ballot']);
            $sheet->setCellValue('E'.$row, $result['vote_count']);
            $row++;
        }
        
        // Create writer and output
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="election_results_' . date('Ymd_His') . '.xlsx"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit();
        
    } catch (Exception $e) {
        $error = 'Excel export failed: ' . $e->getMessage();
    }
}

// Export as PDF
if (isset($_POST['export_pdf'])) {
    try {
        // Load autoloader first
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($autoloadPath)) {
            require_once $autoloadPath;
        } else {
            throw new Exception('Composer autoloader not found at: ' . $autoloadPath . '. Please run: composer install');
        }
        
        // Check if mPDF is available (use fully qualified name)
        if (!class_exists('\Mpdf\Mpdf')) {
            throw new Exception('mPDF library not found. Please install via: composer require mpdf/mpdf');
        }
        
        $mpdf = new \Mpdf\Mpdf();
        
        $html = '
        <style>
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            h2 { color: #333; text-align: center; }
        </style>
        <h2>Election Results</h2>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
        <table>
            <thead>
                <tr>
                    <th>Position</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Position on Ballot</th>
                    <th>Vote Count</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($results as $result) {
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($result['position']) . '</td>
                    <td>' . htmlspecialchars($result['name1']) . '</td>
                    <td>' . htmlspecialchars($result['department']) . '</td>
                    <td>' . htmlspecialchars($result['position_on_ballot']) . '</td>
                    <td>' . htmlspecialchars($result['vote_count']) . '</td>
                </tr>';
        }
        
        $html .= '</tbody></table>';
        
        $mpdf->WriteHTML($html);
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="election_results_' . date('Ymd_His') . '.pdf"');
        
        $mpdf->Output('php://output', 'D');
        exit();
        
    } catch (Exception $e) {
        $error = 'PDF export failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Results - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card shadow-lg">
            <div class="card-header bg-primary text-white">
                <h2 class="mb-0">Export Results</h2>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-3"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST" class="mb-4">
                    <div class="btn-group" role="group">
                        <button type="submit" name="export_csv" class="btn btn-primary">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </button>
                        <button type="submit" name="export_excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Export as Excel
                        </button>
                        <button type="submit" name="export_pdf" class="btn btn-danger">
                            <i class="fas fa-file-pdf"></i> Export as PDF
                        </button>
                    </div>
                </form>
                
                <?php if (empty($results)): ?>
                    <div class="alert alert-warning">No results found to export.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th>Position</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Position on Ballot</th>
                                    <th>Vote Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($result['position']); ?></td>
                                    <td><?php echo htmlspecialchars($result['name1']); ?></td>
                                    <td><?php echo htmlspecialchars($result['department']); ?></td>
                                    <td><?php echo htmlspecialchars($result['position_on_ballot']); ?></td>
                                    <td><?php echo htmlspecialchars($result['vote_count']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                
                <a href="../index.php" class="btn btn-secondary mt-3">Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>
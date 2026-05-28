<?php
require_once '../database/db_connect.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Mpdf\Mpdf;

$db = new Database();
$conn = $db->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'excel';

// Get election results
$results = $conn->query("SELECT c.position, c.name1, COUNT(v.id) as votes FROM candidates c LEFT JOIN votes v ON c.id = v.candidate_id GROUP BY c.id")->fetchAll(PDO::FETCH_ASSOC);

if ($type === 'excel') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setCellValue('A1', 'Position');
    $sheet->setCellValue('B1', 'Candidate');
    $sheet->setCellValue('C1', 'Votes');
    $row = 2;
    foreach ($results as $result) {
        $sheet->setCellValue('A'.$row, $result['position']);
        $sheet->setCellValue('B'.$row, $result['name1']);
        $sheet->setCellValue('C'.$row, $result['votes']);
        $row++;
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="election_results.xlsx"');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
} else {
    $mpdf = new Mpdf();
    $html = '<h2>Election Results</h2><table border="1" cellpadding="8"><tr><th>Position</th><th>Candidate</th><th>Votes</th></tr>';
    foreach ($results as $result) {
        $html .= '<tr><td>'.$result['position'].'</td><td>'.$result['name1'].'</td><td>'.$result['votes'].'</td></tr>';
    }
    $html .= '</table>';
    $mpdf->WriteHTML($html);
    $mpdf->Output('election_results.pdf', 'D');
    exit();
}

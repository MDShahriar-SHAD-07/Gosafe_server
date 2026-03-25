<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/admin_check.php';

$reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
if($reportId <= 0){
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$stmt = $conn->prepare(
    "SELECT r.*, s.station_name, s.station_type, u.id AS citizen_id, u.name AS citizen_name, u.email AS citizen_email\n" .
    "FROM reports r\n" .
    "JOIN stations s ON s.station_id = r.assigned_station_id\n" .
    "JOIN users u ON u.id = r.citizen_id\n" .
    "WHERE r.report_id=?\n" .
    "LIMIT 1"
);
$stmt->bind_param('i', $reportId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if(!$row){
    echo json_encode(['error' => 'Not found']);
    exit();
}

$imageFiles = json_decode($row['image_path'] ?? '', true);
$videoFiles = json_decode($row['video_path'] ?? '', true);
$allFiles = [];
if(is_array($imageFiles)){
    $allFiles = array_merge($allFiles, $imageFiles);
}
if(is_array($videoFiles)){
    $allFiles = array_merge($allFiles, $videoFiles);
}
$row['evidence_files'] = $allFiles;

// Never return password or sensitive identifiers
unset($row['password']);

echo json_encode($row);

<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/db.php';
session_start();

if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? null, ['police','fire'], true)){
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../middleware/user_state.php';
gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);

$reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
$stationId = isset($_SESSION['station_id']) ? (int)$_SESSION['station_id'] : 0;

if($reportId <= 0 || $stationId <= 0){
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

// Ensure report belongs to this station
$rStmt = $conn->prepare('SELECT report_id FROM reports WHERE report_id=? AND assigned_station_id=? LIMIT 1');
$rStmt->bind_param('ii', $reportId, $stationId);
$rStmt->execute();
if(!$rStmt->get_result()->fetch_assoc()){
    echo json_encode(['error' => 'Not found']);
    exit();
}

$stmt = $conn->prepare(
    'SELECT flag_id, status, admin_note, reviewed_at, created_at FROM report_flag_requests WHERE report_id=? AND station_id=? ORDER BY flag_id DESC LIMIT 1'
);
$stmt->bind_param('ii', $reportId, $stationId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if(!$row){
    echo json_encode(['hasFlag' => false]);
    exit();
}

echo json_encode([
    'hasFlag' => true,
    'flag' => $row,
]);

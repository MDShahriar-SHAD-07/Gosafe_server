<?php
require_once __DIR__ . '/../config/db.php';
session_start();

if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? null, ['police','fire'], true)){
    http_response_code(401);
    echo 'Unauthorized';
    exit();
}

require_once __DIR__ . '/../middleware/user_state.php';
gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);

require_once __DIR__ . '/../middleware/audit.php';

$reportId = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : null;

if($reason !== null && $reason !== '' && mb_strlen($reason) > 255){
    echo 'reason_too_long';
    exit();
}

if($reportId <= 0){
    echo 'invalid_report';
    exit();
}

$stationId = isset($_SESSION['station_id']) ? (int)$_SESSION['station_id'] : 0;
if($stationId <= 0){
    echo 'no_station';
    exit();
}

// Ensure report belongs to this station
$rStmt = $conn->prepare('SELECT report_id, image_path, video_path FROM reports WHERE report_id=? AND assigned_station_id=? LIMIT 1');
$rStmt->bind_param('ii', $reportId, $stationId);
$rStmt->execute();
$r = $rStmt->get_result()->fetch_assoc();

if(!$r){
    echo 'not_found';
    exit();
}

// Evidence check: must be empty
$img = $r['image_path'];
$vid = $r['video_path'];
$imgArr = $img ? json_decode($img, true) : null;
$vidArr = $vid ? json_decode($vid, true) : null;
$imgCount = is_array($imgArr) ? count($imgArr) : 0;
$vidCount = is_array($vidArr) ? count($vidArr) : 0;
if($imgCount > 0 || $vidCount > 0){
    echo 'has_evidence';
    exit();
}

// Prevent duplicate pending flag for this report+station
$dupStmt = $conn->prepare('SELECT flag_id FROM report_flag_requests WHERE report_id=? AND station_id=? AND status=1 LIMIT 1');
$dupStmt->bind_param('ii', $reportId, $stationId);
$dupStmt->execute();
if($dupStmt->get_result()->fetch_assoc()){
    echo 'pending_exists';
    exit();
}

$officerUserId = (int)$_SESSION['user_id'];
$ins = $conn->prepare('INSERT INTO report_flag_requests (report_id, station_id, officer_user_id, reason) VALUES (?, ?, ?, ?)');
$ins->bind_param('iiis', $reportId, $stationId, $officerUserId, $reason);
if($ins->execute()){
    $flagId = (int)$ins->insert_id;
    gosafe_audit_log($conn, $officerUserId, (string)$_SESSION['role'], 'report_flagged_no_evidence', 'reports', $reportId, [
        'flag_id' => $flagId,
        'station_id' => $stationId,
        'reason' => $reason,
    ]);
    echo 'flagged';
} else {
    echo 'error';
}

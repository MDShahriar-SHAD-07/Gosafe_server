<?php
require("../config/db.php");
session_start();

require_once __DIR__ . '/../middleware/user_state.php';
if(isset($_SESSION['user_id'])){
    gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);
}

require_once __DIR__ . '/../middleware/audit.php';

if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? null, ['police','fire'], true)){
    http_response_code(401);
    echo "Unauthorized";
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$station_id = isset($_SESSION['station_id']) ? (int)$_SESSION['station_id'] : null;

$requested_officer_name = isset($_POST['officer_name']) ? trim($_POST['officer_name']) : '';
$requested_station_name = isset($_POST['station_name']) ? trim($_POST['station_name']) : '';
$request_note = isset($_POST['note']) ? trim($_POST['note']) : null;

if($request_note !== null && $request_note !== '' && mb_strlen($request_note) > 255){
    echo "note_too_long";
    exit();
}

if($requested_officer_name === '' || mb_strlen($requested_officer_name) > 100){
    echo "invalid_officer_name";
    exit();
}

if($requested_station_name === '' || mb_strlen($requested_station_name) > 150){
    echo "invalid_station_name";
    exit();
}

// Prevent multiple pending requests per user
$pending_stmt = $conn->prepare("SELECT request_id FROM profile_change_requests WHERE requester_user_id=? AND status=1 LIMIT 1");
$pending_stmt->bind_param("i", $user_id);
$pending_stmt->execute();
$pending = $pending_stmt->get_result()->fetch_assoc();
if($pending){
    echo "pending_exists";
    exit();
}

// Fetch current values for comparison + snapshot
$user_stmt = $conn->prepare("SELECT name, station_id FROM users WHERE id=? AND role IN ('police','fire') LIMIT 1");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_row = $user_stmt->get_result()->fetch_assoc();

if(!$user_row){
    echo "user_not_found";
    exit();
}

$current_officer_name = $user_row['name'];
$station_id = $user_row['station_id'] !== null ? (int)$user_row['station_id'] : null;

if($station_id === null){
    echo "no_station_assigned";
    exit();
}

$current_station_name = null;
if($station_id !== null){
    $station_stmt = $conn->prepare("SELECT station_name FROM stations WHERE station_id=? LIMIT 1");
    $station_stmt->bind_param("i", $station_id);
    $station_stmt->execute();
    $station_row = $station_stmt->get_result()->fetch_assoc();
    $current_station_name = $station_row ? $station_row['station_name'] : null;
}

// No-change guard
if($requested_officer_name === $current_officer_name && $requested_station_name === ($current_station_name ?? '')){
    echo "no_change";
    exit();
}

$insert_stmt = $conn->prepare("INSERT INTO profile_change_requests (requester_user_id, station_id, current_officer_name, requested_officer_name, current_station_name, requested_station_name, request_note) VALUES (?, ?, ?, ?, ?, ?, ?)");
$insert_stmt->bind_param(
    "iisssss",
    $user_id,
    $station_id,
    $current_officer_name,
    $requested_officer_name,
    $current_station_name,
    $requested_station_name,
    $request_note
);

if($insert_stmt->execute()){
    gosafe_audit_log($conn, $user_id, (string)($_SESSION['role'] ?? null), 'profile_change_requested', 'profile_change_requests', (int)$insert_stmt->insert_id, [
        'station_id' => $station_id,
    ]);
    echo "pending";
} else {
    echo "error";
}
?>

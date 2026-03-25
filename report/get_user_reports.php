<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require("../config/db.php");
session_start();

if(!isset($_SESSION['user_id'])){
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

require_once __DIR__ . "/../middleware/user_state.php";
gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen'){
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

$citizen_id = intval($_SESSION['user_id']);

$stmt = $conn->prepare(
    "SELECT r.report_id, r.report_type, r.report_datetime, r.status, s.station_name\n" .
    "FROM reports r\n" .
    "JOIN stations s ON s.station_id = r.assigned_station_id\n" .
    "WHERE r.citizen_id = ?\n" .
    "ORDER BY r.created_at DESC"
);
$stmt->bind_param("i", $citizen_id);
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while($row = $result->fetch_assoc()){
    // normalize status to int (default: 1)
    if($row['status'] === null){
        $row['status'] = 1;
    }else{
        $row['status'] = intval($row['status']);
    }

    $rows[] = $row;
}

echo json_encode(["reports" => $rows]);

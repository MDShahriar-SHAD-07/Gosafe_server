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

$report_id = isset($_POST['report_id']) ? intval($_POST['report_id']) : 0;

if($report_id <= 0){
    echo json_encode(["error" => "Invalid request"]);
    exit();
}

$user_id = intval($_SESSION['user_id']);
$role = isset($_SESSION['role']) ? $_SESSION['role'] : null;

// Authorization:
// - citizen: can only view own reports
// - police/fire: can only view reports assigned to their station
if($role === 'citizen'){
    $stmt = $conn->prepare(
        "SELECT r.*, s.station_name, s.station_type\n" .
        "FROM reports r\n" .
        "JOIN stations s ON s.station_id = r.assigned_station_id\n" .
        "WHERE r.report_id=? AND r.citizen_id=?"
    );
    $stmt->bind_param("ii", $report_id, $user_id);
}else if($role === 'police' || $role === 'fire'){
    if(!isset($_SESSION['station_id'])){
        echo json_encode(["error" => "Unauthorized"]);
        exit();
    }

    $station_id = intval($_SESSION['station_id']);
    $stmt = $conn->prepare(
        "SELECT r.*, s.station_name, s.station_type\n" .
        "FROM reports r\n" .
        "JOIN stations s ON s.station_id = r.assigned_station_id\n" .
        "WHERE r.report_id=? AND r.assigned_station_id=?"
    );
    $stmt->bind_param("ii", $report_id, $station_id);
}else{
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

$stmt->execute();
$result = $stmt->get_result();

if($row = $result->fetch_assoc()){

    $image_files = json_decode($row['image_path'], true);
    $video_files = json_decode($row['video_path'], true);

    $all_files = [];

    if(is_array($image_files)){
        $all_files = array_merge($all_files, $image_files);
    }

    if(is_array($video_files)){
        $all_files = array_merge($all_files, $video_files);
    }

    $row['evidence_files'] = $all_files;

    echo json_encode($row);

}else{
    echo json_encode(["error" => "Not found"]);
}
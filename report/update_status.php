<?php
require("../config/db.php");
session_start();

if(isset($_SESSION['user_id'])){
    require_once __DIR__ . "/../middleware/user_state.php";
    gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);
}

if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['police','fire'], true)){
    echo "Unauthorized";
    exit();
}

require_once __DIR__ . '/../middleware/audit.php';

$report_id = intval($_POST['report_id']);
$status = intval($_POST['status']);

if(!in_array($status, [0,1,2])){
    echo "Invalid status";
    exit();
}

$stmt = $conn->prepare("UPDATE reports SET status=? WHERE report_id=? AND assigned_station_id=?");
$station_id = intval($_SESSION['station_id']);
$stmt->bind_param("iii", $status, $report_id, $station_id);

if($stmt->execute()){
    if($stmt->affected_rows > 0){
        gosafe_audit_log($conn, (int)$_SESSION['user_id'], (string)$_SESSION['role'], 'report_status_updated', 'reports', (int)$report_id, [
            'new_status' => (int)$status,
            'station_id' => (int)$station_id,
        ]);
        echo "success";
    } else {
        echo "no_change";
    }
}else{
    echo "error";
}
?>
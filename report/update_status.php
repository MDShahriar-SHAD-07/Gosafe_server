<?php
require("../config/db.php");
session_start();

if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['police','fire'], true)){
    echo "Unauthorized";
    exit();
}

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
        echo "success";
    } else {
        echo "no_change";
    }
}else{
    echo "error";
}
?>
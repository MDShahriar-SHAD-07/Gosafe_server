<?php
require("../config/db.php");
include("../middleware/admin_check.php");

$status_filter = null;
if(isset($_GET['status']) && in_array($_GET['status'], ['0','1','2'], true)){
    $status_filter = (int)$_GET['status'];
}

if($status_filter === null){
    $stmt = $conn->prepare(
        "SELECT pcr.*, u.role as requester_role, u.email as requester_email, s.station_type, s.station_name as station_current_name
         FROM profile_change_requests pcr
         JOIN users u ON u.id = pcr.requester_user_id
         LEFT JOIN stations s ON s.station_id = pcr.station_id
         ORDER BY pcr.status DESC, pcr.created_at DESC"
    );
} else {
    $stmt = $conn->prepare(
        "SELECT pcr.*, u.role as requester_role, u.email as requester_email, s.station_type, s.station_name as station_current_name
         FROM profile_change_requests pcr
         JOIN users u ON u.id = pcr.requester_user_id
         LEFT JOIN stations s ON s.station_id = pcr.station_id
         WHERE pcr.status = ?
         ORDER BY pcr.created_at DESC"
    );
    $stmt->bind_param("i", $status_filter);
}

$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while($row = $result->fetch_assoc()){
    $rows[] = $row;
}

header('Content-Type: application/json');
echo json_encode(["requests" => $rows]);
?>

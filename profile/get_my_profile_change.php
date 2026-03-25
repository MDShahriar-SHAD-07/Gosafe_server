<?php
require("../config/db.php");
session_start();

require_once __DIR__ . '/../middleware/user_state.php';
if(isset($_SESSION['user_id'])){
    gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);
}

if(!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? null, ['police','fire'], true)){
    http_response_code(401);
    echo "Unauthorized";
    exit();
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT request_id, status, requested_officer_name, requested_station_name, admin_note, reviewed_at, created_at FROM profile_change_requests WHERE requester_user_id=? ORDER BY request_id DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

header('Content-Type: application/json');

if($result->num_rows === 0){
    echo json_encode(["hasRequest" => false]);
    exit();
}

$row = $result->fetch_assoc();
echo json_encode([
    "hasRequest" => true,
    "request" => $row
]);
?>

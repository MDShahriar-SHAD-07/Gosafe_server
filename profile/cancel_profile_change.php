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
$request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;

if($request_id <= 0){
    echo "invalid_request";
    exit();
}

$stmt = $conn->prepare("DELETE FROM profile_change_requests WHERE request_id=? AND requester_user_id=? AND status=1");
$stmt->bind_param("ii", $request_id, $user_id);

if($stmt->execute()){
    echo $stmt->affected_rows > 0 ? "cancelled" : "not_found";
} else {
    echo "error";
}
?>

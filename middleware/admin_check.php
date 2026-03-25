<?php
session_start();

if(!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    http_response_code(403);
    echo "Forbidden";
    exit();
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/user_state.php";

$userId = (int)$_SESSION['user_id'];
$user = gosafe_fetch_user_state($conn, $userId);
if(!$user || ($user['role'] ?? null) !== 'admin'){
    http_response_code(403);
    echo "Forbidden";
    exit();
}

if((int)($user['is_banned'] ?? 0) === 1){
    http_response_code(403);
    echo "banned";
    exit();
}
?>

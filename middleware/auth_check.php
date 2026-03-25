<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../../Gosafe_client/landing_page/login.html");
    exit();
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/user_state.php";

$userId = (int)$_SESSION['user_id'];
$user = gosafe_fetch_user_state($conn, $userId);
if(!$user){
    session_unset();
    session_destroy();
    header("Location: ../../Gosafe_client/landing_page/login.html");
    exit();
}

// Keep session in sync (prevents stale officer/admin names, station ids, etc.)
$_SESSION['role'] = $user['role'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['station_id'] = $user['station_id'];

if((int)($user['is_banned'] ?? 0) === 1){
    gosafe_render_banned_page_and_exit($user['banned_reason'] ?? null);
}
?>
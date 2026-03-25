<?php
session_start();
require '../config/db.php';

require_once __DIR__ . '/../middleware/user_state.php';
if(isset($_SESSION['user_id'])){
    gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);
}

$role = $_SESSION['role'] ?? null;
if(!isset($_SESSION['user_id']) || !in_array($role, ['citizen','admin'], true)){
    echo "Unauthorized";
    exit();
}

$id = $_SESSION['user_id'];
$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];

// password change optional
if(!empty($password)){
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $email, $hashed, $id);
}
else{
    $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
    $stmt->bind_param("ssi", $name, $email, $id);
}

$stmt->execute();

// update session
$_SESSION['name'] = $name;
$_SESSION['email'] = $email;

if($role === 'admin'){
    header("Location: ../../Gosafe_client/dashboard/admin_dashboard.php");
}else{
    header("Location: ../../Gosafe_client/dashboard/user_dashboard.php");
}
exit();
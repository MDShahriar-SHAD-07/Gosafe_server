<?php
session_start();
require '../config/db.php';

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

header("Location: ../../Gosafe_client/dashboard/user_dashboard.php");
exit();
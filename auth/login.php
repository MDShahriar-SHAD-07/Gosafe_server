<?php
session_start();
require '../config/db.php';

$email = $_POST['email'];
$password = $_POST['password'];

$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Invalid email";
    exit();
}

$user = $result->fetch_assoc();

// 🔥 PASSWORD VERIFY (VERY IMPORTANT)
if (!password_verify($password, $user['password'])) {
    echo "Wrong password";
    exit();
}

// session set
$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['station_id'] = $user['station_id'];

// 🔥 ROLE BASED RESPONSE
echo $user['role'];
?>
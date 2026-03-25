<?php
session_start();
require '../config/db.php';

if(!isset($_POST['email'], $_POST['password'])){
    echo "Missing credentials";
    exit();
}

$email = trim($_POST['email']);
$password = $_POST['password'];

if($email === '' || $password === ''){
    echo "Missing credentials";
    exit();
}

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

    // ✅ Legacy support: some admin accounts may have a plaintext password stored.
    // Allow a one-time plaintext match ONLY for admin, then auto-migrate to password_hash.
    $stored = (string)$user['password'];
    $is_admin = ($user['role'] ?? null) === 'admin';

    if(!$is_admin || !hash_equals($stored, (string)$password)){
        echo "Wrong password";
        exit();
    }

    $new_hash = password_hash($password, PASSWORD_DEFAULT);
    $update_stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
    $update_stmt->bind_param("si", $new_hash, $user['id']);
    $update_stmt->execute();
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
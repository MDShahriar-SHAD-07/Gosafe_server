<?php
require '../config/db.php';

$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];
$nid = $_POST['nid'];

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// duplicate check
$check = $conn->prepare("SELECT id FROM users WHERE email=?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "Email already exists";
    exit();
}

// insert
$stmt = $conn->prepare("INSERT INTO users (role,name,email,password,nid) VALUES ('citizen',?,?,?,?)");
$stmt->bind_param("ssss", $name, $email, $hashedPassword, $nid);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}
?>
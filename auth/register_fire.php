<?php
require '../config/db.php';

$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];
$service_id = $_POST['service_id'];
$station_name = $_POST['station'];

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// 🔒 check email duplicate
$check = $conn->prepare("SELECT id FROM users WHERE email=?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "Email already exists";
    exit();
}

// 🔥 find fire station id
$stationQuery = $conn->prepare("SELECT id FROM stations WHERE station_name=? AND station_type='fire'");
$stationQuery->bind_param("s", $station_name);
$stationQuery->execute();
$stationResult = $stationQuery->get_result();

if ($stationResult->num_rows == 0) {
    echo "Invalid fire station";
    exit();
}

$station = $stationResult->fetch_assoc();
$station_id = $station['id'];

// insert user
$stmt = $conn->prepare("INSERT INTO users (role,name,email,password,fire_service_id,station_id) VALUES ('fire',?,?,?,?,?)");
$stmt->bind_param("ssssi", $name,$email,$hashedPassword,$service_id,$station_id);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}
?>
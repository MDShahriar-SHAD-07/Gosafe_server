<?php
require '../config/db.php';

$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];
$police_id = $_POST['police_id'];
$station_name = $_POST['station'];

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// 🔥 station lookup
$stationQuery = $conn->prepare("SELECT id FROM stations WHERE station_name=? AND station_type='police'");
$stationQuery->bind_param("s", $station_name);
$stationQuery->execute();
$stationResult = $stationQuery->get_result();

if ($stationResult->num_rows == 0) {
    echo "Invalid station";
    exit();
}

$check = $conn->prepare("SELECT id FROM users WHERE email=?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "Email already exists";
    exit();
}

$station = $stationResult->fetch_assoc();
$station_id = $station['id'];

// insert
$stmt = $conn->prepare("INSERT INTO users (role,name,email,password,police_id,station_id) VALUES ('police',?,?,?,?,?)");
$stmt->bind_param("ssssi", $name,$email,$hashedPassword,$police_id,$station_id);

$stmt->execute();

echo "success";
?>
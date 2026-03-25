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

// 🔥 station lookup (match police register behavior)
$stationQuery = $conn->prepare("\n    SELECT station_id \n    FROM stations \n    WHERE LOWER(station_name)=LOWER(?) \n    AND station_type='fire'\n");
$stationQuery->bind_param("s", $station_name);
$stationQuery->execute();
$stationResult = $stationQuery->get_result();

if ($stationResult->num_rows == 0) {
    echo "Invalid fire station";
    exit();
}

$station = $stationResult->fetch_assoc();
$station_id = $station['station_id'];

// insert user
$stmt = $conn->prepare("\n    INSERT INTO users (role,name,email,password,fire_id,station_id)\n    VALUES ('fire',?,?,?,?,?)\n");
$stmt->bind_param("ssssi", $name,$email,$hashedPassword,$service_id,$station_id);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "error";
}
?>
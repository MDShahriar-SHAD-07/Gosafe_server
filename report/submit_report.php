<?php
include("../config/db.php");
session_start();

// 🔒 Session check
if (!isset($_SESSION['user_id'])) {
    echo "Unauthorized access";
    exit();
}

require_once __DIR__ . "/../middleware/user_state.php";
gosafe_require_not_banned_api($conn, (int)$_SESSION['user_id']);

require_once __DIR__ . '/../middleware/audit.php';

$citizen_id = $_SESSION['user_id'];

// 🔹 Get form data
$type = trim($_POST['type']);
$details = trim($_POST['details']);
$time = $_POST['time'];
$lat = $_POST['latitude'];
$lng = $_POST['longitude'];

// 🔥 Decide police or fire
$type_lower = strtolower($type);

$fire_types = ["gas leakage", "animal rescue", "human rescue"];

if (in_array($type_lower, $fire_types)) {
    $station_type = "fire";
} else {
    $station_type = "police";
}

// 🔥 Find nearest station
$sql = "SELECT station_id, latitude, longitude,
(POWER(latitude - ?, 2) + POWER(longitude - ?, 2)) AS distance
FROM stations
WHERE station_type = ?
ORDER BY distance ASC
LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("dds", $lat, $lng, $station_type);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "No station found";
    exit();
}

$row = $result->fetch_assoc();
$assigned_station_id = $row['station_id'];


// 🔥 MULTIPLE FILE UPLOAD (IMAGE + VIDEO SEPARATE)
$image_files = [];
$video_files = [];

if (isset($_FILES['evidence'])) {

    $files = $_FILES['evidence'];

    for ($i = 0; $i < count($files['name']); $i++) {

        if ($files['error'][$i] == 0) {

            $file_name = time() . "_" . basename($files['name'][$i]);
            $target_path = __DIR__ . "/../uploads/" . $file_name;

            if (move_uploaded_file($files['tmp_name'][$i], $target_path)) {

                // 🔥 TYPE CHECK
                if (strpos($files['type'][$i], 'image') !== false) {
                    $image_files[] = $file_name;
                } elseif (strpos($files['type'][$i], 'video') !== false) {
                    $video_files[] = $file_name;
                }
            }
        }
    }
}

// JSON encode
$image_path = !empty($image_files) ? json_encode($image_files) : NULL;
$video_path = !empty($video_files) ? json_encode($video_files) : NULL;

// 🔥 Insert report
$sql2 = "INSERT INTO reports 
(report_type, report_details, report_datetime, latitude, longitude, image_path, video_path, citizen_id, assigned_station_id)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt2 = $conn->prepare($sql2);

$stmt2->bind_param(
    "sssddssii",
    $type,
    $details,
    $time,
    $lat,
    $lng,
    $image_path,
    $video_path,
    $citizen_id,
    $assigned_station_id
);

if ($stmt2->execute()) {
    gosafe_audit_log($conn, (int)$citizen_id, (string)($_SESSION['role'] ?? null), 'report_submitted', 'reports', (int)$stmt2->insert_id, [
        'report_type' => $type,
        'assigned_station_id' => (int)$assigned_station_id,
        'has_evidence' => (!empty($image_files) || !empty($video_files)),
    ]);
    echo "Report submitted successfully";
} else {
    echo "Error: " . $stmt2->error;
}
?>
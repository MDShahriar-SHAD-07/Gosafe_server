<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require("../config/db.php");
session_start();

if(!isset($_SESSION['user_id'])){
    echo json_encode(["error" => "Unauthorized"]);
    exit();
}

$report_id = isset($_POST['report_id']) ? intval($_POST['report_id']) : 0;

$stmt = $conn->prepare("SELECT * FROM reports WHERE report_id=?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if($row = $result->fetch_assoc()){

    $image_files = json_decode($row['image_path'], true);
    $video_files = json_decode($row['video_path'], true);

    $all_files = [];

    if(is_array($image_files)){
        $all_files = array_merge($all_files, $image_files);
    }

    if(is_array($video_files)){
        $all_files = array_merge($all_files, $video_files);
    }

    $row['evidence_files'] = $all_files;

    echo json_encode($row);

}else{
    echo json_encode(["error" => "Not found"]);
}
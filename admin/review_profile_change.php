<?php
require("../config/db.php");
include("../middleware/admin_check.php");
require_once __DIR__ . '/../middleware/audit.php';

$admin_user_id = (int)$_SESSION['user_id'];
$request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$admin_note = isset($_POST['admin_note']) ? trim($_POST['admin_note']) : null;

if($admin_note !== null && $admin_note !== '' && mb_strlen($admin_note) > 255){
    echo "note_too_long";
    exit();
}

if($request_id <= 0){
    echo "invalid_request";
    exit();
}

if(!in_array($action, ['approve','reject'], true)){
    echo "invalid_action";
    exit();
}

// Load request (must be pending)
$req_stmt = $conn->prepare(
    "SELECT pcr.*, u.role as requester_role
     FROM profile_change_requests pcr
     JOIN users u ON u.id = pcr.requester_user_id
     WHERE pcr.request_id=? AND pcr.status=1
     LIMIT 1"
);
$req_stmt->bind_param("i", $request_id);
$req_stmt->execute();
$req = $req_stmt->get_result()->fetch_assoc();

if(!$req){
    echo "not_found";
    exit();
}

if(!in_array($req['requester_role'], ['police','fire'], true)){
    echo "invalid_requester";
    exit();
}

if($action === 'reject'){
    $rej_stmt = $conn->prepare("UPDATE profile_change_requests SET status=0, admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE request_id=? AND status=1");
    $rej_stmt->bind_param("isi", $admin_user_id, $admin_note, $request_id);
    if($rej_stmt->execute() && $rej_stmt->affected_rows > 0){
        gosafe_audit_log($conn, $admin_user_id, 'admin', 'profile_change_rejected', 'profile_change_requests', $request_id, [
            'admin_note' => $admin_note,
            'requester_user_id' => (int)$req['requester_user_id'],
        ]);
        echo "rejected";
    } else {
        echo "error";
    }
    exit();
}

$conn->begin_transaction();
try {
    $requester_user_id = (int)$req['requester_user_id'];
    $station_id = $req['station_id'] !== null ? (int)$req['station_id'] : null;

    $requested_officer_name = $req['requested_officer_name'];
    $requested_station_name = $req['requested_station_name'];

    if($requested_officer_name !== null && $requested_officer_name !== ''){
        $u_stmt = $conn->prepare("UPDATE users SET name=? WHERE id=? AND role IN ('police','fire')");
        $u_stmt->bind_param("si", $requested_officer_name, $requester_user_id);
        $u_stmt->execute();
    }

    if($station_id !== null && $requested_station_name !== null && $requested_station_name !== ''){
        $s_stmt = $conn->prepare("UPDATE stations SET station_name=? WHERE station_id=?");
        $s_stmt->bind_param("si", $requested_station_name, $station_id);
        $s_stmt->execute();
    }

    $app_stmt = $conn->prepare("UPDATE profile_change_requests SET status=2, admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE request_id=? AND status=1");
    $app_stmt->bind_param("isi", $admin_user_id, $admin_note, $request_id);
    $app_stmt->execute();

    if($app_stmt->affected_rows <= 0){
        throw new Exception('request_not_updated');
    }

    $conn->commit();
    gosafe_audit_log($conn, $admin_user_id, 'admin', 'profile_change_approved', 'profile_change_requests', $request_id, [
        'admin_note' => $admin_note,
        'requester_user_id' => (int)$req['requester_user_id'],
        'station_id' => $req['station_id'] !== null ? (int)$req['station_id'] : null,
    ]);
    echo "approved";
} catch (Exception $e){
    $conn->rollback();
    echo "error";
}
?>

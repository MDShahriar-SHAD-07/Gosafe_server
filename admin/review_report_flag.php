<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/admin_check.php';
require_once __DIR__ . '/../middleware/audit.php';

$adminUserId = (int)($_SESSION['user_id'] ?? 0);

$flagId = isset($_POST['flag_id']) ? (int)$_POST['flag_id'] : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$adminNote = isset($_POST['admin_note']) ? trim($_POST['admin_note']) : null;
$banUser = isset($_POST['ban_user']) ? (int)$_POST['ban_user'] : 0;
$banReason = isset($_POST['ban_reason']) ? trim($_POST['ban_reason']) : null;

if($adminNote !== null && $adminNote !== '' && mb_strlen($adminNote) > 255){
    echo 'note_too_long';
    exit();
}

if($banReason !== null && $banReason !== '' && mb_strlen($banReason) > 255){
    echo 'ban_reason_too_long';
    exit();
}

if($flagId <= 0){
    echo 'invalid_flag';
    exit();
}

if(!in_array($action, ['approve','reject'], true)){
    echo 'invalid_action';
    exit();
}

$flagStmt = $conn->prepare(
    "SELECT rfr.*, r.citizen_id, r.assigned_station_id\n" .
    "FROM report_flag_requests rfr\n" .
    "JOIN reports r ON r.report_id = rfr.report_id\n" .
    "WHERE rfr.flag_id=? AND rfr.status=1\n" .
    "LIMIT 1"
);
$flagStmt->bind_param('i', $flagId);
$flagStmt->execute();
$flag = $flagStmt->get_result()->fetch_assoc();

if(!$flag){
    echo 'not_found';
    exit();
}

$reportId = (int)$flag['report_id'];
$citizenId = (int)$flag['citizen_id'];

if($action === 'reject'){
    $rej = $conn->prepare('UPDATE report_flag_requests SET status=0, admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE flag_id=? AND status=1');
    $rej->bind_param('isi', $adminUserId, $adminNote, $flagId);
    if($rej->execute() && $rej->affected_rows > 0){
        gosafe_audit_log($conn, $adminUserId, 'admin', 'report_flag_rejected', 'report_flag_requests', $flagId, [
            'report_id' => $reportId,
            'admin_note' => $adminNote,
        ]);
        echo 'rejected';
    } else {
        echo 'error';
    }
    exit();
}

$conn->begin_transaction();
try {
    $app = $conn->prepare('UPDATE report_flag_requests SET status=2, admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE flag_id=? AND status=1');
    $app->bind_param('isi', $adminUserId, $adminNote, $flagId);
    $app->execute();
    if($app->affected_rows <= 0){
        throw new Exception('flag_not_updated');
    }

    gosafe_audit_log($conn, $adminUserId, 'admin', 'report_flag_approved', 'report_flag_requests', $flagId, [
        'report_id' => $reportId,
        'admin_note' => $adminNote,
    ]);

    $didBan = false;
    if($banUser === 1){
        // Do not ban admins even if a report is somehow linked incorrectly
        $uCheck = $conn->prepare('SELECT role, is_banned FROM users WHERE id=? LIMIT 1');
        $uCheck->bind_param('i', $citizenId);
        $uCheck->execute();
        $uRow = $uCheck->get_result()->fetch_assoc();
        if($uRow && ($uRow['role'] ?? null) !== 'admin' && (int)($uRow['is_banned'] ?? 0) === 0){
            $finalReason = ($banReason !== null && $banReason !== '') ? $banReason : ($adminNote ?: 'Banned after report verification.');
            $ban = $conn->prepare('UPDATE users SET is_banned=1, banned_reason=?, banned_at=NOW(), banned_by=? WHERE id=?');
            $ban->bind_param('sii', $finalReason, $adminUserId, $citizenId);
            $ban->execute();
            if($ban->affected_rows > 0){
                $didBan = true;
                gosafe_audit_log($conn, $adminUserId, 'admin', 'user_banned_via_report_flag', 'users', $citizenId, [
                    'report_id' => $reportId,
                    'flag_id' => $flagId,
                    'reason' => $finalReason,
                ]);
            }
        }
    }

    $conn->commit();
    echo $didBan ? 'approved_banned' : 'approved';
} catch (Exception $e){
    $conn->rollback();
    echo 'error';
}

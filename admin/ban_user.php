<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/admin_check.php';
require_once __DIR__ . '/../middleware/audit.php';

$adminUserId = (int)($_SESSION['user_id'] ?? 0);

$userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : null;

if($reason !== null && $reason !== '' && mb_strlen($reason) > 255){
    echo 'reason_too_long';
    exit();
}

if($userId <= 0){
    echo 'invalid_user';
    exit();
}

if(!in_array($action, ['ban','unban'], true)){
    echo 'invalid_action';
    exit();
}

if($userId === $adminUserId){
    echo 'cannot_self';
    exit();
}

$uStmt = $conn->prepare('SELECT id, role, is_banned FROM users WHERE id=? LIMIT 1');
$uStmt->bind_param('i', $userId);
$uStmt->execute();
$u = $uStmt->get_result()->fetch_assoc();

if(!$u){
    echo 'not_found';
    exit();
}

if(($u['role'] ?? null) === 'admin'){
    echo 'cannot_ban_admin';
    exit();
}

if($action === 'ban'){
    if((int)$u['is_banned'] === 1){
        echo 'already_banned';
        exit();
    }

    $stmt = $conn->prepare('UPDATE users SET is_banned=1, banned_reason=?, banned_at=NOW(), banned_by=? WHERE id=?');
    $stmt->bind_param('sii', $reason, $adminUserId, $userId);
    if($stmt->execute() && $stmt->affected_rows > 0){
        gosafe_audit_log($conn, $adminUserId, 'admin', 'user_banned', 'users', $userId, [
            'reason' => $reason,
        ]);
        echo 'banned';
    } else {
        echo 'error';
    }
    exit();
}

// unban
if((int)$u['is_banned'] === 0){
    echo 'already_unbanned';
    exit();
}

$stmt = $conn->prepare('UPDATE users SET is_banned=0, banned_reason=NULL, banned_at=NULL, banned_by=NULL WHERE id=?');
$stmt->bind_param('i', $userId);
if($stmt->execute() && $stmt->affected_rows > 0){
    gosafe_audit_log($conn, $adminUserId, 'admin', 'user_unbanned', 'users', $userId, null);
    echo 'unbanned';
} else {
    echo 'error';
}

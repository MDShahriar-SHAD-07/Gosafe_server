<?php

/**
 * Lightweight audit logger.
 * Stores non-sensitive details in JSON (longtext).
 */
function gosafe_audit_log(mysqli $conn, ?int $actorUserId, ?string $actorRole, string $action, ?string $entityType = null, ?int $entityId = null, $details = null): void {
    $detailsJson = null;
    if($details !== null){
        try {
            $detailsJson = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e){
            $detailsJson = null;
        }
    }

    $stmt = $conn->prepare(
        "INSERT INTO audit_logs (actor_user_id, actor_role, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?, ?)"
    );
    if(!$stmt){
        return;
    }

    $stmt->bind_param(
        "isssis",
        $actorUserId,
        $actorRole,
        $action,
        $entityType,
        $entityId,
        $detailsJson
    );
    $stmt->execute();
}

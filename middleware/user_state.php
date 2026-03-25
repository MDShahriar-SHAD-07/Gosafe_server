<?php

/**
 * Fetches a minimal user record needed for session sync / banned checks.
 * Never returns password.
 */
function gosafe_fetch_user_state(mysqli $conn, int $userId): ?array {
    $stmt = $conn->prepare("SELECT id, role, name, email, station_id, is_banned, banned_reason FROM users WHERE id=? LIMIT 1");
    if(!$stmt){
        return null;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}

/**
 * For API endpoints: blocks banned users with a 403 + plain response.
 */
function gosafe_require_not_banned_api(mysqli $conn, int $userId): void {
    $user = gosafe_fetch_user_state($conn, $userId);
    if(!$user){
        http_response_code(401);
        echo "Unauthorized";
        exit();
    }
    if((int)($user['is_banned'] ?? 0) === 1){
        http_response_code(403);
        echo "banned";
        exit();
    }
}

/**
 * For HTML pages: renders a locked screen and exits if banned.
 */
function gosafe_render_banned_page_and_exit(?string $reason = null): void {
    $safeReason = $reason ? htmlspecialchars($reason, ENT_QUOTES) : null;
    http_response_code(403);
    echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><title>Account Banned</title><script src=\"https://cdn.tailwindcss.com\"></script></head><body class=\"min-h-screen bg-slate-950 text-slate-100\">";
    echo "<div class=\"max-w-xl mx-auto px-6 py-16\">";
    echo "<div class=\"rounded-3xl border border-white/10 bg-white/5 p-8\">";
    echo "<div class=\"text-sm font-black uppercase tracking-widest text-rose-300\">Access restricted</div>";
    echo "<h1 class=\"mt-3 text-3xl font-extrabold\">Your account is banned</h1>";
    echo "<p class=\"mt-3 text-slate-300 font-semibold\">You can log in, but you can't use GoSafe features while this ban is active.</p>";
    if($safeReason){
        echo "<div class=\"mt-5 rounded-2xl border border-white/10 bg-white/5 p-4\">";
        echo "<div class=\"text-xs font-black uppercase tracking-widest text-slate-400\">Reason</div>";
        echo "<div class=\"mt-1 text-sm font-bold\">{$safeReason}</div>";
        echo "</div>";
    }
    echo "<div class=\"mt-6 flex gap-3\">";
    echo "<a href=\"../../Gosafe_server/auth/logout.php\" class=\"inline-flex items-center justify-center px-5 py-3 rounded-2xl font-extrabold bg-white/10 hover:bg-white/15 border border-white/10\">Log out</a>";
    echo "</div>";
    echo "</div></div></body></html>";
    exit();
}

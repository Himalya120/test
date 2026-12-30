<?php
/**
 * Authentication & permissions.
 */
defined('HANIEF_ROOT') || exit;

const REMEMBER_COOKIE = 'hanief_remember';
const REMEMBER_DAYS = 30;

function find_user(int $id): ?array
{
    return q_one('SELECT * FROM users WHERE id = ?', [$id]);
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    if (!empty($_SESSION['uid'])) {
        $u = find_user((int)$_SESSION['uid']);
        if ($u && $u['role'] !== 'suspended') {
            $user = $u;
            return $user;
        }
        unset($_SESSION['uid']);
    }

    // Remember-me cookie: uid:plain_token
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if ($cookie !== '' && str_contains($cookie, ':')) {
        [$uid, $token] = explode(':', $cookie, 2);
        $u = find_user((int)$uid);
        if ($u && !empty($u['remember_token']) && hash_equals($u['remember_token'], hash('sha256', $token)) && $u['role'] !== 'suspended') {
            login_session($u);
            $user = $u;
            return $user;
        }
    }
    return null;
}

function login_session(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['uid'] = (int)$user['id'];
    unset($_SESSION['visit_tracked_uid']);
}

function login_user(array $user, bool $remember = false): void
{
    login_session($user);
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        db_update('users', ['remember_token' => hash('sha256', $token)], 'id = ?', [(int)$user['id']]);
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie(REMEMBER_COOKIE, $user['id'] . ':' . $token, [
            'expires' => time() + 86400 * REMEMBER_DAYS,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            'samesite' => 'Lax',
        ]);
    }
}

function logout_user(): void
{
    $u = current_user();
    if ($u) {
        db_update('users', ['remember_token' => null], 'id = ?', [(int)$u['id']]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    setcookie(REMEMBER_COOKIE, '', time() - 3600, '/');
    session_destroy();
}

/* ---------------- Login rate limiting ----------------
 * Failed logins are counted in the login_attempts table (15-minute window):
 *   - 6 failures for the same identifier + IP, or
 *   - 20 failures from the same IP (across any identifiers).
 * A successful login clears that identifier + IP pair. */

const LOGIN_THROTTLE_WINDOW = 900;
const LOGIN_THROTTLE_PER_IDENT_IP = 6;
const LOGIN_THROTTLE_PER_IP = 20;

function login_client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function login_ident_hash(string $identifier): string
{
    return hash('sha256', strtolower(trim($identifier)));
}

function login_throttle_rule_wait(string $where, array $params, int $limit): int
{
    $rows = q_all(
        'SELECT attempted_at FROM login_attempts WHERE ' . $where . ' AND attempted_at >= ? ORDER BY attempted_at DESC, id DESC LIMIT ' . $limit,
        array_merge($params, [date('Y-m-d H:i:s', time() - LOGIN_THROTTLE_WINDOW)])
    );
    if (count($rows) < $limit) {
        return 0;
    }
    $oldest = strtotime((string)$rows[count($rows) - 1]['attempted_at']);
    if ($oldest === false) {
        return LOGIN_THROTTLE_WINDOW;
    }
    return max(1, $oldest + LOGIN_THROTTLE_WINDOW - time() + 1);
}

/**
 * Seconds the visitor must wait before trying to log in again (0 = allowed).
 */
function login_throttle_remaining(string $identifier): int
{
    try {
        $hash = login_ident_hash($identifier);
        $ip = login_client_ip();
        $pair = login_throttle_rule_wait('ident_hash = ? AND ip = ?', [$hash, $ip], LOGIN_THROTTLE_PER_IDENT_IP);
        $perIp = login_throttle_rule_wait('ip = ?', [$ip], LOGIN_THROTTLE_PER_IP);
        return max($pair, $perIp);
    } catch (Throwable $e) {
        return 0;
    }
}

function login_throttle_record(string $identifier): void
{
    try {
        q_exec(
            'INSERT INTO login_attempts (ident_hash, ip, attempted_at) VALUES (?, ?, ?)',
            [login_ident_hash($identifier), login_client_ip(), date('Y-m-d H:i:s')]
        );
        // Occasional housekeeping so the table never grows without bound.
        if (random_int(1, 25) === 1) {
            q_exec('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        }
    } catch (Throwable $e) {
        // Never block login because of a logging failure.
    }
}

function login_throttle_clear(string $identifier): void
{
    try {
        q_exec('DELETE FROM login_attempts WHERE ident_hash = ? AND ip = ?', [login_ident_hash($identifier), login_client_ip()]);
    } catch (Throwable $e) {
    }
}

function is_admin(?array $u): bool
{
    return $u !== null && in_array($u['role'], ['admin', 'super'], true);
}

function is_super(?array $u): bool
{
    return $u !== null && $u['role'] === 'super';
}

function fixed_super_usernames(): array
{
    return ['daei_amir120', 'torkan11'];
}

function is_fixed_super(?array $u): bool
{
    if (!$u) {
        return false;
    }
    return in_array(strtolower((string)($u['username'] ?? '')), fixed_super_usernames(), true);
}

function permission_defs(): array
{
    return [
        'tournaments' => 'perm_tournaments',
        'events'      => 'perm_events',
        'support'     => 'perm_support',
        'requests'    => 'perm_requests',
        'meetings'    => 'perm_meetings',
        'announcements' => 'perm_announcements',
        'admins'      => 'perm_admins',
    ];
}

function user_permissions(?array $u): array
{
    if (!$u) {
        return [];
    }
    if (is_super($u)) {
        return array_keys(permission_defs());
    }
    $p = json_decode((string)($u['permissions'] ?? '[]'), true);
    return is_array($p) ? $p : [];
}

function can(string $perm): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    if (is_super($u)) {
        return true;
    }
    return in_array($perm, user_permissions($u), true);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash_set('error', t('tournament_login_needed'));
        redirect('login');
    }
    return $u;
}

function require_admin(): array
{
    $u = current_user();
    if (!is_admin($u)) {
        redirect($u ? 'panel/dashboard' : 'login');
    }
    return $u;
}

function require_perm(string $perm): array
{
    $u = require_admin();
    if (!can($perm)) {
        http_response_code(403);
        render_error_page(403, t('no_permission'));
        exit;
    }
    return $u;
}

/**
 * Verification codes no longer exist (R4): accounts are activated directly at
 * registration/login. Kept as a harmless no-op for backwards compatibility;
 * nothing is written to the `verifications` table and no SMS/email is sent.
 */
function issue_verification(array $user): void
{
    return;
}

/**
 * Activity tier of a member (based on non-deleted messages and visits).
 * Returns ['key' => top|mid|low, 'icon' => 🔥|🎮|🌙, 'label' => ...].
 */
function activity_tier(array $u): array
{
    $uid = (int)($u['id'] ?? 0);
    $msgs = 0;
    if ($uid > 0) {
        try {
            $msgs = (int)q_val('SELECT COUNT(*) FROM messages WHERE user_id = ? AND deleted = 0', [$uid]);
        } catch (Throwable $e) {
            $msgs = 0;
        }
    }
    $visits = (int)($u['visit_count'] ?? 0);
    $score = $msgs + $visits * 2;
    if ($msgs >= 25 || $visits >= 15 || $score >= 40) {
        return ['key' => 'top', 'icon' => '🔥', 'label' => 'همیشه آنلاین'];
    }
    if ($msgs >= 5 || $visits >= 5 || $score >= 10) {
        return ['key' => 'mid', 'icon' => '🎮', 'label' => 'رفیق همیشگی'];
    }
    return ['key' => 'low', 'icon' => '🌙', 'label' => 'کم‌پیدا'];
}

/**
 * Ensure a support conversation exists for the user and return it.
 */
function ensure_support_conversation(int $userId): array
{
    $conv = q_one("SELECT * FROM conversations WHERE type = 'support' AND user_id = ? ORDER BY id ASC LIMIT 1", [$userId]);
    if ($conv) {
        // Chats without an eligible regular admin (unassigned, or owned by a super
        // admin / admin without chat permission) are reassigned right away.
        $ownerUser = !empty($conv['assigned_admin_id']) ? find_user((int)$conv['assigned_admin_id']) : null;
        $ownerOk = $ownerUser && ($ownerUser['role'] ?? '') === 'admin' && in_array('chat', user_permissions($ownerUser), true);
        if (!$ownerOk) {
            try {
                $owner = support_assign_conversation_id((int)$conv['id'], true);
                $conv['assigned_admin_id'] = $owner;
            } catch (Throwable $e) {
            }
        }
        return $conv;
    }
    $id = db_insert('conversations', [
        'type' => 'support',
        'title' => '',
        'avatar' => null,
        'user_id' => $userId,
        'created_by' => $userId,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    try {
        // Round-robin between regular admins who can answer chats (super admins excluded).
        support_assign_conversation_id($id);
    } catch (Throwable $e) {
    }
    return q_one('SELECT * FROM conversations WHERE id = ?', [$id]);
}

/**
 * Default conversations that always exist (channel + group).
 */
function ensure_default_conversations(): void
{
    if (!q_one("SELECT id FROM conversations WHERE type = 'channel' LIMIT 1")) {
        db_insert('conversations', [
            'type' => 'channel',
            'title' => '',
            'avatar' => null,
            'user_id' => null,
            'created_by' => null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
    if (!q_one("SELECT id FROM conversations WHERE type = 'group' LIMIT 1")) {
        db_insert('conversations', [
            'type' => 'group',
            'title' => '',
            'avatar' => null,
            'user_id' => null,
            'created_by' => null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}

/* ───────── نام کاربری یکتا (طرح تأییدشده) ───────── */

function concept_reserved_usernames(): array
{
    return ['admin', 'hanief', 'support', 'moderator', 'root'];
}

function concept_normalize_username(string $raw): string
{
    return strtolower(trim($raw));
}

function concept_valid_username(string $raw): bool
{
    return (bool)preg_match('/^[A-Za-z][A-Za-z0-9_]{2,19}$/', trim($raw));
}

function concept_username_available(string $raw): array
{
    $u = concept_normalize_username($raw);
    if (!concept_valid_username($u)) {
        return ['ok' => false, 'reason' => 'format'];
    }
    if (in_array($u, concept_reserved_usernames(), true)) {
        return ['ok' => false, 'reason' => 'taken'];
    }
    $exists = q_one('SELECT id FROM users WHERE LOWER(username) = ? LIMIT 1', [$u]);
    if ($exists) {
        return ['ok' => false, 'reason' => 'taken'];
    }
    return ['ok' => true, 'reason' => ''];
}

function concept_normalize_mobile(string $raw): string
{
    $d = strtr(trim($raw), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    return preg_replace('/[\s\-()]/', '', $d) ?? '';
}

function concept_valid_mobile(string $raw): bool
{
    return (bool)preg_match('/^09\d{9}$/', concept_normalize_mobile($raw));
}

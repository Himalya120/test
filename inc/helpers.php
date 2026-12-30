<?php
/**
 * General helpers for Hanief.
 */
defined('HANIEF_ROOT') || exit;

/* ---------------- Config ---------------- */

function config(?string $key = null, $default = null)
{
    $cfg = $GLOBALS['CONFIG'] ?? [];
    if ($key === null) {
        return $cfg;
    }
    return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
}

function admin_path(): string
{
    $p = trim((string)config('admin_path', 'hanief-admin'), '/');
    return $p !== '' ? $p : 'hanief-admin';
}

/* ---------------- URLs ---------------- */

function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = str_replace('\\', '/', dirname($script));
        $dir = rtrim($dir, '/');
        $base = ($dir === '.' || $dir === '') ? '' : $dir;
    }
    return $base;
}

/**
 * Build an absolute-site URL for a route path (no leading slash).
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return base_path() . '/' . $path;
}

function asset(string $path): string
{
    return base_path() . '/assets/' . ltrim($path, '/');
}

function upload_url(?string $rel): string
{
    if (!$rel) {
        return '';
    }
    if (preg_match('~^https?://~i', $rel)) {
        return $rel;
    }
    return base_path() . '/' . ltrim($rel, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function redirect_url(string $absolute): void
{
    header('Location: ' . $absolute);
    exit;
}

function current_route(): string
{
    return $GLOBALS['ROUTE'] ?? '';
}

/* ---------------- Output escaping ---------------- */

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nl2br_e($value): string
{
    return nl2br(e((string)$value));
}

/* ---------------- Request helpers ---------------- */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $key, $default = '')
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals((string)($_SESSION['_csrf'] ?? ''), $sent);
}

function require_csrf(): void
{
    if (!csrf_valid()) {
        if (wants_json()) {
            json_out(['ok' => false, 'error' => 'csrf'], 419);
        }
        http_response_code(419);
        exit(t('csrf_error'));
    }
}

function wants_json(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/* ---------------- Flash messages ---------------- */

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
}

function flash_pull(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}

/* ---------------- Digits / dates ---------------- */

function fa_digits($str): string
{
    return strtr((string)$str, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

function en_digits($str): string
{
    return strtr((string)$str, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
}

function n($value): string
{
    return lang() === 'fa' ? fa_digits((string)$value) : (string)$value;
}

function g2j(int $gy, int $gm, int $gd): array
{
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * ((int)($days / 12053)));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $jy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + (int)($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

/**
 * Format a MySQL datetime according to the active language.
 */
function fmt_date(?string $datetime, bool $withTime = true): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '—';
    }
    if (lang() === 'fa') {
        [$jy, $jm, $jd] = g2j((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
        $out = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
        if ($withTime) {
            $out .= ' - ' . date('H:i', $ts);
        }
        return fa_digits($out);
    }
    return date('Y-m-d', $ts) . ($withTime ? ' ' . date('H:i', $ts) : '');
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '';
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return t('just_now');
    }
    if ($diff < 3600) {
        return t('minutes_ago', [':n' => (string)(int)($diff / 60)]);
    }
    if ($diff < 86400) {
        return t('hours_ago', [':n' => (string)(int)($diff / 3600)]);
    }
    if ($diff < 86400 * 7) {
        return t('days_ago', [':n' => (string)(int)($diff / 86400)]);
    }
    return fmt_date($datetime, false);
}

/* ---------------- Input normalization ---------------- */

function normalize_phone(string $raw): string
{
    $raw = en_digits($raw);
    $raw = preg_replace('/[^0-9+]/', '', $raw);
    if (str_starts_with($raw, '+98')) {
        $raw = '0' . substr($raw, 3);
    } elseif (str_starts_with($raw, '0098')) {
        $raw = '0' . substr($raw, 4);
    } elseif (str_starts_with($raw, '98') && strlen($raw) === 12) {
        $raw = '0' . substr($raw, 2);
    } elseif (preg_match('~^9\d{9}$~', $raw)) {
        $raw = '0' . $raw;
    }
    return $raw;
}

function is_valid_phone(string $phone): bool
{
    return (bool)preg_match('~^09\d{9}$~', $phone);
}

function is_email(string $s): bool
{
    return filter_var($s, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Detect whether the given identifier is an email or a phone.
 * Returns ['channel' => 'email'|'phone', 'value' => normalized] or null.
 */
function parse_identifier(string $raw): ?array
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    if (str_contains($raw, '@')) {
        $email = strtolower($raw);
        return is_email($email) ? ['channel' => 'email', 'value' => $email] : null;
    }
    $phone = normalize_phone($raw);
    return is_valid_phone($phone) ? ['channel' => 'phone', 'value' => $phone] : null;
}

/* ---------------- Uploads ---------------- */

function uploads_dir(): string
{
    $dir = HANIEF_ROOT . '/uploads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function media_type_from_ext(string $ext): string
{
    $ext = strtolower($ext);
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true)) {
        return $ext === 'gif' ? 'gif' : 'image';
    }
    if (in_array($ext, ['mp4', 'webm', 'mov', 'm4v', 'ogg'], true)) {
        return 'video';
    }
    if ($ext === 'svg') {
        return 'image';
    }
    return 'file';
}

/**
 * Store a single uploaded file array ($_FILES[...]).
 * Returns ['ok'=>bool, 'path'=>string, 'type'=>string, 'error'=>string]
 */
function store_upload(array $file, array $allowedExts, ?int $maxMb = null): array
{
    $fail = static fn(string $err) => ['ok' => false, 'path' => '', 'type' => '', 'error' => $err];
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $fail('no_file');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return $fail('upload_error');
    }
    $maxMb = $maxMb ?? (int)config('uploads_max_mb', 25);
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxMb * 1024 * 1024) {
        return $fail('too_large');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return $fail('upload_error');
    }
    $orig = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return $fail('bad_type');
    }
    // basic image sanity check (skip svg)
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true)) {
        if (@getimagesize($file['tmp_name']) === false) {
            return $fail('bad_type');
        }
    }
    $sub = date('Ym');
    $dir = uploads_dir() . '/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return $fail('server_error');
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    $target = $dir . '/' . $name;
    if (!@move_uploaded_file($file['tmp_name'], $target)) {
        return $fail('server_error');
    }
    @chmod($target, 0644);
    return ['ok' => true, 'path' => 'uploads/' . $sub . '/' . $name, 'type' => media_type_from_ext($ext), 'error' => ''];
}

/**
 * Upload from an HTML field name. Returns same shape as store_upload.
 */
function upload_file(string $field, array $allowedExts, ?int $maxMb = null): array
{
    if (!isset($_FILES[$field])) {
        return ['ok' => false, 'path' => '', 'type' => '', 'error' => 'no_file'];
    }
    return store_upload($_FILES[$field], $allowedExts, $maxMb);
}

function upload_error_message(string $code): string
{
    return match ($code) {
        'bad_type' => t('upload_bad_type'),
        'too_large' => t('upload_too_large'),
        default => t('upload_failed'),
    };
}

/**
 * Store a support-widget attachment in uploads/support/ with the same safe upload rules.
 * Returns ['ok'=>bool, 'path'=>string, 'error'=>string]; a missing file is not an error (ok=false, error='no_file').
 */
function support_store_upload(array $file): array
{
    $fail = static fn(string $err) => ['ok' => false, 'path' => '', 'error' => $err];
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $fail('no_file');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return $fail('upload_error');
    }
    $maxMb = (int)config('uploads_max_mb', 25);
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxMb * 1024 * 1024) {
        return $fail('too_large');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return $fail('upload_error');
    }
    $orig = (string)($file['name'] ?? '');
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'mp4', 'webm', 'mov', 'm4v', 'pdf', 'zip', 'rar'];
    if (!in_array($ext, $allowed, true)) {
        return $fail('bad_type');
    }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true) && @getimagesize($file['tmp_name']) === false) {
        return $fail('bad_type');
    }
    $dir = uploads_dir() . '/support';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return $fail('server_error');
    }
    $name = 'support-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target = $dir . '/' . $name;
    if (!@move_uploaded_file($file['tmp_name'], $target)) {
        return $fail('server_error');
    }
    @chmod($target, 0644);
    return ['ok' => true, 'path' => 'uploads/support/' . $name, 'error' => ''];
}

/**
 * Public name of a user: display name if set, otherwise the real full name.
 * Admins pass $real = true to always see the primary/real name.
 */
function user_public_name(array $u, bool $real = false): string
{
    if ($real) {
        return (string)($u['full_name'] ?? '');
    }
    $dn = trim((string)($u['display_name'] ?? ''));
    return $dn !== '' ? $dn : (string)($u['full_name'] ?? '');
}

/**
 * Display title («سمت») of an admin; falls back to the default admin label.
 */
function admin_role_label(array $user): string
{
    $title = trim((string)($user['role_title'] ?? ''));
    if ($title !== '') {
        return $title;
    }
    return ($user['role'] ?? '') === 'super' ? t('adm_admin_super') : t('chat_admin');
}

/* ---------------- Misc ---------------- */

function truncate_text(string $text, int $len = 90): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    return mb_substr($text, 0, $len) . '…';
}

function user_avatar_color(int $id): string
{
    $colors = ['#1d4ed8', '#0ea5e9', '#0f766e', '#7c3aed', '#be123c', '#c2410c', '#15803d', '#b45309'];
    return $colors[$id % count($colors)];
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '?';
    }
    $parts = preg_split('/\s+/u', $name);
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';
    return mb_strtoupper($first . $second);
}

function media_tag(string $path, string $type, string $class = '', bool $controls = true): string
{
    $url = e(upload_url($path));
    $cls = $class !== '' ? ' class="' . e($class) . '"' : '';
    if ($type === 'video') {
        return '<video src="' . $url . '"' . $cls . ' playsinline ' . ($controls ? 'controls' : 'muted autoplay loop') . ' preload="metadata"></video>';
    }
    return '<img src="' . $url . '"' . $cls . ' alt="" loading="lazy">';
}

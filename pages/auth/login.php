<?php
/**
 * Login page (username / mobile / email + password, remember me).
 */
defined('HANIEF_ROOT') || exit;

$next = trim((string)($_GET['next'] ?? $_POST['next'] ?? ''), '/');
if ($next === '' || !preg_match('~^[a-zA-Z0-9_\-/]+$~', $next) || str_contains($next, '//')) {
    $next = '';
}
$nextIsAdmin = $next !== '' && ($next === admin_path() || str_starts_with($next, admin_path() . '/'));
$nextIsPanel = $next !== '' && ($next === 'panel' || str_starts_with($next, 'panel/'));
$booth = (string)($_GET['booth'] ?? $_POST['booth'] ?? '') === '1';

if (current_user()) {
    if (is_admin(current_user())) {
        redirect($nextIsAdmin ? $next : admin_path());
    }
    if ($nextIsAdmin || $booth) {
        logout_user();
        redirect_url(url('login') . '?booth=1');
    }
    redirect($nextIsPanel ? $next : 'panel/dashboard');
}

$old = ['identifier' => '', 'next' => $next, 'booth' => $booth ? '1' : '', 'remember' => false];
$errors = [];

if (is_post()) {
    require_csrf();
    $old['identifier'] = trim(post('identifier'));
    $password = (string)($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);
    $old['remember'] = $remember;

    if ($old['identifier'] === '' || $password === '') {
        $errors[] = t('err_required');
    } elseif (($wait = login_throttle_remaining($old['identifier'])) > 0) {
        $errors[] = t('err_login_throttled', [':min' => (string)max(1, (int)ceil($wait / 60))]);
    } else {
        $user = null;
        if (str_contains($old['identifier'], '@')) {
            $user = q_one('SELECT * FROM users WHERE LOWER(email) = ?', [strtolower($old['identifier'])]);
        } else {
            $user = q_one('SELECT * FROM users WHERE LOWER(username) = ?', [strtolower($old['identifier'])]);
            if (!$user) {
                $user = q_one('SELECT * FROM users WHERE phone = ?', [concept_normalize_mobile($old['identifier'])]);
            }
            if (!$user) {
                $user = q_one('SELECT * FROM users WHERE phone = ?', [normalize_phone($old['identifier'])]);
            }
        }

        if (!$user || !password_verify($password, $user['password_hash'])) {
            login_throttle_record($old['identifier']);
            $errors[] = t('err_login_failed');
        } elseif ($user['role'] === 'suspended') {
            $errors[] = t('err_suspended');
        } else {
            login_throttle_clear($old['identifier']);
            // R4: no OTP/verification step — every valid account logs in directly.
            login_user($user, $remember);
            flash_set('success', t('hi_user', [':name' => $user['full_name']]));
            if (is_admin($user)) {
                redirect($nextIsAdmin ? $next : admin_path());
            }
            redirect($nextIsPanel ? $next : 'panel/dashboard');
        }
    }
}

$authTab = 'login';
require HANIEF_ROOT . '/pages/auth/_join_view.php';

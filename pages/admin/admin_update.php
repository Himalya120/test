<?php
/**
 * Super admin – edit another admin's (or own) full name, title, role, avatar,
 * password and permissions. Regular admins cannot change these themselves.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
$adm = current_user();
if (!is_super($adm)) {
    render_error_page(403, t('adm_super_only'));
}
if (!is_post()) {
    redirect(admin_path() . '/admins');
}
require_csrf();

$uid = (int)($params[0] ?? 0);
$target = find_user($uid);
if (!$target || !is_admin($target)) {
    render_error_page(404);
}
$isSelf = $uid === (int)$adm['id'];
$editUrl = admin_path() . '/admins?edit=' . $uid . '#edit-admin';

if (is_fixed_super($target)) {
    flash_set('error', t('adm_fixed_no_edit'));
    redirect(admin_path() . '/admins');
}

$name = trim((string)post('full_name'));
if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
    flash_set('error', t('err_name'));
    redirect($editUrl);
}
$roleTitle = trim((string)post('role_title'));
$role = post('role', $target['role']);
if (!in_array($role, ['admin', 'super'], true)) {
    $role = $target['role'];
}
if ($isSelf) {
    // A super admin cannot demote themselves and lock everyone out.
    $role = 'super';
}

$defs = permission_defs();
$perms = [];
$permsIn = $_POST['perms'] ?? [];
if ($role === 'admin' && is_array($permsIn)) {
    foreach ($permsIn as $p) {
        if (isset($defs[$p])) {
            $perms[] = $p;
        }
    }
}

$password = (string)($_POST['password'] ?? '');
if ($password !== '' && (mb_strlen($password) < 8 || mb_strlen($password) > 64)) {
    flash_set('error', t('err_pass_short'));
    redirect($editUrl);
}

$data = [
    'full_name' => mb_substr($name, 0, 120),
    'role_title' => $roleTitle !== '' ? mb_substr($roleTitle, 0, 120) : null,
    'role' => $role,
    'permissions' => $role === 'super' ? null : json_encode(array_values(array_unique($perms))),
];

if ($password !== '') {
    $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    $data['remember_token'] = null;
}

$oldAvatar = (string)($target['avatar'] ?? '');
$up = upload_file('avatar', ['jpg', 'jpeg', 'png', 'webp'], 5);
if ($up['ok']) {
    $data['avatar'] = $up['path'];
    if ($oldAvatar !== '') {
        $oldFile = HANIEF_ROOT . '/' . ltrim($oldAvatar, '/');
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }
} elseif ($up['error'] !== 'no_file') {
    flash_set('error', upload_error_message($up['error']));
    redirect($editUrl);
} elseif ((string)post('remove_avatar') === '1') {
    $data['avatar'] = null;
    if ($oldAvatar !== '' && str_starts_with($oldAvatar, 'uploads/')) {
        $oldFile = HANIEF_ROOT . '/' . ltrim($oldAvatar, '/');
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }
}

db_update('users', $data, 'id = ?', [$uid]);
support_assign_pending();
flash_set('success', t('adm_admin_updated'));
redirect(admin_path() . '/admins');

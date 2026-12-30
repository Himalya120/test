<?php
/**
 * Super admin – revoke another admin's access.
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
if (!$target) {
    render_error_page(404);
}
if ((int)$target['id'] === (int)$adm['id']) {
    flash_set('error', t('adm_admin_self'));
    redirect(admin_path() . '/admins');
}
if ($target['role'] === 'super' || is_fixed_super($target)) {
    flash_set('error', t('adm_super_no_revoke'));
    redirect(admin_path() . '/admins');
}
if ($target['role'] === 'admin') {
    db_update('users', [
        'role' => 'user',
        'permissions' => null,
        'role_title' => null,
        'remember_token' => null,
    ], 'id = ?', [$uid]);
    // Their support chats are handed over to the remaining admins.
    support_assign_pending();
    flash_set('success', t('adm_ok'));
}
redirect(admin_path() . '/admins');

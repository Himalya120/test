<?php
/**
 * Admin – assign / change / clear the «سمت» (role_title) of a regular user.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
if (!is_post()) {
    redirect(admin_path() . '/users');
}
require_csrf();
$uid = (int)($params[0] ?? 0);
$user = q_one("SELECT id, role FROM users WHERE id = ? AND role = 'user'", [$uid]);
if (!$user) {
    flash_set('error', 'کاربر مورد نظر پیدا نشد.');
    redirect(admin_path() . '/users');
}
$title = trim(post('title'));
$title = preg_replace('/\s+/u', ' ', $title);
$title = $title !== '' ? mb_substr($title, 0, 120) : null;
db_update('users', ['role_title' => $title], 'id = ?', [$uid]);
flash_set('success', $title !== null ? 'سمت «' . $title . '» برای کاربر ثبت شد.' : 'سمت کاربر برداشته شد.');
redirect(admin_path() . '/users');

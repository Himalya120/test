<?php
/**
 * Admin – legacy delete endpoint for announcements (kept for old links).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('announcements');
if (!is_post()) {
    redirect(admin_path() . '/announcements');
}
require_csrf();
$mid = (int)($params[0] ?? 0);
$mt = q_one('SELECT * FROM meetings WHERE id = ?', [$mid]);
if ($mt) {
    if (!empty($mt['image'])) {
        $file = HANIEF_ROOT . '/' . ltrim((string)$mt['image'], '/');
        if (is_file($file)) {
            @unlink($file);
        }
    }
    q_exec('DELETE FROM meetings WHERE id = ?', [$mid]);
    q_exec('DELETE FROM meeting_reads WHERE meeting_id = ?', [$mid]);
    flash_set('success', t('adm_deleted'));
}
redirect(admin_path() . '/announcements');

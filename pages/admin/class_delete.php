<?php
/**
 * Admin – delete an online class meeting and its data.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');
if (!is_post()) {
    redirect(admin_path() . '/classes');
}
require_csrf();
$rid = (int)($params[0] ?? 0);
$room = q_one('SELECT * FROM online_rooms WHERE id = ?', [$rid]);
if ($room) {
    q_exec('DELETE FROM online_peers WHERE room_id = ?', [$rid]);
    q_exec('DELETE FROM online_signals WHERE room_id = ?', [$rid]);
    q_exec('DELETE FROM online_messages WHERE room_id = ?', [$rid]);
    q_exec('DELETE FROM online_attendance WHERE room_id = ?', [$rid]);
    q_exec('DELETE FROM online_rooms WHERE id = ?', [$rid]);
    flash_set('success', t('adm_class_ended_ok'));
}
redirect(admin_path() . '/classes');

<?php
/**
 * Admin – end an online class meeting.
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
if (!$room) {
    render_error_page(404);
}
$me = current_user();
if (!is_super($me) && (int)$room['created_by'] !== (int)$me['id']) {
    flash_set('error', t('no_permission'));
    redirect(admin_path() . '/classes/' . $rid);
}
q_exec("UPDATE online_rooms SET status = 'ended', ended_at = ? WHERE id = ? AND status = 'open'", [date('Y-m-d H:i:s'), $rid]);
q_exec('DELETE FROM online_peers WHERE room_id = ?', [$rid]);
q_exec('DELETE FROM online_signals WHERE room_id = ?', [$rid]);
online_attendance_close_room($rid);
flash_set('success', t('adm_class_ended_ok'));
redirect(admin_path() . '/classes');

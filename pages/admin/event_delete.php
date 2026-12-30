<?php
/**
 * Admin – delete an event (and its media file).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('events');
if (!is_post()) {
    redirect(admin_path() . '/events');
}
require_csrf();
$eid = (int)($params[0] ?? 0);
$ev = q_one('SELECT * FROM events WHERE id = ?', [$eid]);
if ($ev) {
    if (!empty($ev['media_path'])) {
        $file = HANIEF_ROOT . '/' . ltrim((string)$ev['media_path'], '/');
        if (is_file($file)) {
            @unlink($file);
        }
    }
    q_exec('DELETE FROM events WHERE id = ?', [$eid]);
    flash_set('success', t('adm_deleted'));
}
redirect(admin_path() . '/events');

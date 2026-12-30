<?php
/**
 * Admin – toggle "show in home album" for an image/gif event.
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
if (!$ev) {
    flash_set('error', t('adm_event_none'));
    redirect(admin_path() . '/events');
}
if (empty($ev['media_path']) || !in_array((string)$ev['media_type'], ['image', 'gif', 'video'], true)) {
    flash_set('error', t('adm_event_home_only_image'));
    redirect(admin_path() . '/events');
}
$show = ((string)post('show_home') === '1') ? 1 : 0;
db_update('events', ['show_home' => $show], 'id = ?', [$eid]);
flash_set('success', t('adm_event_home_saved'));
redirect(admin_path() . '/events');

<?php
/**
 * Admin – update «این هفته در پاتوق» placement (show_week, week_icon, date_label).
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
$icons = ['i-star8', 'i-game', 'i-trophy', 'i-users', 'i-clock', 'i-spark', 'i-bolt', 'i-pin'];
$icon = (string)post('week_icon', 'i-star8');
if (!in_array($icon, $icons, true)) {
    $icon = 'i-star8';
}
$label = trim(post('date_label'));
$label = $label !== '' ? mb_substr($label, 0, 190) : null;
$showWeek = ((string)post('show_week') === '1') ? 1 : 0;
db_update('events', ['show_week' => $showWeek, 'week_icon' => $icon, 'date_label' => $label], 'id = ?', [$eid]);
flash_set('success', 'جایگاه این رویداد در «این هفته در پاتوق» ذخیره شد.');
redirect(admin_path() . '/events');

<?php
/**
 * Admin – delete an event category (list); its events become uncategorized.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('events');
if (!is_post()) {
    redirect(admin_path() . '/events');
}
require_csrf();
$cid = (int)($params[0] ?? 0);
$cat = q_one('SELECT * FROM event_categories WHERE id = ?', [$cid]);
if ($cat) {
    q_exec('UPDATE events SET category_id = NULL WHERE category_id = ?', [$cid]);
    q_exec('DELETE FROM event_categories WHERE id = ?', [$cid]);
    flash_set('success', t('adm_event_category_deleted'));
}
redirect(admin_path() . '/events#event-categories');

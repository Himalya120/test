<?php
/**
 * Admin – add a new event category (saved list).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('events');
if (!is_post()) {
    redirect(admin_path() . '/events');
}
require_csrf();
$name = trim((string)post('name'));
if ($name === '') {
    flash_set('error', t('err_required'));
    redirect(admin_path() . '/events#event-categories');
}
$name = mb_substr($name, 0, 120);
$exists = q_val('SELECT id FROM event_categories WHERE name = ?', [$name]);
if ($exists) {
    flash_set('error', t('adm_event_category_exists'));
    redirect(admin_path() . '/events#event-categories');
}
$max = (int)q_val('SELECT COALESCE(MAX(sort_order), 0) FROM event_categories');
db_insert('event_categories', [
    'name' => $name,
    'sort_order' => $max + 1,
    'created_at' => date('Y-m-d H:i:s'),
]);
flash_set('success', t('adm_event_category_saved'));
redirect(admin_path() . '/events#event-categories');

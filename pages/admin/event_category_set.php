<?php
/**
 * Admin – move an event to another category (list).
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
$cid = (int)post('category_id');
$fixedNames = ['مراسم', 'شب‌های بازی', 'دورهمی', 'هنر'];
// Only the four canonical categories are allowed (accept legacy «دورهمی‌ها» rows as «دورهمی»).
$cat = null;
$postedCat = $cid > 0 ? q_one('SELECT id, name FROM event_categories WHERE id = ?', [$cid]) : null;
if ($postedCat) {
    $nm = trim((string)$postedCat['name']);
    if ($nm === 'دورهمی‌ها' || $nm === 'دورهمی ها' || $nm === 'دورهمیها') { $nm = 'دورهمی'; }
    if (in_array($nm, $fixedNames, true)) {
        $cat = q_one('SELECT id, name FROM event_categories WHERE name = ? LIMIT 1', [$nm]);
    }
}
db_update('events', ['category_id' => $cat ? (int)$cat['id'] : null], 'id = ?', [$eid]);
flash_set('success', t('adm_event_category_moved'));
redirect(admin_path() . '/events');

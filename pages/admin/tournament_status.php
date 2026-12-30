<?php
/**
 * Admin – toggle tournament open/closed.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');
if (!is_post()) {
    redirect(admin_path() . '/tournaments');
}
require_csrf();
$tid = (int)($params[0] ?? 0);
$t = q_one('SELECT * FROM tournaments WHERE id = ?', [$tid]);
if (!$t) {
    render_error_page(404);
}
db_update('tournaments', ['status' => $t['status'] === 'open' ? 'closed' : 'open'], 'id = ?', [$tid]);
flash_set('success', t('adm_saved'));
redirect(admin_path() . '/tournaments/' . $tid);

<?php
/**
 * Admin – approve / reject a tournament registration.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');
if (!is_post()) {
    redirect(admin_path() . '/tournaments');
}
require_csrf();
$entryId = (int)($params[0] ?? 0);
$action = (string)($params[1] ?? '');
$entry = q_one('SELECT * FROM tournament_entries WHERE id = ?', [$entryId]);
if (!$entry || !in_array($action, ['approve', 'reject'], true)) {
    render_error_page(404);
}
db_update('tournament_entries', ['status' => $action === 'approve' ? 'approved' : 'rejected'], 'id = ?', [$entryId]);
flash_set('success', t('adm_ok'));
redirect(admin_path() . '/tournaments/' . (int)$entry['tournament_id'] . '#entries');

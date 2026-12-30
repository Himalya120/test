<?php
/**
 * Admin – delete a tournament with its questions and registrations.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');
if (!is_post()) {
    redirect(admin_path() . '/tournaments');
}
require_csrf();
$tid = (int)($params[0] ?? 0);
if (q_one('SELECT id FROM tournaments WHERE id = ?', [$tid])) {
    q_exec('DELETE FROM tournament_entries WHERE tournament_id = ?', [$tid]);
    q_exec('DELETE FROM tournament_questions WHERE tournament_id = ?', [$tid]);
    q_exec('DELETE FROM tournaments WHERE id = ?', [$tid]);
    flash_set('success', t('adm_deleted'));
}
redirect(admin_path() . '/tournaments');

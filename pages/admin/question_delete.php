<?php
/**
 * Admin – delete a question.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');
if (!is_post()) {
    redirect(admin_path() . '/tournaments');
}
require_csrf();
$qid = (int)($params[0] ?? 0);
$q = q_one('SELECT * FROM tournament_questions WHERE id = ?', [$qid]);
if ($q) {
    q_exec('DELETE FROM tournament_questions WHERE id = ?', [$qid]);
    flash_set('success', t('adm_deleted'));
    redirect(admin_path() . '/tournaments/' . (int)$q['tournament_id']);
}
redirect(admin_path() . '/tournaments');

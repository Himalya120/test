<?php
/**
 * Admin – add a plain-text question to a ceremony (مراسم).
 * Rule: only question text + an optional box for writing details/explanation;
 * no multiple-choice, image options or links.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');

$tid = (int)($params[0] ?? 0);
$tournament = q_one('SELECT * FROM tournaments WHERE id = ?', [$tid]);
if (!$tournament) {
    render_error_page(404);
}
if (!is_post()) {
    redirect(admin_path() . '/tournaments/' . $tid);
}
require_csrf();

$label = trim(post('label'));
if (isset($_POST['details'])) {
    $details = trim((string)post('details'));
} else {
    // Backwards-compatible field name (legacy forms posted "options").
    $details = trim((string)post('options'));
}
$required = (isset($_POST['required']) && (string)$_POST['required'] !== '0' && $_POST['required'] !== '') ? 1 : 0;
$back = admin_path() . '/tournaments/' . $tid;

if ($label === '') {
    flash_set('error', t('err_required'));
    redirect($back);
}

$options = null;
if ($details !== '') {
    $options = json_encode(['hint' => mb_substr($details, 0, 1000)], JSON_UNESCAPED_UNICODE);
}

$sort = (int)q_val('SELECT COALESCE(MAX(sort), 0) + 1 FROM tournament_questions WHERE tournament_id = ?', [$tid]);
db_insert('tournament_questions', [
    'tournament_id' => $tid,
    'type' => 'text',
    'label' => mb_substr($label, 0, 500),
    'options' => $options,
    'required' => $required,
    'sort' => $sort,
]);
flash_set('success', t('adm_saved'));
redirect($back);

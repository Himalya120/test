<?php
/**
 * Admin – delete one ceremony gallery frame (event_media row owned by tournament_id).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');
if (!is_post()) {
    redirect(admin_path() . '/tournaments');
}
require_csrf();
$tid = (int)($params[0] ?? 0);
$mid = (int)($params[1] ?? 0);
$row = q_one('SELECT * FROM event_media WHERE id = ? AND tournament_id = ?', [$mid, $tid]);
if (!$row) {
    flash_set('error', 'قاب مورد نظر پیدا نشد.');
    redirect(admin_path() . '/tournaments/' . $tid);
}
$file = (string)$row['file'];
if ($file !== '' && str_starts_with($file, 'uploads/')) {
    $abs = HANIEF_ROOT . '/' . ltrim($file, '/');
    if (is_file($abs) && str_starts_with(realpath($abs) ?: '', realpath(HANIEF_ROOT . '/uploads') ?: '')) {
        @unlink($abs);
    }
}
q_exec('DELETE FROM event_media WHERE id = ? AND tournament_id = ?', [$mid, $tid]);
flash_set('success', 'قاب از گالری مراسم حذف شد.');
redirect(admin_path() . '/tournaments/' . $tid . '#ceremony-gallery');

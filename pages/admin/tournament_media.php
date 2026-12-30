<?php
/**
 * Admin – upload gallery frames (photos / gifs / videos) for a ceremony (مراسم).
 * Stored in event_media with tournament_id set (event_id NULL), shown in the
 * home «مراسم» gallery and ceremony page.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');
if (!is_post()) {
    redirect(admin_path() . '/tournaments');
}
require_csrf();
$tid = (int)($params[0] ?? 0);
$tournament = q_one('SELECT * FROM tournaments WHERE id = ?', [$tid]);
if (!$tournament) {
    render_error_page(404);
}
$allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'mov', 'm4v'];
$maxMb = (int)config('uploads_max_mb', 25);
$saved = 0;
$firstError = '';
if (isset($_FILES['gallery']) && is_array($_FILES['gallery']['name'])) {
    $count = count($_FILES['gallery']['name']);
    for ($i = 0; $i < $count; $i++) {
        $one = [
            'name' => $_FILES['gallery']['name'][$i],
            'type' => $_FILES['gallery']['type'][$i],
            'tmp_name' => $_FILES['gallery']['tmp_name'][$i],
            'error' => $_FILES['gallery']['error'][$i],
            'size' => $_FILES['gallery']['size'][$i],
        ];
        if ((int)$one['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $up = store_upload($one, $allowed, $maxMb);
        if ($up['ok']) {
            $nextSort = (int)q_val('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM event_media WHERE tournament_id = ?', [$tid]);
            db_insert('event_media', [
                'event_id' => null,
                'tournament_id' => $tid,
                'file' => $up['path'],
                'media_type' => $up['type'],
                'sort_order' => $nextSort,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $saved++;
        } elseif ($firstError === '') {
            $firstError = upload_error_message($up['error']);
        }
    }
}
if ($saved > 0) {
    flash_set('success', $saved . ' قاب به گالری مراسم اضافه شد.');
} elseif ($firstError !== '') {
    flash_set('error', $firstError);
} else {
    flash_set('error', t('upload_failed'));
}
redirect(admin_path() . '/tournaments/' . $tid . '#ceremony-gallery');

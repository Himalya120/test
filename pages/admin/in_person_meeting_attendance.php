<?php
/**
 * Admin – save the present/absent attendance list of an in-person meeting.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');

$mid = (int)($params[0] ?? 0);
$meeting = in_person_meeting_get($mid);
if (!$meeting) {
    render_error_page(404);
}
if (!is_post()) {
    redirect(admin_path() . '/meetings/in-person/' . $mid);
}
require_csrf();
$status = $_POST['status'] ?? [];
if (!is_array($status)) {
    $status = [];
}
in_person_meeting_save_attendance($mid, [
    'status' => $status,
    'minutes' => $_POST['minutes'] ?? [],
]);
flash_set('success', t('att_saved'));
redirect(admin_path() . '/meetings/in-person/' . $mid);

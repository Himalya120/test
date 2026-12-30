<?php
/**
 * Admin – create an in-person meeting.
 * On save every admin gets a one-time top notice and an attendance row.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');

if (!is_post()) {
    redirect(admin_path() . '/meetings?tab=in_person');
}
require_csrf();

$title = post('title');
$location = post('location');
$meetingAtRaw = post('meeting_at');
$durationMin = max(0, min(1440, (int)post('duration_min')));
$description = trim((string)post('description'));
$back = admin_path() . '/meetings?tab=in_person';

if ($title === '' || $meetingAtRaw === '') {
    flash_set('error', t('err_required'));
    redirect($back);
}
$ts = strtotime(str_replace('T', ' ', $meetingAtRaw));
if ($ts === false) {
    flash_set('error', t('err_required'));
    redirect($back);
}

$image = null;
$up = upload_file('image', ['jpg', 'jpeg', 'png', 'webp', 'gif'], 8);
if ($up['ok']) {
    $image = $up['path'];
} elseif ($up['error'] !== 'no_file') {
    flash_set('error', upload_error_message($up['error']));
    redirect($back);
}

$me = current_user();
$id = db_insert('in_person_meetings', [
    'title' => mb_substr($title, 0, 190),
    'location' => $location !== '' ? mb_substr($location, 0, 190) : null,
    'meeting_at' => date('Y-m-d H:i:s', $ts),
    'duration_min' => $durationMin,
    'image' => $image,
    'description' => $description !== '' ? mb_substr($description, 0, 4000) : null,
    'created_by' => (int)$me['id'],
    'created_at' => date('Y-m-d H:i:s'),
]);

in_person_meeting_ensure_attendance($id);
in_person_meeting_notify_admins($id);
flash_set('success', t('adm_inperson_created'));
redirect(admin_path() . '/meetings/in-person/' . $id);

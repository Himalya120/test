<?php
/**
 * Admin – delete an in-person meeting (with its attendance + notices).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');

if (!is_post()) {
    redirect(admin_path() . '/meetings?tab=in_person');
}
require_csrf();
$mid = (int)($params[0] ?? 0);
if (in_person_meeting_get($mid)) {
    in_person_meeting_delete($mid);
    flash_set('success', t('adm_inperson_deleted'));
}
redirect(admin_path() . '/meetings?tab=in_person');

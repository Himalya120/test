<?php
/**
 * Admin – approve (with responsibility) or reject a user request.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('requests');
if (!is_post()) {
    redirect(admin_path() . '/requests');
}
require_csrf();
$reqId = (int)($params[0] ?? 0);
$action = (string)($params[1] ?? '');
$req = q_one('SELECT * FROM requests WHERE id = ?', [$reqId]);
if (!$req || !in_array($action, ['approve', 'reject'], true)) {
    render_error_page(404);
}
if ($action === 'approve') {
    $resp = post('responsibility');
    if ($resp === '') {
        flash_set('error', t('adm_request_need_resp'));
        redirect(admin_path() . '/requests');
    }
    db_update('requests', [
        'status' => 'approved',
        'responsibility' => mb_substr($resp, 0, 190),
    ], 'id = ?', [$reqId]);
} else {
    db_update('requests', ['status' => 'rejected'], 'id = ?', [$reqId]);
}
flash_set('success', t('adm_ok'));
redirect(admin_path() . '/requests');

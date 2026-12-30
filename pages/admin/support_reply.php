<?php
/**
 * Admin – reply to a support ticket (queues notification to the contact).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('support');
if (!is_post()) {
    redirect(admin_path() . '/support');
}
require_csrf();
$ticketId = (int)($params[0] ?? 0);
$ticket = q_one('SELECT * FROM support_tickets WHERE id = ?', [$ticketId]);
if (!$ticket) {
    render_error_page(404);
}
$reply = post('reply');
if ($reply === '') {
    flash_set('error', t('err_required'));
    redirect(admin_path() . '/support');
}
$me = current_user();
$reply = mb_substr($reply, 0, 4000);
db_update('support_tickets', [
    'reply' => $reply,
    'replied_by' => (int)$me['id'],
    'replied_at' => date('Y-m-d H:i:s'),
    'status' => 'answered',
], 'id = ?', [$ticketId]);
// Queue SMS/email to the user's contact if they left one (gateways are activated later).
notify_ticket_reply($ticket, $reply);
flash_set('success', t('adm_ticket_replied'));
redirect(admin_path() . '/support');

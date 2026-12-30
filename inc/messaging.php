<?php
/**
 * Messaging gateways — intentionally disabled (R4).
 *
 * Hanief never sends OTP codes, SMS or e-mail. Accounts are activated directly
 * without verification, and support-ticket answers are only announced inside
 * the online support widget / user panel. The functions below are kept as
 * harmless no-ops so nothing ever writes to an outbox queue or calls a gateway.
 */
defined('HANIEF_ROOT') || exit;

/**
 * Queue a message — no-op (no outbox rows are ever written).
 */
function outbox_queue(string $channel, string $target, string $subject, string $body): int
{
    return 0;
}

/**
 * Deliver an outbox row — no-op.
 */
function outbox_deliver(int $outboxId): bool
{
    return false;
}

/**
 * Send an SMS — disabled.
 */
function send_sms(string $phone, string $text): bool
{
    return false;
}

/**
 * Send an email — disabled.
 */
function send_email(string $to, string $subject, string $body): bool
{
    return false;
}

/**
 * Deliver an OTP code — disabled (no OTP flow exists in Hanief).
 */
function otp_deliver(string $channel, string $target, string $code): array
{
    return ['sent' => false, 'dev_code' => null];
}

/**
 * Notify a support ticket author about a reply — no-op (R4).
 * The reply is only shown inside the support widget and user panel.
 */
function notify_ticket_reply(array $ticket, string $replyText): void
{
    return;
}

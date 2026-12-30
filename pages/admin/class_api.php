<?php
/**
 * Admin – online class signalling + chat API (JSON). Team members only.
 *
 * Actions:
 *   join   (POST) : register peer, return peers + messages
 *   poll   (GET/POST): heartbeat, return peers, signals for me, new messages, room status
 *   signal (POST) : relay WebRTC offer/answer/ice to another peer
 *   chat   (POST) : post a chat message
 *   leave  (POST) : unregister peer
 *   end    (POST) : end the meeting (host / super admin only)
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/icons.php';

function class_json(array $data, int $code = 200): never
{
    json_out($data, $code);
}

function class_fail(string $error, int $code = 400): never
{
    class_json(['ok' => false, 'error' => $error], $code);
}

$me = current_user();
if (!$me) {
    class_fail('forbidden', 401);
}
// Online classes are strictly admin-only (rule: regular users can never enter or see them).
if (!is_admin($me)) {
    class_fail('forbidden', 403);
}
if (!is_super($me) && !in_array('meetings', user_permissions($me), true)) {
    class_fail('forbidden', 403);
}

$rid = (int)($params[0] ?? 0);
$room = q_one('SELECT * FROM online_rooms WHERE id = ?', [$rid]);
if (!$room) {
    class_fail('not_found', 404);
}

$action = (string)($_REQUEST['action'] ?? '');
$isPost = is_post();
$now = date('Y-m-d H:i:s');
$stale = date('Y-m-d H:i:s', time() - 20);

/* Prune stale peers/signals occasionally. */
if (random_int(1, 6) === 1) {
    q_exec('DELETE FROM online_peers WHERE room_id = ? AND last_seen < ?', [$rid, $stale]);
    q_exec('DELETE FROM online_signals WHERE room_id = ? AND created_at < ?', [$rid, date('Y-m-d H:i:s', time() - 90)]);
}

function class_peer_id(string $raw): string
{
    $raw = trim($raw);
    if (!preg_match('/^[A-Za-z0-9_\-]{8,40}$/', $raw)) {
        return '';
    }
    return $raw;
}

function class_peers(int $rid, string $stale, string $selfPeer): array
{
    $rows = q_all(
        'SELECT p.peer_id, p.user_id, p.display_name, p.has_media, u.full_name, u.avatar, u.role_title
         FROM online_peers p LEFT JOIN users u ON u.id = p.user_id
         WHERE p.room_id = ? AND p.last_seen >= ? ORDER BY p.joined_at ASC',
        [$rid, $stale]
    );
    $out = [];
    foreach ($rows as $r) {
        if ($r['peer_id'] === $selfPeer) {
            continue;
        }
        $out[] = [
            'peer' => $r['peer_id'],
            'user_id' => (int)$r['user_id'],
            'name' => $r['full_name'] ?: ($r['display_name'] ?: ('#' . $r['user_id'])),
            'avatar' => avatar_url_of($r),
            'has_media' => (int)$r['has_media'] === 1,
        ];
    }
    return $out;
}

function class_messages(int $rid, int $after = 0, int $limit = 120): array
{
    if ($after > 0) {
        $rows = q_all(
            'SELECT m.*, u.full_name FROM online_messages m LEFT JOIN users u ON u.id = m.user_id
             WHERE m.room_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT ' . $limit,
            [$rid, $after]
        );
    } else {
        $rows = q_all(
            'SELECT m.*, u.full_name FROM online_messages m LEFT JOIN users u ON u.id = m.user_id
             WHERE m.room_id = ? ORDER BY m.id DESC LIMIT ' . $limit,
            [$rid]
        );
        $rows = array_reverse($rows);
    }
    $out = [];
    foreach ($rows as $m) {
        $out[] = [
            'id' => (int)$m['id'],
            'user_id' => (int)$m['user_id'],
            'name' => $m['full_name'] ?: '',
            'body' => (string)$m['body'],
            'time' => fmt_date($m['created_at'], true),
        ];
    }
    return $out;
}

/* حضور و مدت حضور در کلاس آنلاین (جدول online_attendance) */
function class_attendance_touch(int $rid, int $uid, bool $close = false): void
{
    online_attendance_touch_user($rid, $uid, $close);
}

function class_room_meta(array $room, array $me): array
{
    return [
        'id' => (int)$room['id'],
        'title' => $room['title'],
        'status' => $room['status'],
        'created_by' => (int)$room['created_by'],
        'can_end' => is_admin($me) && (is_super($me) || (int)$room['created_by'] === (int)$me['id']),
    ];
}

/* ---------------- join ---------------- */
if ($action === 'join') {
    if (!$isPost) {
        class_fail('method', 405);
    }
    if (!csrf_valid()) {
        class_fail(t('csrf_error'), 419);
    }
    if ($room['status'] !== 'open') {
        class_fail('ended', 409);
    }
    $peer = class_peer_id((string)post('peer'));
    if ($peer === '') {
        class_fail('bad_peer', 400);
    }
    q_exec('DELETE FROM online_peers WHERE room_id = ? AND peer_id = ?', [$rid, $peer]);
    db_insert('online_peers', [
        'room_id' => $rid,
        'user_id' => (int)$me['id'],
        'peer_id' => $peer,
        'display_name' => $me['full_name'],
        'has_media' => 0,
        'last_seen' => $now,
        'joined_at' => $now,
    ]);
    q_exec('DELETE FROM online_peers WHERE room_id = ? AND last_seen < ?', [$rid, $stale]);
    class_attendance_touch($rid, (int)$me['id']);
    class_json([
        'ok' => true,
        'room' => class_room_meta($room, $me),
        'peers' => class_peers($rid, $stale, $peer),
        'messages' => class_messages($rid, 0),
        'self' => [
            'peer' => $peer,
            'user_id' => (int)$me['id'],
            'name' => $me['full_name'],
            'avatar' => avatar_url_of($me),
        ],
    ]);
}

/* ---------------- poll ---------------- */
if ($action === 'poll') {
    $peer = class_peer_id((string)($_REQUEST['peer'] ?? ''));
    if ($peer === '') {
        class_fail('bad_peer', 400);
    }
    // If the room has already ended, tell every participant right away so their
    // screens switch to the «ended» overlay even though peer rows were pruned.
    $fresh = q_one('SELECT * FROM online_rooms WHERE id = ?', [$rid]);
    if (!$fresh || $fresh['status'] !== 'open') {
        class_json([
            'ok' => true,
            'room' => class_room_meta($fresh ?: $room, $me),
            'peers' => [],
            'signals' => [],
            'messages' => [],
        ]);
    }
    $own = q_one('SELECT id FROM online_peers WHERE room_id = ? AND peer_id = ? AND user_id = ?', [$rid, $peer, (int)$me['id']]);
    if (!$own) {
        class_fail('forbidden', 403);
    }
    $hasMedia = (int)(($_REQUEST['media'] ?? 0)) === 1 ? 1 : 0;
    q_exec('UPDATE online_peers SET last_seen = ?, has_media = ? WHERE room_id = ? AND peer_id = ?', [$now, $hasMedia, $rid, $peer]);
    class_attendance_touch($rid, (int)($me['id']));
    $signals = [];
    if (!empty($fresh) && $fresh['status'] === 'open') {
        $rows = q_all('SELECT id, from_peer, kind, payload FROM online_signals WHERE room_id = ? AND to_peer = ? ORDER BY id ASC LIMIT 80', [$rid, $peer]);
        foreach ($rows as $s) {
            $signals[] = ['from' => $s['from_peer'], 'kind' => $s['kind'], 'payload' => json_decode((string)$s['payload'], true)];
            q_exec('DELETE FROM online_signals WHERE id = ?', [(int)$s['id']]);
        }
    }
    $after = (int)($_REQUEST['after'] ?? 0);
    class_json([
        'ok' => true,
        'room' => class_room_meta($fresh ?: $room, $me),
        'peers' => ($fresh && $fresh['status'] === 'open') ? class_peers($rid, $stale, $peer) : [],
        'signals' => $signals,
        'messages' => class_messages($rid, $after),
    ]);
}

if (!$isPost) {
    class_fail('method', 405);
}
if (!csrf_valid()) {
    class_fail(t('csrf_error'), 419);
}

/* ---------------- signal ---------------- */
if ($action === 'signal') {
    if ($room['status'] !== 'open') {
        class_fail('ended', 409);
    }
    $from = class_peer_id((string)post('from'));
    $to = class_peer_id((string)post('to'));
    $kind = (string)post('kind');
    if ($from === '' || $to === '' || $from === $to || !in_array($kind, ['offer', 'answer', 'ice'], true)) {
        class_fail('bad_signal', 400);
    }
    $ownFrom = q_one('SELECT id FROM online_peers WHERE room_id = ? AND peer_id = ? AND user_id = ?', [$rid, $from, (int)$me['id']]);
    $ownTo = q_one('SELECT id FROM online_peers WHERE room_id = ? AND peer_id = ?', [$rid, $to]);
    if (!$ownFrom || !$ownTo) {
        class_fail('forbidden', 403);
    }
    $payloadRaw = (string)post('payload');
    if ($payloadRaw === '' || strlen($payloadRaw) > 65536) {
        class_fail('bad_payload', 400);
    }
    $payload = json_decode($payloadRaw, true);
    if ($payload === null) {
        class_fail('bad_payload', 400);
    }
    q_exec('DELETE FROM online_signals WHERE room_id = ? AND created_at < ?', [$rid, date('Y-m-d H:i:s', time() - 90)]);
    db_insert('online_signals', [
        'room_id' => $rid,
        'from_peer' => $from,
        'to_peer' => $to,
        'kind' => $kind,
        'payload' => $payloadRaw,
        'created_at' => $now,
    ]);
    q_exec('UPDATE online_peers SET last_seen = ? WHERE room_id = ? AND peer_id = ?', [$now, $rid, $from]);
    class_json(['ok' => true]);
}

/* ---------------- chat ---------------- */
if ($action === 'chat') {
    if ($room['status'] !== 'open') {
        class_fail('ended', 409);
    }
    $body = trim((string)post('body'));
    if ($body === '') {
        class_fail(t('err_required'), 422);
    }
    $body = mb_substr($body, 0, 1000);
    $mid = db_insert('online_messages', [
        'room_id' => $rid,
        'user_id' => (int)$me['id'],
        'body' => $body,
        'created_at' => $now,
    ]);
    class_json([
        'ok' => true,
        'message' => ['id' => (int)$mid, 'user_id' => (int)$me['id'], 'name' => $me['full_name'], 'body' => $body, 'time' => fmt_date($now, true)],
    ]);
}

/* ---------------- leave ---------------- */
if ($action === 'leave') {
    $peer = class_peer_id((string)post('peer'));
    if ($peer !== '') {
        q_exec('DELETE FROM online_peers WHERE room_id = ? AND peer_id = ? AND user_id = ?', [$rid, $peer, (int)$me['id']]);
        q_exec('DELETE FROM online_signals WHERE room_id = ? AND (from_peer = ? OR to_peer = ?)', [$rid, $peer, $peer]);
    }
    class_attendance_touch($rid, (int)$me['id'], true);
    class_json(['ok' => true]);
}

/* ---------------- end ---------------- */
if ($action === 'end') {
    if (!is_admin($me) || (!is_super($me) && (int)$room['created_by'] !== (int)$me['id'])) {
        class_fail('forbidden', 403);
    }
    q_exec("UPDATE online_rooms SET status = 'ended', ended_at = ? WHERE id = ? AND status = 'open'", [$now, $rid]);
    q_exec('DELETE FROM online_peers WHERE room_id = ?', [$rid]);
    q_exec('DELETE FROM online_signals WHERE room_id = ?', [$rid]);
    online_attendance_close_room($rid);
    class_json(['ok' => true, 'ended' => true]);
}

class_fail('unknown_action', 400);

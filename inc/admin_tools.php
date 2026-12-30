<?php
/**
 * Admin/team tools: support assignment, in-person meetings & attendance,
 * one-time top notices, activity status and dashboard stats.
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/icons.php';

/* ---------------- Admin accounts ---------------- */

function admin_accounts(): array
{
    return q_all("SELECT * FROM users WHERE role IN ('admin', 'super') ORDER BY (role = 'super') DESC, id ASC");
}

/* ---------------- Support chat auto-assignment ----------------
 * New support chats are distributed round-robin (top to bottom, then back to
 * the top) between regular admins who can use the chat section. Super admins
 * are deliberately excluded from new assignments, but can still see/manage
 * every support conversation. */

function support_assignable_admins(): array
{
    $rows = q_all("SELECT * FROM users WHERE role = 'admin' ORDER BY id ASC");
    $out = [];
    foreach ($rows as $row) {
        if (in_array('chat', user_permissions($row), true)) {
            $out[] = $row;
        }
    }
    return $out;
}

/**
 * Next admin id in the round-robin order (without saving it yet).
 */
function support_pick_next_admin(): ?int
{
    $pool = support_assignable_admins();
    if (!$pool) {
        return null;
    }
    $last = (int)setting_get('support_rr_last', 0);
    foreach ($pool as $row) {
        if ((int)$row['id'] > $last) {
            return (int)$row['id'];
        }
    }
    return (int)$pool[0]['id'];
}

/**
 * Make sure a support conversation has an active, eligible owner.
 * Existing valid assignments are kept (later messages stay with the same admin).
 */
function support_assign_conversation_id(int $convId, bool $force = false): ?int
{
    $conv = q_one("SELECT * FROM conversations WHERE id = ? AND type = 'support'", [$convId]);
    if (!$conv) {
        return null;
    }
    $current = (int)($conv['assigned_admin_id'] ?? 0);
    if (!$force && $current > 0) {
        $owner = find_user($current);
        if ($owner && $owner['role'] === 'admin' && in_array('chat', user_permissions($owner), true)) {
            // Regular admins keep their chats (sticky); supers never own support PVs.
            return $current;
        }
    }
    $next = support_pick_next_admin();
    if ($next === null) {
        if ($force && $current > 0) {
            db_update('conversations', ['assigned_admin_id' => null], 'id = ?', [$convId]);
        }
        return null;
    }
    db_update('conversations', ['assigned_admin_id' => $next], 'id = ?', [$convId]);
    setting_set('support_rr_last', (string)$next);
    return $next;
}

/**
 * Assign every unassigned/orphaned support conversation to the current pool.
 */
function support_assign_pending(): void
{
    try {
        $rows = q_all(
            "SELECT c.id AS conv_id, u.*
             FROM conversations c
             LEFT JOIN users u ON u.id = c.assigned_admin_id
             WHERE c.type = 'support'
             ORDER BY c.id ASC"
        );
        foreach ($rows as $row) {
            $hasOwner = !empty($row['id']);
            $ok = $hasOwner && ($row['role'] ?? '') === 'admin' && in_array('chat', user_permissions($row), true);
            if (!$ok) {
                support_assign_conversation_id((int)$row['conv_id'], true);
            }
        }
    } catch (Throwable $e) {
        // Never break page rendering because of assignment housekeeping.
    }
}

/**
 * Super admins can open every conversation; other admins only the support
 * chats that are assigned to them. Channel/group/member DMs stay visible.
 */
function can_admin_access_conversation(array $conv, array $user): bool
{
    if (!is_admin($user)) {
        return false;
    }
    $type = (string)($conv['type'] ?? '');
    if ($type === 'support') {
        if (is_super($user)) {
            return true;
        }
        $assigned = (int)($conv['assigned_admin_id'] ?? 0);
        return $assigned > 0 && $assigned === (int)$user['id'];
    }
    if ($type === 'dm' && !is_super($user)) {
        $uid = (int)$user['id'];
        return (int)($conv['user_id'] ?? 0) === $uid
            || (int)($conv['peer_id'] ?? 0) === $uid
            || (int)($conv['created_by'] ?? 0) === $uid;
    }
    return true;
}

/* ---------------- In-person meetings & attendance ---------------- */

function in_person_meeting_get(int $id): ?array
{
    return q_one(
        'SELECT m.*, u.full_name AS creator_name, u.role_title AS creator_title, u.avatar AS creator_avatar
         FROM in_person_meetings m LEFT JOIN users u ON u.id = m.created_by WHERE m.id = ?',
        [$id]
    );
}

/**
 * Ensure there is an attendance row (default: present) for every current admin.
 */
function in_person_meeting_ensure_attendance(int $meetingId): void
{
    $now = date('Y-m-d H:i:s');
    foreach (admin_accounts() as $a) {
        q_exec(
            "INSERT IGNORE INTO in_person_meeting_attendance (meeting_id, admin_id, status, updated_at)
             VALUES (?, ?, 'present', ?)",
            [$meetingId, (int)$a['id'], $now]
        );
    }
}

/**
 * Notify every current admin about a newly created in-person meeting.
 * Each notice is read-once per admin (in_person_meeting_notices.read_at).
 */
function in_person_meeting_notify_admins(int $meetingId): void
{
    $now = date('Y-m-d H:i:s');
    foreach (admin_accounts() as $a) {
        q_exec(
            'INSERT IGNORE INTO in_person_meeting_notices (meeting_id, admin_id, read_at, created_at)
             VALUES (?, ?, NULL, ?)',
            [$meetingId, (int)$a['id'], $now]
        );
    }
}

/**
 * Admins + their attendance status for a meeting (rows always exist).
 */
function in_person_meeting_admin_rows(int $meetingId): array
{
    in_person_meeting_ensure_attendance($meetingId);
    return q_all(
        "SELECT u.*, a.id AS attendance_id, a.status AS attendance_status, a.minutes AS attendance_minutes,
                a.absence_seen_at, a.updated_at AS attendance_updated_at
         FROM users u
         LEFT JOIN in_person_meeting_attendance a ON a.meeting_id = ? AND a.admin_id = u.id
         WHERE u.role IN ('super', 'admin')
         ORDER BY (u.role = 'super') DESC, u.id ASC",
        [$meetingId]
    );
}

/**
 * Persist attendance toggles. Newly-absent admins get a fresh one-time absence
 * notice (absence_seen_at reset); unchanged absences keep their seen state.
 */
function in_person_meeting_save_attendance(int $meetingId, array $input): void
{
    in_person_meeting_ensure_attendance($meetingId);
    $now = date('Y-m-d H:i:s');
    $statuses = is_array($input['status'] ?? null) ? $input['status'] : $input;
    $minutesList = is_array($input['minutes'] ?? null) ? $input['minutes'] : [];
    foreach (admin_accounts() as $admin) {
        $aid = (int)$admin['id'];
        $new = (string)($statuses[$aid] ?? $statuses[(string)$aid] ?? '');
        $hasStatus = in_array($new, ['present', 'absent'], true);
        $hasMinutes = array_key_exists($aid, $minutesList) || array_key_exists((string)$aid, $minutesList);
        if (!$hasStatus && !$hasMinutes) {
            continue;
        }
        $old = q_one(
            'SELECT * FROM in_person_meeting_attendance WHERE meeting_id = ? AND admin_id = ?',
            [$meetingId, $aid]
        );
        $oldStatus = $old ? (string)$old['status'] : 'present';
        $oldMinutes = $old ? (int)$old['minutes'] : 0;
        $data = ['updated_at' => $now];
        if ($hasStatus) {
            $data['status'] = $new;
            if ($oldStatus !== $new) {
                // A new absence (present -> absent) must be announced again next entry.
                $data['absence_seen_at'] = null;
            }
        }
        if ($hasMinutes) {
            $data['minutes'] = max(0, min(1440, (int)($minutesList[$aid] ?? $minutesList[(string)$aid] ?? 0)));
        }
        if ($oldStatus === ($data['status'] ?? $oldStatus) && $oldMinutes === ($data['minutes'] ?? $oldMinutes)) {
            continue;
        }
        db_update('in_person_meeting_attendance', $data, 'meeting_id = ? AND admin_id = ?', [$meetingId, $aid]);
    }
}

function in_person_meeting_delete(int $meetingId): void
{
    $mt = in_person_meeting_get($meetingId);
    if (!$mt) {
        return;
    }
    if (!empty($mt['image'])) {
        $file = HANIEF_ROOT . '/' . ltrim((string)$mt['image'], '/');
        if (is_file($file)) {
            @unlink($file);
        }
    }
    q_exec('DELETE FROM in_person_meeting_attendance WHERE meeting_id = ?', [$meetingId]);
    q_exec('DELETE FROM in_person_meeting_notices WHERE meeting_id = ?', [$meetingId]);
    q_exec('DELETE FROM in_person_meetings WHERE id = ?', [$meetingId]);
}

function in_person_meeting_list(): array
{
    return q_all(
        "SELECT m.*, u.full_name AS creator_name, u.role_title AS creator_title,
                (SELECT COUNT(*) FROM in_person_meeting_attendance a WHERE a.meeting_id = m.id AND a.status = 'present') AS present_count,
                (SELECT COUNT(*) FROM in_person_meeting_attendance a WHERE a.meeting_id = m.id AND a.status = 'absent') AS absent_count
         FROM in_person_meetings m LEFT JOIN users u ON u.id = m.created_by
         ORDER BY m.meeting_at DESC, m.id DESC"
    );
}

/* ---------------- Online class attendance & hours ---------------- */

/**
 * Record presence in an online room without losing sub-minute fragments and
 * without violating uq_room_user on rejoin. `minutes` stores completed closed
 * minutes; an open session also has left_at = NULL and joined_at = session start.
 */
function online_attendance_touch_user(int $roomId, int $userId, bool $close = false): void
{
    $now = date('Y-m-d H:i:s');
    $row = q_one('SELECT * FROM online_attendance WHERE room_id = ? AND user_id = ? LIMIT 1', [$roomId, $userId]);
    if ($close) {
        if ($row && empty($row['left_at'])) {
            $mins = max(0, (int)floor((strtotime($now) - strtotime((string)$row['joined_at'])) / 60));
            q_exec('UPDATE online_attendance SET minutes = minutes + ?, left_at = ?, joined_at = NULL WHERE id = ?', [$mins, $now, (int)$row['id']]);
        }
        return;
    }
    if (q_val('SELECT status FROM online_rooms WHERE id = ? LIMIT 1', [$roomId]) !== 'open') {
        return;
    }
    if (!$row) {
        try {
            db_insert('online_attendance', [
                'room_id' => $roomId,
                'user_id' => $userId,
                'minutes' => 0,
                'joined_at' => $now,
                'left_at' => null,
            ]);
        } catch (Throwable $e) {
            // Concurrent poll inserted first – reopen below if needed.
            q_exec('UPDATE online_attendance SET left_at = NULL, joined_at = COALESCE(joined_at, ?) WHERE room_id = ? AND user_id = ?', [$now, $roomId, $userId]);
        }
    } elseif (!empty($row['left_at']) || empty($row['joined_at'])) {
        q_exec('UPDATE online_attendance SET left_at = NULL, joined_at = ? WHERE id = ?', [$now, (int)$row['id']]);
    }
}

/**
 * Close every still-open attendance session of a room (on end / delete).
 */
function online_attendance_close_room(int $roomId): void
{
    $active = q_all('SELECT DISTINCT user_id FROM online_attendance WHERE room_id = ? AND left_at IS NULL', [$roomId]);
    foreach ($active as $row) {
        online_attendance_touch_user($roomId, (int)$row['user_id'], true);
    }
}

/**
 * Total recorded minutes of one user in one room (including current open session).
 */
function online_room_minutes_for(int $roomId, int $userId): int
{
    try {
        $row = q_one('SELECT * FROM online_attendance WHERE room_id = ? AND user_id = ? LIMIT 1', [$roomId, $userId]);
        if (!$row) {
            return 0;
        }
        $total = (int)$row['minutes'];
        if (empty($row['left_at']) && !empty($row['joined_at'])) {
            $total += max(0, (int)floor((time() - strtotime((string)$row['joined_at'])) / 60));
        }
        return max(0, $total);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Total online-class minutes of a user across all rooms (closed + live sessions).
 */
function online_user_total_minutes(int $userId): int
{
    try {
        $rows = q_all('SELECT minutes, joined_at, left_at FROM online_attendance WHERE user_id = ?', [$userId]);
        $total = 0;
        foreach ($rows as $r) {
            $total += (int)$r['minutes'];
            if (empty($r['left_at']) && !empty($r['joined_at'])) {
                $total += max(0, (int)floor((time() - strtotime((string)$r['joined_at'])) / 60));
            }
        }
        return max(0, $total);
    } catch (Throwable $e) {
        return 0;
    }
}

function format_minutes_fa(int $m): string
{
    $m = max(0, $m);
    if ($m === 0) {
        return n(0) . ' دقیقه';
    }
    $h = intdiv($m, 60);
    $r = $m % 60;
    $out = ($h ? n($h) . ' ساعت' : '');
    if ($h && $r) {
        $out .= ' و ';
    }
    if ($r) {
        $out .= n($r) . ' دقیقه';
    }
    return $out;
}

/* ---------------- One-time top notices ---------------- */

/**
 * Notices/banners that the given logged-in user has not dismissed yet.
 * Kinds: absence (large red), meeting (new in-person meeting, admins only),
 * announcement (general/user-targeted meeting notice, everyone).
 */
function top_banners_for(array $user): array
{
    $items = [];
    $uid = (int)$user['id'];
    $isAdmin = is_admin($user);
    try {
        if ($isAdmin) {
            $absences = q_all(
                "SELECT a.id, a.meeting_id, m.title, m.meeting_at
                 FROM in_person_meeting_attendance a
                 JOIN in_person_meetings m ON m.id = a.meeting_id
                 WHERE a.admin_id = ? AND a.status = 'absent' AND a.absence_seen_at IS NULL
                 ORDER BY m.meeting_at DESC, a.id DESC LIMIT 3",
                [$uid]
            );
            foreach ($absences as $row) {
                $items[] = [
                    'kind' => 'absence',
                    'id' => (int)$row['id'],
                    'level' => 'danger',
                    'icon' => 'calendar',
                    'label' => t('notice_absence_label'),
                    'text' => t('notice_absence', [
                        ':name' => (string)$user['full_name'],
                        ':title' => (string)$row['title'],
                        ':date' => fmt_date($row['meeting_at'], false),
                    ]),
                    'extra' => '',
                ];
            }

            $meetings = q_all(
                "SELECT n.id, n.meeting_id, m.title, m.location, m.meeting_at
                 FROM in_person_meeting_notices n
                 JOIN in_person_meetings m ON m.id = n.meeting_id
                 WHERE n.admin_id = ? AND n.read_at IS NULL
                 ORDER BY n.id DESC LIMIT 3",
                [$uid]
            );
            foreach ($meetings as $row) {
                $extra = '';
                if (trim((string)($row['location'] ?? '')) !== '') {
                    $extra = t('meet_location') . ': ' . (string)$row['location'];
                }
                $items[] = [
                    'kind' => 'meeting',
                    'id' => (int)$row['meeting_id'],
                    'level' => 'info',
                    'icon' => 'calendar',
                    'label' => t('notice_meeting_label'),
                    'text' => t('notice_new_meeting', [
                        ':title' => (string)$row['title'],
                        ':date' => fmt_date($row['meeting_at'], true),
                    ]),
                    'extra' => $extra,
                ];
            }
        }

        $since = (string)setting_get('notices_since', '1970-01-01 00:00:00');
        $announcements = q_all(
            'SELECT m.* FROM meetings m
             LEFT JOIN meeting_reads r ON r.meeting_id = m.id AND r.user_id = ?
             WHERE r.id IS NULL AND m.created_at >= ? AND (m.user_id IS NULL OR m.user_id = ?)
             ORDER BY m.created_at DESC, m.id DESC LIMIT 3',
            [$uid, $since, $uid]
        );
        foreach ($announcements as $row) {
            $items[] = [
                'kind' => 'announcement',
                'id' => (int)$row['id'],
                'level' => 'info',
                'icon' => 'megaphone',
                'label' => t('notice_announcement_label'),
                'text' => t('notice_announcement', [':title' => (string)$row['title']]),
                'extra' => trim((string)($row['body'] ?? '')) !== '' ? truncate_text((string)$row['body'], 180) : '',
            ];
        }
    } catch (Throwable $e) {
        return [];
    }
    return array_slice($items, 0, 6);
}

function top_banners_html(array $user): string
{
    $items = top_banners_for($user);
    if (!$items) {
        return '';
    }
    $ret = current_route();
    $html = '<div class="top-banners" data-top-banners>';
    foreach ($items as $b) {
        $kind = (string)$b['kind'];
        $level = $b['level'] === 'danger' ? 'top-banner-danger' : 'top-banner-info';
        $html .= '<div class="top-banner ' . e($level . ' top-banner-' . $kind) . '" role="alert" data-top-banner data-notice-kind="' . e($kind) . '">';
        $html .= '<span class="top-banner-icon">' . icon((string)$b['icon']) . '</span>';
        $html .= '<div class="top-banner-body">';
        if ($b['label'] !== '') {
            $html .= '<span class="top-banner-label">' . e($b['label']) . '</span>';
        }
        $html .= '<span class="top-banner-text">' . e($b['text']) . '</span>';
        if ($b['extra'] !== '') {
            $html .= '<span class="top-banner-extra">' . e($b['extra']) . '</span>';
        }
        $html .= '</div>';
        $html .= '<form method="post" action="' . e(url('notice/dismiss')) . '" class="top-banner-form" data-notice-dismiss>';
        $html .= csrf_field();
        $html .= '<input type="hidden" name="kind" value="' . e($kind) . '">';
        $html .= '<input type="hidden" name="id" value="' . (int)$b['id'] . '">';
        $html .= '<input type="hidden" name="return" value="' . e($ret) . '">';
        $html .= '<button type="submit" class="top-banner-x" aria-label="' . e(t('notice_dismiss')) . '" title="' . e(t('notice_dismiss')) . '">' . icon('x') . '</button>';
        $html .= '</form>';
        $html .= '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Mark a top notice as read/dismissed for this user. Returns true on success.
 */
function dismiss_top_notice(array $user, string $kind, int $id): bool
{
    $uid = (int)$user['id'];
    $now = date('Y-m-d H:i:s');
    if ($id <= 0) {
        return false;
    }
    if ($kind === 'announcement') {
        $row = q_one('SELECT * FROM meetings WHERE id = ?', [$id]);
        if (!$row || ($row['user_id'] !== null && (int)$row['user_id'] !== $uid)) {
            return false;
        }
        q_exec(
            'INSERT INTO meeting_reads (meeting_id, user_id, read_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE read_at = VALUES(read_at)',
            [$id, $uid, $now]
        );
        return true;
    }
    if ($kind === 'meeting') {
        if (!is_admin($user)) {
            return false;
        }
        $row = q_one('SELECT id FROM in_person_meeting_notices WHERE meeting_id = ? AND admin_id = ?', [$id, $uid]);
        if (!$row) {
            return false;
        }
        q_exec('UPDATE in_person_meeting_notices SET read_at = COALESCE(read_at, ?) WHERE meeting_id = ? AND admin_id = ?', [$now, $id, $uid]);
        return true;
    }
    if ($kind === 'absence') {
        if (!is_admin($user)) {
            return false;
        }
        $row = q_one('SELECT id FROM in_person_meeting_attendance WHERE id = ? AND admin_id = ?', [$id, $uid]);
        if (!$row) {
            return false;
        }
        q_exec("UPDATE in_person_meeting_attendance SET absence_seen_at = COALESCE(absence_seen_at, ?) WHERE id = ? AND admin_id = ? AND status = 'absent'", [$now, $id, $uid]);
        return true;
    }
    return false;
}

/* ---------------- User activity status ---------------- */

/**
 * Count a visit once per login session (used by the fun activity tier).
 */
function user_track_visit(array $user): void
{
    $uid = (int)$user['id'];
    if (!empty($_SESSION['visit_tracked_uid']) && (int)$_SESSION['visit_tracked_uid'] === $uid) {
        return;
    }
    $_SESSION['visit_tracked_uid'] = $uid;
    try {
        q_exec('UPDATE users SET visit_count = visit_count + 1, last_visit_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $uid]);
    } catch (Throwable $e) {
        // Activity tracking is cosmetic; never break the page.
    }
}

/**
 * Fun user-panel status in three tiers: top / mid / low.
 */
function user_activity_status(array $user): array
{
    $uid = (int)$user['id'];
    $messages = 0;
    $visits = (int)($user['visit_count'] ?? 0);
    try {
        $messages = (int)q_val('SELECT COUNT(*) FROM messages WHERE user_id = ? AND deleted = 0', [$uid]);
        $fresh = q_one('SELECT visit_count FROM users WHERE id = ?', [$uid]);
        if ($fresh) {
            $visits = max($visits, (int)$fresh['visit_count']);
        }
    } catch (Throwable $e) {
    }
    $score = $messages + ($visits * 2);
    if ($messages >= 25 || $visits >= 15 || $score >= 40) {
        $key = 'top';
        $emoji = '🔥';
    } elseif ($messages >= 5 || $visits >= 5 || $score >= 10) {
        $key = 'mid';
        $emoji = '🎮';
    } else {
        $key = 'low';
        $emoji = '🌙';
    }
    return [
        'key' => $key,
        'label' => t('activity_' . $key),
        'emoji' => $emoji,
        'messages' => $messages,
        'visits' => $visits,
    ];
}

/* ---------------- Dashboard stats ---------------- */

function admin_own_stats(int $uid): array
{
    $lastActivity = q_val(
        'SELECT MAX(x) FROM (
            SELECT MAX(created_at) AS x FROM messages WHERE user_id = ? AND deleted = 0
            UNION ALL SELECT MAX(created_at) FROM online_rooms WHERE created_by = ?
            UNION ALL SELECT MAX(created_at) FROM in_person_meetings WHERE created_by = ?
            UNION ALL SELECT MAX(last_visit_at) FROM users WHERE id = ?
            UNION ALL SELECT MAX(updated_at) FROM in_person_meeting_attendance WHERE admin_id = ?
        ) activity_times',
        [$uid, $uid, $uid, $uid, $uid]
    );
    return [
        'messages' => (int)q_val('SELECT COUNT(*) FROM messages WHERE user_id = ? AND deleted = 0', [$uid]),
        'online_hosted' => (int)q_val('SELECT COUNT(*) FROM online_rooms WHERE created_by = ?', [$uid]),
        'inperson_created' => (int)q_val('SELECT COUNT(*) FROM in_person_meetings WHERE created_by = ?', [$uid]),
        'support_assigned' => (int)q_val("SELECT COUNT(*) FROM conversations WHERE type = 'support' AND assigned_admin_id = ?", [$uid]),
        'present' => (int)q_val("SELECT COUNT(*) FROM in_person_meeting_attendance WHERE admin_id = ? AND status = 'present'", [$uid]),
        'absent' => (int)q_val("SELECT COUNT(*) FROM in_person_meeting_attendance WHERE admin_id = ? AND status = 'absent'", [$uid]),
        'last_activity' => $lastActivity ? (string)$lastActivity : null,
    ];
}

function admin_permission_summary(array $admin): string
{
    if (is_super($admin)) {
        return t('dash_full_access');
    }
    $perms = user_permissions($admin);
    $defs = permission_defs();
    $labels = [];
    foreach ($perms as $p) {
        if (isset($defs[$p])) {
            $labels[] = t($defs[$p]);
        }
    }
    return $labels ? implode('، ', $labels) : t('adm_perms_empty');
}

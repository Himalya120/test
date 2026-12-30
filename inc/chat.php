<?php
/**
 * Chat helpers: conversations, messages, moderation, rendering.
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/icons.php';
require_once HANIEF_ROOT . '/inc/emoji.php';

/* ---------------- Stickers (full Google/Unicode emoji set) ---------------- */

function sticker_set(): array
{
    return emoji_all();
}

function sticker_categories(): array
{
    return emoji_categories();
}

function sticker_valid(string $emoji): bool
{
    return emoji_is_valid($emoji);
}

/* ---------------- Names ---------------- */

/**
 * Public name of a user: display name if set, otherwise the real full name.
 * Admins (in admin views) pass $real = true to always see the primary/real name.
 */
function user_public_name(array $u, bool $real = false): string
{
    if ($real) {
        return (string)($u['full_name'] ?? '');
    }
    $dn = trim((string)($u['display_name'] ?? ''));
    return $dn !== '' ? $dn : (string)($u['full_name'] ?? '');
}

/* ---------------- Conversations ---------------- */

function conv_user(array $conv): ?array
{
    if (empty($conv['user_id'])) {
        return null;
    }
    return find_user((int)$conv['user_id']);
}

/**
 * The other participant of a private chat, as seen by $viewerId.
 */
function conv_other_user(array $conv, int $viewerId): ?array
{
    if ((string)($conv['type'] ?? '') !== 'dm' || empty($conv['peer_id'])) {
        return null;
    }
    $owner = (int)($conv['user_id'] ?? 0);
    $peer = (int)$conv['peer_id'];
    if ($viewerId === $owner) {
        return find_user($peer);
    }
    if ($viewerId === $peer) {
        return find_user($owner);
    }
    return null;
}

/**
 * Display title ("سمت") of an admin; falls back to the default admin label.
 */
function admin_role_label(array $user): string
{
    $title = trim((string)($user['role_title'] ?? ''));
    if ($title !== '') {
        return $title;
    }
    return ($user['role'] ?? '') === 'super' ? t('adm_admin_super') : t('chat_admin');
}

function conv_display_title(array $conv, bool $asAdmin = false, ?int $viewerId = null, bool $realName = null): string
{
    $realName = $realName ?? $asAdmin;
    $type = (string)$conv['type'];
    $title = trim((string)($conv['title'] ?? ''));
    if ($type === 'channel') {
        return $title !== '' ? $title : t('adm_conv_default_channel');
    }
    if ($type === 'group') {
        return $title !== '' ? $title : t('adm_conv_default_group');
    }
    if ($type === 'support') {
        $target = conv_user($conv);
        $base = 'پی‌وی ادمین';
        return $asAdmin && $target ? $base . ' — ' . $target['full_name'] : $base;
    }
    // dm
    if (!empty($conv['peer_id'])) {
        if ($viewerId) {
            $other = conv_other_user($conv, $viewerId);
            if ($other) {
                return user_public_name($other, $realName);
            }
        }
        // Admin / spectator view: show both participants.
        $a = conv_user($conv);
        $b = find_user((int)$conv['peer_id']);
        $aName = $a ? (string)$a['full_name'] : '?';
        $bName = $b ? (string)$b['full_name'] : '?';
        return $aName . ' ↔ ' . $bName;
    }
    $target = conv_user($conv);
    if ($asAdmin) {
        $name = $target ? $target['full_name'] : t('chat_dm');
        return $title !== '' ? $name . ' · ' . $title : $name;
    }
    return $title !== '' ? $title : t('chat_dm');
}

function conv_icon_name(array $conv): string
{
    return match ((string)$conv['type']) {
        'channel' => 'megaphone',
        'group' => 'users',
        'support' => 'support',
        default => 'user',
    };
}

function conv_avatar_html(array $conv, bool $asAdmin = false, ?int $viewerId = null): string
{
    $classes = ['channel' => 'a-channel', 'group' => 'a-group', 'support' => 'a-support', 'dm' => 'a-dm'];
    $cls = $classes[$conv['type']] ?? 'a-dm';
    if ((string)$conv['type'] === 'dm' && !empty($conv['peer_id']) && $viewerId) {
        $other = conv_other_user($conv, $viewerId);
        if ($other) {
            if (!empty($other['avatar'])) {
                return '<span class="conv-avatar" style="background-image:url(\'' . e(upload_url($other['avatar'])) . '\')"></span>';
            }
            return '<span class="conv-avatar" style="background:linear-gradient(135deg,' . e(user_avatar_color((int)$other['id'])) . ',#59a8ff)">' . e(initials(user_public_name($other, $asAdmin))) . '</span>';
        }
    }
    if (!empty($conv['avatar'])) {
        return '<span class="conv-avatar" style="background-image:url(\'' . e(upload_url($conv['avatar'])) . '\')"></span>';
    }
    $target = conv_user($conv);
    $style = '';
    if ($target && in_array($conv['type'], ['dm', 'support'], true)) {
        if (!empty($target['avatar'])) {
            return '<span class="conv-avatar" style="background-image:url(\'' . e(upload_url($target['avatar'])) . '\')"></span>';
        }
        $style = 'background:linear-gradient(135deg,' . user_avatar_color((int)$target['id']) . ',#59a8ff)';
    }
    return '<span class="conv-avatar ' . e($cls) . '" style="' . e($style) . '">' . icon(conv_icon_name($conv)) . '</span>';
}

/**
 * All conversations visible to the given user (channel, support, group, private).
 * A private chat between two members is stored once with user_id = creator and
 * peer_id = the other member, so both participants see the same conversation.
 */
function user_conversations(int $uid): array
{
    ensure_default_conversations();
    ensure_support_conversation($uid);
    $channel = q_one("SELECT * FROM conversations WHERE type = 'channel' ORDER BY id ASC LIMIT 1");
    $support = q_one("SELECT * FROM conversations WHERE type = 'support' AND user_id = ? ORDER BY id ASC LIMIT 1", [$uid]);
    $group = q_one("SELECT * FROM conversations WHERE type = 'group' ORDER BY id ASC LIMIT 1");
    $dms = q_all(
        "SELECT * FROM conversations WHERE type = 'dm' AND (user_id = ? OR peer_id = ?) ORDER BY id DESC",
        [$uid, $uid]
    );
    $list = [];
    foreach ([$channel, $support, $group] as $c) {
        if ($c) {
            $list[] = $c;
        }
    }
    foreach ($dms as $c) {
        $list[] = $c;
    }
    return $list;
}

/**
 * Conversations for the messenger UI (panel + floating dock).
 * Admins with chat permission see every support / private conversation so they
 * can answer like a real messenger; regular members only see their own.
 */
function messenger_conversations(array $me, bool $asAdmin = false): array
{
    ensure_default_conversations();
    $uid = (int)$me['id'];
    if (!$asAdmin) {
        return user_conversations($uid);
    }
    $list = [];
    $channel = q_one("SELECT * FROM conversations WHERE type = 'channel' ORDER BY id ASC LIMIT 1");
    $group = q_one("SELECT * FROM conversations WHERE type = 'group' ORDER BY id ASC LIMIT 1");
    if ($channel) {
        $list[] = $channel;
    }
    if ($group) {
        $list[] = $group;
    }
    // Auto-route support DMs: regular admins only see chats assigned to them,
    // super admins can view every support chat.
    try {
        support_assign_pending();
    } catch (Throwable $e) {
    }
    if (is_super($me)) {
        $supportRows = q_all("SELECT * FROM conversations WHERE type = 'support' ORDER BY id DESC");
        $dmRows = q_all("SELECT * FROM conversations WHERE type = 'dm' ORDER BY id DESC");
    } else {
        $supportRows = q_all("SELECT * FROM conversations WHERE type = 'support' AND assigned_admin_id = ? ORDER BY id DESC", [$uid]);
        $dmRows = q_all("SELECT * FROM conversations WHERE type = 'dm' AND (user_id = ? OR peer_id = ? OR created_by = ?) ORDER BY id DESC", [$uid, $uid, $uid]);
    }
    foreach ($supportRows as $c) {
        $list[] = $c;
    }
    foreach ($dmRows as $c) {
        $list[] = $c;
    }
    return $list;
}

/**
 * Find or create the private chat between two members.
 */
function find_or_create_dm(int $meId, int $targetId): ?array
{
    if ($meId <= 0 || $targetId <= 0 || $meId === $targetId) {
        return null;
    }
    $target = find_user($targetId);
    if (!$target || $target['role'] === 'suspended') {
        return null;
    }
    $existing = q_one(
        "SELECT * FROM conversations WHERE type = 'dm' AND ((user_id = ? AND peer_id = ?) OR (user_id = ? AND peer_id = ?)) ORDER BY id ASC LIMIT 1",
        [$meId, $targetId, $targetId, $meId]
    );
    if ($existing) {
        return $existing;
    }
    $cid = db_insert('conversations', [
        'type' => 'dm',
        'title' => null,
        'user_id' => $meId,
        'peer_id' => $targetId,
        'created_by' => $meId,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    return q_one('SELECT * FROM conversations WHERE id = ?', [$cid]);
}

/**
 * All non-suspended members of the Hanief group (admins first).
 */
function group_members(): array
{
    return q_all(
        "SELECT id, full_name, display_name, avatar, role, role_title, bio, created_at
         FROM users WHERE role <> 'suspended'
         ORDER BY FIELD(role, 'super', 'admin') DESC, full_name ASC"
    );
}

/* ---------------- Moderation: temporary bans ---------------- */

function ban_duration_map(): array
{
    return [
        '1h'  => '+1 hour',
        '6h'  => '+6 hours',
        '1d'  => '+1 day',
        '3d'  => '+3 days',
        '7d'  => '+7 days',
        '30d' => '+30 days',
        'forever' => null,
    ];
}

function ban_expiry_for(string $duration): ?string
{
    $map = ban_duration_map();
    if (!array_key_exists($duration, $map)) {
        return null;
    }
    $offset = $map[$duration];
    if ($offset === null) {
        return null;
    }
    return date('Y-m-d H:i:s', strtotime($offset));
}

/**
 * The active ban of a user in a conversation, if any.
 */
function active_ban(int $convId, int $userId): ?array
{
    return q_one(
        'SELECT b.*, u.full_name AS banned_by_name FROM conversation_bans b LEFT JOIN users u ON u.id = b.banned_by
         WHERE b.conversation_id = ? AND b.user_id = ? AND (b.expires_at IS NULL OR b.expires_at > ?)
         ORDER BY b.id DESC LIMIT 1',
        [$convId, $userId, date('Y-m-d H:i:s')]
    );
}

/**
 * Active bans of a conversation (latest ban per user).
 */
function conversation_bans(int $convId): array
{
    $rows = q_all(
        'SELECT b.*, u.full_name AS user_name, a.full_name AS banned_by_name
         FROM conversation_bans b LEFT JOIN users u ON u.id = b.user_id LEFT JOIN users a ON a.id = b.banned_by
         WHERE b.conversation_id = ? AND (b.expires_at IS NULL OR b.expires_at > ?)
         ORDER BY b.id DESC',
        [$convId, date('Y-m-d H:i:s')]
    );
    $seen = [];
    $out = [];
    foreach ($rows as $r) {
        $uid = (int)$r['user_id'];
        if (isset($seen[$uid])) {
            continue;
        }
        $seen[$uid] = true;
        $out[] = $r;
    }
    return $out;
}

function can_access_conversation(array $conv, array $user, bool $asAdmin = false): bool
{
    if ($asAdmin) {
        return is_admin($user) && can_admin_access_conversation($conv, $user);
    }
    $type = (string)$conv['type'];
    $uid = (int)$user['id'];
    if ($type === 'channel' || $type === 'group') {
        return true;
    }
    if ($type === 'support') {
        return (int)$conv['user_id'] === $uid;
    }
    if ($type === 'dm') {
        return (int)$conv['user_id'] === $uid || (int)($conv['peer_id'] ?? 0) === $uid;
    }
    return false;
}

function can_post_conversation(array $conv, array $user, bool $asAdmin = false): bool
{
    if ($asAdmin) {
        return is_admin($user) && can('chat') && can_admin_access_conversation($conv, $user);
    }
    $type = (string)$conv['type'];
    $uid = (int)$user['id'];
    if ($type === 'channel') {
        return false;
    }
    if ($type === 'group') {
        // Temporarily banned members cannot post in the group.
        return active_ban((int)$conv['id'], $uid) === null;
    }
    if ($type === 'support') {
        return (int)$conv['user_id'] === $uid;
    }
    if ($type === 'dm') {
        return (int)$conv['user_id'] === $uid || (int)($conv['peer_id'] ?? 0) === $uid;
    }
    return false;
}

/* ---------------- Messages ---------------- */

function message_select_sql(): string
{
    return 'SELECT m.*, u.full_name, u.display_name, u.role, u.avatar AS user_avatar, u.role_title AS user_role_title
            FROM messages m LEFT JOIN users u ON u.id = m.user_id ';
}

/**
 * Fetch messages (latest 200 when $afterId = 0, otherwise newer than $afterId).
 */
function fetch_messages(int $convId, int $afterId = 0, int $limit = 200): array
{
    $select = message_select_sql();
    if ($afterId > 0) {
        return q_all(
            $select . 'WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT ' . (int)$limit,
            [$convId, $afterId]
        );
    }
    $rows = q_all(
        $select . 'WHERE m.conversation_id = ? ORDER BY m.id DESC LIMIT ' . (int)$limit,
        [$convId]
    );
    return array_reverse($rows);
}

/**
 * Fetch one message row with its author info (for JSON responses).
 */
function message_row(int $id): ?array
{
    return q_one(message_select_sql() . 'WHERE m.id = ?', [$id]);
}

/**
 * Deleted messages of a conversation. Sent with every poll so that a deletion
 * by an admin (or the author) is reflected live for every participant.
 */
function deleted_messages(int $convId, int $limit = 200): array
{
    $rows = q_all(
        message_select_sql() . 'WHERE m.conversation_id = ? AND m.deleted = 1 ORDER BY m.id DESC LIMIT ' . (int)$limit,
        [$convId]
    );
    return array_reverse($rows);
}

function message_last_preview(int $convId): string
{
    $m = q_one('SELECT body, attachment_type, sticker, deleted FROM messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 1', [$convId]);
    if (!$m) {
        return '';
    }
    if ((int)$m['deleted'] === 1) {
        return t('chat_deleted');
    }
    if (!empty($m['sticker'])) {
        return $m['sticker'];
    }
    if (!empty($m['attachment_type'])) {
        $labels = ['image' => '🖼', 'video' => '🎬', 'gif' => 'GIF', 'file' => '📎'];
        $label = $labels[$m['attachment_type']] ?? '📎';
        return trim($label . ' ' . (string)$m['body']);
    }
    return (string)$m['body'];
}

/**
 * The message a reply points to (cached per request).
 */
function message_reply_ref(int $id, int $convId): ?array
{
    static $cache = [];
    $key = $convId . ':' . $id;
    if (!array_key_exists($key, $cache)) {
        $cache[$key] = q_one(
            'SELECT m.id, m.user_id, m.body, m.sticker, m.attachment, m.attachment_type, m.deleted, u.full_name, u.display_name
             FROM messages m LEFT JOIN users u ON u.id = m.user_id WHERE m.id = ? AND m.conversation_id = ?',
            [$id, $convId]
        ) ?: null;
    }
    return $cache[$key];
}

/**
 * Short one-line text of a message (for reply quotes and reply bars).
 */
function message_snippet(array $m): string
{
    if ((int)($m['deleted'] ?? 0) === 1) {
        return t('chat_deleted');
    }
    if (!empty($m['sticker'])) {
        return (string)$m['sticker'];
    }
    $body = trim(preg_replace('/\s+/u', ' ', (string)($m['body'] ?? '')));
    $type = (string)($m['attachment_type'] ?? '');
    if ($type !== '') {
        $labels = ['image' => '🖼', 'video' => '🎬', 'gif' => 'GIF', 'sticker' => 'استیکر 🖼', 'file' => '📎'];
        $label = $labels[$type] ?? '📎';
        $body = trim($label . ' ' . $body);
    }
    return truncate_text($body !== '' ? $body : '…', 80);
}

/**
 * True when a plain text message consists only of emoji (and whitespace), so
 * it can be shown as a large animated "sticker" without a bubble.
 */
function message_is_emoji_only(string $body): bool
{
    $body = trim($body);
    if ($body === '' || mb_strlen($body) > 24) {
        return false;
    }
    $stripped = preg_replace(
        '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2190}-\x{21FF}\x{2B00}-\x{2BFF}\x{FE0F}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{1F1E6}-\x{1F1FF}\x{3030}\x{303D}\x{00A9}\x{00AE}\x{2122}\x{2139}\x{24C2}\x{3297}\x{3299}]/u',
        '',
        $body
    );
    return $stripped !== null && trim($stripped) === '' && $stripped !== $body;
}

/**
 * Render a message row to HTML.
 */
function message_html(array $m, array $conv, array $me, bool $asAdmin): string
{
    $mine = (int)$m['user_id'] === (int)$me['id'];
    $deleted = (int)$m['deleted'] === 1;
    $realName = (string)($m['full_name'] ?? '');
    $displayName = trim((string)($m['display_name'] ?? ''));
    $name = $asAdmin ? $realName : ($displayName !== '' ? $displayName : $realName);
    $role = (string)($m['role'] ?? 'user');
    $isAdminMsg = in_array($role, ['admin', 'super'], true);
    $type = (string)($m['attachment_type'] ?? '');
    $convType = (string)$conv['type'];
    $hasSticker = !empty($m['sticker']);
    $bodyText = (string)($m['body'] ?? '');
    // A lone sticker, or a message made only of emoji, is rendered big and
    // animated without any bubble border/background (Telegram-style).
    $isImgSticker = !$deleted && $type === 'sticker' && !empty($m['attachment']);
    $emojiOnly = !$deleted && !$hasSticker && $type === '' && empty($m['attachment']) && message_is_emoji_only($bodyText);
    $standalone = $hasSticker || $emojiOnly || $isImgSticker;

    $classes = 'msg' . ($mine ? ' mine' : '') . ($deleted ? ' msg-deleted' : '') . ($standalone ? ' msg-standalone' : '');
    $html = '<div class="' . $classes . '" data-id="' . (int)$m['id'] . '" data-type="' . e($type ?: ($hasSticker ? 'sticker' : ($emojiOnly ? 'emoji' : 'text'))) . '">';
    $html .= avatar_html(['id' => (int)$m['user_id'], 'full_name' => $name, 'avatar' => $m['user_avatar'] ?? null], 'sm');
    $html .= '<div class="msg-body">';

    if (!$mine || $convType !== 'support') {
        $roleTag = '';
        if ($isAdminMsg) {
            $roleLabel = trim((string)($m['user_role_title'] ?? ''));
            if ($roleLabel === '') {
                $roleLabel = $convType === 'support' ? t('chat_support_agent') : t('chat_admin');
            }
            $roleTag = ' <span class="role-tag">[' . e($roleLabel) . ']</span>';
        }
        if (!$mine || $isAdminMsg) {
            $html .= '<span class="msg-name">' . e($mine ? t('chat_you') : $name) . $roleTag . '</span>';
        }
    }

    $html .= '<div class="msg-bubble">';
    if ($deleted) {
        $html .= '<span class="msg-text">' . e(t('chat_deleted')) . '</span>';
    } else {
        // Reply quote (Telegram-style)
        if (!empty($m['reply_to'])) {
            $ref = message_reply_ref((int)$m['reply_to'], (int)$m['conversation_id']);
            if ($ref) {
                $refName = user_public_name($ref, $asAdmin);
                $snippet = message_snippet($ref);
                $html .= '<button type="button" class="msg-reply" data-goto-msg="' . (int)$ref['id'] . '" title="' . e(t('chat_reply_goto')) . '">'
                    . '<span class="msg-reply-name">' . e($refName) . '</span>'
                    . '<span class="msg-reply-text">' . e($snippet) . '</span>'
                    . '</button>';
            }
        }
        if ($hasSticker) {
            $html .= '<div class="msg-sticker">' . e($m['sticker']) . '</div>';
        } elseif ($emojiOnly) {
            $html .= '<div class="msg-emoji-big">' . e(trim($bodyText)) . '</div>';
        } else {
            if ($type !== '' && !empty($m['attachment'])) {
                $url = upload_url($m['attachment']);
                if ($type === 'sticker') {
                    $html .= '<img class="msg-sticker-big" src="' . e($url) . '" alt="' . e($bodyText !== '' ? $bodyText : 'استیکر') . '" loading="lazy">';
                } elseif ($type === 'image') {
                    $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener"><img class="msg-media" src="' . e($url) . '" alt="" loading="lazy"></a>';
                } elseif ($type === 'gif') {
                    $html .= '<div class="msg-gif"><span class="gif-tag">GIF</span><img class="msg-media" src="' . e($url) . '" alt="" loading="lazy"><a class="gif-dl" href="' . e($url) . '" download title="' . e(t('chat_download')) . '">' . icon('download') . '</a></div>';
                } elseif ($type === 'video') {
                    $html .= '<video class="msg-media" src="' . e($url) . '" controls playsinline preload="metadata"></video>';
                } else {
                    $fname = basename((string)$m['attachment']);
                    $html .= '<a class="msg-file" href="' . e($url) . '" download>' . icon('clip') . '<span>' . e($fname) . '</span></a>';
                }
            }
            if (trim((string)$m['body']) !== '') {
                $html .= '<div class="msg-text">' . nl2br(e((string)$m['body'])) . '</div>';
            }
        }
    }
    $html .= '</div>'; // bubble

    // meta line: timestamp + double checks for own messages (Telegram-style)
    $html .= '<div class="msg-meta"><span class="msg-time">' . e(fmt_date($m['created_at'], true)) . '</span>';
    if ($mine && !$deleted) {
        $html .= '<span class="msg-checks" aria-label="' . e(t('chat_delivered')) . '" title="' . e(t('chat_delivered')) . '">✓✓</span>';
    }
    $html .= '<span class="msg-actions">';
    $snippet = $deleted ? '' : message_snippet($m);
    if (!$deleted) {
        $html .= '<button type="button" class="msg-act msg-reply-btn" data-reply-msg="' . (int)$m['id'] . '" data-reply-name="' . e($name) . '" data-reply-text="' . e($snippet) . '">' . e(t('chat_reply')) . '</button>';
    }
    // Everyone (members and admins) can save a GIF they see to their library;
    // when an admin saves it, the GIF becomes shared/global for all members.
    if (!$deleted && $type === 'gif') {
        $html .= '<button type="button" class="msg-act msg-gif-save" data-save-gif="' . e((string)$m['attachment']) . '" data-saved-text="' . e(t('chat_gif_saved')) . '">' . e(t('chat_gif_save')) . '</button>';
    }
    if ($isImgSticker) {
        $html .= '<button type="button" class="msg-act msg-sticker-save" data-save-sticker="' . (int)$m['id'] . '" data-saved-text="' . e(t('chat_gif_saved')) . '">' . e('ذخیره در استیکرها') . '</button>';
    }
    // Admins can temporarily ban members in the group, Telegram-style.
    if (!$deleted && $asAdmin && $convType === 'group' && !$isAdminMsg && !$mine) {
        $html .= '<button type="button" class="msg-act msg-ban" data-ban-user="' . (int)$m['user_id'] . '" data-ban-name="' . e($name) . '">' . e(t('chat_ban')) . '</button>';
    }
    if (!$deleted && ($mine || $asAdmin)) {
        $html .= '<button type="button" class="msg-act msg-delete" data-delete-msg="' . (int)$m['id'] . '">' . e(t('delete')) . '</button>';
    }
    $html .= '</span></div>';

    $html .= '</div></div>';
    return $html;
}

/**
 * GIF library visible to a user: their own GIFs + all shared (admin) GIFs.
 */
function gif_library_for(int $uid, int $limit = 80): array
{
    return q_all(
        'SELECT * FROM gif_library WHERE user_id = ? OR is_global = 1 ORDER BY is_global DESC, id DESC LIMIT ' . (int)$limit,
        [$uid]
    );
}

function user_gifs_json(int $uid): array
{
    $rows = gif_library_for($uid);
    $out = [];
    foreach ($rows as $g) {
        $out[] = ['id' => (int)$g['id'], 'url' => upload_url($g['file']), 'global' => (int)($g['is_global'] ?? 0) === 1];
    }
    return $out;
}

/**
 * Image stickers visible to a user: their own personal stickers + admin global pack.
 */
function sticker_library_for(int $uid, bool $asAdmin = false): array
{
    try {
        return q_all(
            'SELECT * FROM sticker_library WHERE user_id = ? OR is_global = 1 ORDER BY is_global DESC, id DESC LIMIT 200',
            [$uid]
        );
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * All global image stickers (admin sticker manager).
 */
function sticker_library_global(): array
{
    try {
        return q_all('SELECT * FROM sticker_library WHERE is_global = 1 ORDER BY id DESC LIMIT 200');
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * JSON-ready sticker library split into «mine» and «global» sections.
 */
function sticker_library_json(int $uid): array
{
    $mine = [];
    $global = [];
    foreach (sticker_library_for($uid) as $s) {
        $item = [
            'id' => (int)$s['id'],
            'url' => upload_url($s['file']),
            'name' => (string)($s['name'] ?? ''),
            'own' => (int)$s['user_id'] === $uid,
        ];
        if ((int)($s['is_global'] ?? 0) === 1) {
            $global[] = $item;
        } else {
            $mine[] = $item;
        }
    }
    return ['mine' => $mine, 'global' => $global];
}

/**
 * Shared handler for image sticker upload / save / delete actions. Returns JSON payload or null.
 */
function handle_sticker_library_action(string $action, array $me, bool $adminContext): ?array
{
    $uid = (int)$me['id'];
    $canGlobal = is_admin($me) && can('chat');
    $scopeToUse = ($adminContext && $canGlobal && post('scope') === 'global') ? 'global' : 'mine';

    if ($action === 'upload_sticker') {
        $field = isset($_FILES['sticker_file']) ? 'sticker_file' : 'file';
        $up = upload_file($field, ['jpg', 'jpeg', 'png', 'webp', 'gif'], 8);
        if (!$up['ok']) {
            return ['ok' => false, 'error' => $up['error'] === 'no_file' ? t('err_required') : upload_error_message($up['error']), 'code' => 422];
        }
        $name = trim((string)post('name'));
        if ($name === '') {
            $name = pathinfo((string)($_FILES[$field]['name'] ?? 'استیکر'), PATHINFO_FILENAME);
        }
        $name = mb_substr($name, 0, 60);
        $sid = db_insert('sticker_library', [
            'user_id' => $uid,
            'is_global' => $scopeToUse === 'global' ? 1 : 0,
            'name' => $name !== '' ? $name : 'استیکر',
            'file' => $up['path'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'sticker_id' => (int)$sid, 'stickers' => sticker_library_json($uid)];
    }

    if ($action === 'save_sticker') {
        $msgId = (int)post('msg_id');
        $msg = q_one('SELECT m.*, c.type AS conv_type, c.user_id AS conv_user, c.peer_id AS conv_peer, c.assigned_admin_id FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE m.id = ?', [$msgId]);
        if (!$msg || ($msg['attachment_type'] ?? '') !== 'sticker' || empty($msg['attachment'])) {
            return ['ok' => false, 'error' => 'not_found', 'code' => 404];
        }
        $conv = ['type' => $msg['conv_type'], 'user_id' => $msg['conv_user'], 'peer_id' => $msg['conv_peer'], 'assigned_admin_id' => $msg['assigned_admin_id'] ?? null];
        $allowed = $adminContext ? can_admin_access_conversation($conv, $me) : can_access_conversation($conv, $me, false);
        if (!$allowed) {
            return ['ok' => false, 'error' => 'forbidden', 'code' => 403];
        }
        $isGlobal = ($adminContext && $canGlobal) ? 1 : 0;
        $exists = q_one('SELECT id FROM sticker_library WHERE user_id = ? AND file = ? AND is_global = ?', [$uid, $msg['attachment'], $isGlobal]);
        if (!$exists) {
            db_insert('sticker_library', [
                'user_id' => $uid,
                'is_global' => $isGlobal,
                'name' => 'استیکر',
                'file' => $msg['attachment'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return ['ok' => true, 'saved' => true, 'stickers' => sticker_library_json($uid)];
    }

    if ($action === 'delete_sticker') {
        $sid = (int)post('sticker_id');
        $row = q_one('SELECT * FROM sticker_library WHERE id = ?', [$sid]);
        if (!$row) {
            return ['ok' => false, 'error' => 'not_found', 'code' => 404];
        }
        $isOwner = (int)$row['user_id'] === $uid && (int)$row['is_global'] === 0;
        $canDeleteGlobal = (int)$row['is_global'] === 1 && $canGlobal;
        if (!$isOwner && !$canDeleteGlobal) {
            return ['ok' => false, 'error' => 'forbidden', 'code' => 403];
        }
        q_exec('DELETE FROM sticker_library WHERE id = ?', [$sid]);
        $usedElsewhere = q_one('SELECT id FROM sticker_library WHERE file = ? LIMIT 1', [$row['file']])
            || q_one("SELECT id FROM messages WHERE attachment = ? AND attachment_type = 'sticker' LIMIT 1", [$row['file']]);
        if (!$usedElsewhere && !empty($row['file'])) {
            $fp = HANIEF_ROOT . '/' . ltrim((string)$row['file'], '/');
            if (is_file($fp) && str_starts_with(str_replace('\\', '/', $fp), str_replace('\\', '/', HANIEF_ROOT . '/uploads/'))) {
                @unlink($fp);
            }
        }
        return ['ok' => true, 'deleted' => true, 'stickers' => sticker_library_json($uid)];
    }

    return null;
}

function messages_html(array $rows, array $conv, array $me, bool $asAdmin): array
{
    $out = [];
    foreach ($rows as $m) {
        $out[] = ['id' => (int)$m['id'], 'html' => message_html($m, $conv, $me, $asAdmin)];
    }
    return $out;
}

/**
 * Home page live-chat bubble markup (uses concept.css classes, since style.css
 * is intentionally not loaded on the public home page).
 */
function home_message_html(array $m, array $me): string
{
    $mine = (int)$m['user_id'] === (int)$me['id'];
    $deleted = (int)$m['deleted'] === 1;
    $name = user_public_name($m, false);
    $ts = strtotime((string)$m['created_at']);
    $time = $ts ? date('H:i', $ts) : '';
    $html = '<div class="msg ' . ($mine ? 'msg--out' : 'msg--in') . '" data-id="' . (int)$m['id'] . '">';
    $html .= '<span class="msg-ava">' . e(initials($name !== '' ? $name : '؟')) . '</span>';
    $html .= '<div class="home-msg-col">';
    if (!$mine) {
        $html .= '<span class="home-msg-name">' . e($name) . '</span>';
    }
    if ($deleted) {
        $html .= '<p>' . e(t('chat_deleted')) . '</p>';
    } else {
        $inner = '';
        $type = (string)($m['attachment_type'] ?? '');
        if ($type !== '' && !empty($m['attachment']) && in_array($type, ['image', 'gif', 'sticker'], true)) {
            $inner .= '<img class="home-msg-media" src="' . e(upload_url($m['attachment'])) . '" alt="" loading="lazy">';
        }
        $txt = trim((string)($m['sticker'] ?? '')) !== '' ? (string)$m['sticker'] : trim((string)($m['body'] ?? ''));
        if ($txt !== '') {
            $inner .= '<span>' . nl2br(e($txt)) . '</span>';
        }
        $html .= '<p>' . ($inner !== '' ? $inner : '&nbsp;') . '</p>';
    }
    $html .= '</div>';
    $html .= '<time>' . e($time) . ($mine ? ' <i>✓✓</i>' : '') . '</time></div>';
    return $html;
}

function home_messages_html(array $rows, array $me): string
{
    $out = '';
    foreach ($rows as $m) {
        $out .= home_message_html($m, $me);
    }
    return $out;
}

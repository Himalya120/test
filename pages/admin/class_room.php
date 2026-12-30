<?php
/**
 * Online class room (WebRTC mesh + chat + attendance hours).
 * Used by admins (hanief-admin/classes/{id}) and by members (panel/classes/{id}).
 */
defined('HANIEF_ROOT') || exit;
$asUserRoom = defined('HANIEF_USER_CLASS_ROOM') && HANIEF_USER_CLASS_ROOM;
if ($asUserRoom) {
    require_login();
} else {
    require_admin();
    require_perm('meetings');
}

$rid = (int)($params[0] ?? 0);
$room = q_one(
    'SELECT r.*, u.full_name AS creator_name, u.role_title AS creator_title, u.avatar AS creator_avatar
     FROM online_rooms r LEFT JOIN users u ON u.id = r.created_by WHERE r.id = ?',
    [$rid]
);
if (!$room) {
    render_error_page(404);
}
$me = current_user();
$isOpen = $room['status'] === 'open';
$canEnd = !$asUserRoom && is_admin($me) && (is_super($me) || (int)$room['created_by'] === (int)$me['id']);
$backHref = $asUserRoom ? url('panel/meetings') : url(admin_path() . '/meetings?tab=online');
$apiBase = $asUserRoom ? url('panel/classes/' . $rid . '/api') : url(admin_path() . '/classes/' . $rid . '/api');

if ($asUserRoom) {
    $panelActive = 'meetings';
    $panelTitle = t('class_room');
    $panelSub = $room['title'];
    $activeNav = '';
    $pageTitle = $room['title'] . ' – ' . t('p_meetings');
    require HANIEF_ROOT . '/inc/layout_header.php';
    require HANIEF_ROOT . '/pages/user/_panel_header.php';
} else {
    $adminTitle = t('class_room');
    $adminSub = $room['title'];
    $activeNav = '';
    $pageTitle = t('admin_panel') . ' – ' . $room['title'];
    require HANIEF_ROOT . '/inc/layout_header.php';
    $adminActive = 'classes';
    require HANIEF_ROOT . '/pages/admin/_header.php';
}
?>
<div class="mb-2">
  <a class="btn btn-outline btn-sm" href="<?= e($backHref) ?>"><?= icon('arrow') ?><?= e(t('adm_class_back')) ?></a>
</div>

<?php if (!$isOpen): ?>
  <div class="card">
    <div class="empty">
      <div class="empty-icon"><?= icon('video') ?></div>
      <h3 class="mb-0"><?= e(t('adm_class_ended')) ?></h3>
      <p class="muted"><?= e(t('class_ended_ui')) ?></p>
      <a class="btn btn-primary btn-sm" href="<?= e($backHref) ?>"><?= e(t('adm_class_back')) ?></a>
    </div>
  </div>
<?php else: ?>
<div class="class-room" id="classRoom" data-room="<?= $rid ?>">
  <div class="class-stage">
    <div class="class-stage-head">
      <div>
        <h2><?= e($room['title']) ?></h2>
        <div class="muted small">
          <?= e(t('adm_class_creator')) ?>:
          <?= e($room['creator_name'] ?? '') ?><?php if (!empty($room['creator_title'])): ?> · <?= e($room['creator_title']) ?><?php endif; ?>
          &nbsp;·&nbsp; <?= e(fmt_date($room['created_at'], true)) ?>
        </div>
      </div>
      <span class="class-live"><i></i><?= e(t('adm_class_open')) ?></span>
    </div>

    <div class="class-grid" data-class-grid>
      <div class="class-tile is-self" data-self-tile>
        <video data-self-video muted autoplay playsinline></video>
        <div class="class-tile-ph">
          <?= avatar_html($me) ?>
          <span><?= e($me['full_name']) ?></span>
        </div>
        <span class="class-tile-name"><?= icon('user') ?><?= e(t('class_self')) ?></span>
      </div>
    </div>

    <div class="class-controls">
      <button type="button" class="class-ctl" data-class-enable><?= icon('video') ?><span><?= e(t('class_enable_media')) ?></span></button>
      <button type="button" class="class-ctl" data-class-mic hidden><?= icon('mic') ?><span><?= e(t('class_mic')) ?></span></button>
      <button type="button" class="class-ctl" data-class-cam hidden><?= icon('video') ?><span><?= e(t('class_camera')) ?></span></button>
      <button type="button" class="class-ctl" data-class-screen hidden><?= icon('screen') ?><span><?= e(t('class_share_screen')) ?></span></button>
      <button type="button" class="class-ctl leave" data-class-leave><?= icon('logout') ?><span><?= e(t('class_leave')) ?></span></button>
      <?php if ($canEnd): ?>
        <button type="button" class="class-ctl end" data-class-end><?= icon('x') ?><span><?= e(t('adm_class_end')) ?></span></button>
      <?php endif; ?>
    </div>
    <div class="class-status" data-class-status><?= e(t('class_connecting')) ?></div>

    <div class="class-ended-overlay" data-class-ended hidden>
      <div>
        <h3><?= e(t('adm_class_ended')) ?></h3>
        <p class="muted"><?= e(t('class_ended_ui')) ?></p>
        <a class="btn btn-primary btn-sm" href="<?= e($backHref) ?>"><?= e(t('adm_class_back')) ?></a>
      </div>
    </div>
  </div>

  <aside class="class-side">
    <div class="class-panel">
      <div class="class-panel-head"><?= icon('users') ?><?= e(t('class_participants')) ?> <span class="badge badge-open" data-class-count>1</span></div>
      <div class="class-participants" data-class-participants></div>
    </div>
    <div class="class-panel">
      <div class="class-panel-head"><?= icon('chat') ?><?= e(t('class_chat')) ?></div>
      <div class="class-chat-box">
        <div class="class-chat-list" data-class-chat>
          <p class="muted small mb-0" data-class-chat-empty><?= e(t('class_chat_empty')) ?></p>
        </div>
        <form class="class-chat-form" data-class-chat-form autocomplete="off">
          <input type="text" maxlength="1000" placeholder="<?= e(t('class_chat_ph')) ?>" data-class-chat-input>
          <button type="submit"><?= e(t('class_chat_send')) ?></button>
        </form>
      </div>
    </div>
  </aside>
</div>

<?php
$classCfg = [
    'room' => $rid,
    'userId' => (int)$me['id'],
    'userName' => $me['full_name'],
    'api' => $apiBase,
    'csrf' => csrf_token(),
    'canEnd' => $canEnd,
    'backUrl' => $backHref,
    'listUrl' => $backHref,
    'i18n' => [
        'mediaError' => t('class_media_error'),
        'screenError' => t('class_screen_error'),
        'screenUnsupported' => t('class_screen_unsupported'),
        'ended' => t('class_ended_ui'),
        'peerMuted' => t('class_peer_muted'),
        'connecting' => t('class_connecting'),
        'waiting' => t('class_waiting'),
        'mediaOff' => t('class_media_off'),
        'shareScreen' => t('class_share_screen'),
        'stopScreen' => t('class_stop_screen'),
        'you' => t('class_you'),
        'confirmEnd' => t('adm_class_end') . '?',
        'confirmLeave' => t('class_leave') . '?',
        'chatSend' => t('class_chat_send'),
        'mic' => t('class_mic'),
        'camera' => t('class_camera'),
        'connError' => t('upload_failed'),
    ],
];
?>
<script type="application/json" id="classCfg"><?= json_encode($classCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= e(asset('js/classroom.js')) ?>?v=1" defer></script>
<?php endif; ?>

<?php require HANIEF_ROOT . ($asUserRoom ? '/pages/user/_panel_footer.php' : '/pages/admin/_footer.php'); ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

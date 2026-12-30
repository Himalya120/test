<?php
/**
 * Admin – announcements (separate from meetings): send a notice to everyone or
 * one user; general announcements also appear as a one-time bar at the top of
 * user/admin panels.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('announcements');

if (is_post()) {
    require_csrf();
    $target = post('target');
    $title = post('title');
    $body = post('body');
    $scheduled = post('scheduled_at');
    if ($title === '') {
        flash_set('error', t('err_required'));
        redirect(admin_path() . '/announcements');
    }
    $userId = null;
    if ($target !== 'all') {
        $uid = (int)$target;
        if (!find_user($uid)) {
            flash_set('error', t('err_required'));
            redirect(admin_path() . '/announcements');
        }
        $userId = $uid;
    }
    $image = null;
    $up = upload_file('image', ['jpg', 'jpeg', 'png', 'webp', 'gif'], 8);
    if ($up['ok']) {
        $image = $up['path'];
    } elseif ($up['error'] !== 'no_file') {
        flash_set('error', upload_error_message($up['error']));
        redirect(admin_path() . '/announcements');
    }
    $scheduledAt = null;
    if ($scheduled !== '') {
        $ts = strtotime(str_replace('T', ' ', $scheduled));
        if ($ts !== false) {
            $scheduledAt = date('Y-m-d H:i:s', $ts);
        }
    }
    db_insert('meetings', [
        'user_id' => $userId,
        'title' => mb_substr($title, 0, 190),
        'body' => $body !== '' ? mb_substr($body, 0, 4000) : null,
        'image' => $image,
        'scheduled_at' => $scheduledAt,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    flash_set('success', t('adm_announcement_sent'));
    redirect(admin_path() . '/announcements');
}

$meetings = q_all('SELECT m.*, u.full_name AS user_name FROM meetings m LEFT JOIN users u ON u.id = m.user_id ORDER BY m.id DESC');
$users = q_all("SELECT * FROM users WHERE role <> 'suspended' ORDER BY full_name ASC");

$adminTitle = t('adm_announcements');
$adminSub = '';
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . t('adm_announcements');
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'announcements';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="card" id="announcement-new">
  <h2 class="card-title"><?= icon('megaphone') ?><?= e(t('adm_announcement_new')) ?></h2>
  <form method="post" action="<?= e(url(admin_path() . '/announcements')) ?>" enctype="multipart/form-data" autocomplete="off">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="m-title"><?= e(t('title')) ?> <span class="req">*</span></label>
        <input class="input" id="m-title" name="title" required maxlength="190" placeholder="<?= e(t('adm_announcement_title_ph')) ?>">
      </div>
      <div class="field">
        <label for="m-target"><?= e(t('adm_meeting_target')) ?></label>
        <select class="select" id="m-target" name="target" data-meeting-target>
          <option value="all"><?= e(t('adm_meeting_all')) ?></option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>"><?= e($u['full_name']) ?> (<?= e($u['email'] ?? $u['phone'] ?? $u['username'] ?? '') ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field mt-2">
      <label for="m-body"><?= e(t('description')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
      <textarea class="textarea" id="m-body" name="body" maxlength="4000" placeholder="<?= e(t('adm_announcement_body_ph')) ?>"></textarea>
    </div>
    <div class="form-grid">
      <div class="field">
        <label for="m-image"><?= e(t('adm_meeting_image')) ?></label>
        <input class="file-input" id="m-image" type="file" name="image" accept="image/*">
      </div>
      <div class="field">
        <label for="m-date"><?= e(t('adm_meeting_date')) ?></label>
        <input class="input ltr" id="m-date" type="datetime-local" name="scheduled_at">
      </div>
    </div>
    <div class="hint"><?= icon('bolt') ?> <?= e(t('adm_announcement_top_hint')) ?></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('send') ?><?= e(t('adm_meeting_send')) ?></button>
    </div>
  </form>
</div>

<div class="card" id="announcement-list">
  <h2 class="card-title"><?= icon('list') ?><?= e(t('adm_announcement_list')) ?></h2>
  <?php if (!$meetings): ?>
    <p class="muted mb-0"><?= e(t('adm_announcement_none')) ?></p>
  <?php endif; ?>
  <?php foreach ($meetings as $mt): ?>
    <div class="q-card">
      <div class="meeting-card">
        <?php if (!empty($mt['image'])): ?>
          <img class="thumb" src="<?= e(upload_url($mt['image'])) ?>" alt="">
        <?php endif; ?>
        <div class="body">
          <div class="flex wrap between" style="gap:8px;align-items:flex-start">
            <strong style="font-size:15px"><?= e($mt['title']) ?></strong>
            <form method="post" action="<?= e(url(admin_path() . '/announcements/' . (int)$mt['id'] . '/delete')) ?>" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
              <?= csrf_field() ?>
              <button class="btn btn-danger btn-sm" type="submit" title="<?= e(t('delete')) ?>"><?= icon('trash') ?></button>
            </form>
          </div>
          <div class="meeting-target">
            <?= icon('user') ?>
            <?= $mt['user_id'] === null ? e(t('adm_meeting_all')) : e($mt['user_name'] ?? ('#' . $mt['user_id'])) ?>
            &nbsp;·&nbsp;
            <?= icon('clock') ?>
            <?= e(fmt_date($mt['scheduled_at'] ?: $mt['created_at'], true)) ?>
          </div>
          <?php if (!empty($mt['body'])): ?><div class="event-text"><?= e($mt['body']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

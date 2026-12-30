<?php
/**
 * Admin – "جلسات" hub with two sections:
 *   1) Online classes (the former "کلاس آنلاین" page, now the first tab)
 *   2) In-person meetings (title, location, date/time, image, description + attendance)
 * Announcements now live on their own page (/announcements).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');

$tab = (string)get('tab', 'online');
if (!in_array($tab, ['online', 'in_person'], true)) {
    $tab = 'online';
}

if (is_post()) {
    // Legacy target: announcements are handled on their own page now.
    redirect(admin_path() . '/announcements');
}

$inPerson = in_person_meeting_list();

$me = current_user();
$threshold = date('Y-m-d H:i:s', time() - 20);
$rooms = q_all(
    'SELECT r.*, u.full_name AS creator_name, u.role_title AS creator_title,
            (SELECT COUNT(*) FROM online_peers p WHERE p.room_id = r.id AND p.last_seen > ?) AS online_now
     FROM online_rooms r LEFT JOIN users u ON u.id = r.created_by
     ORDER BY (r.status = \'open\') DESC, r.id DESC',
    [$threshold]
);

$adminTitle = t('adm_meetings');
$adminSub = t('meetings_sub');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . t('adm_meetings');
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'meetings';
require HANIEF_ROOT . '/pages/admin/_header.php';

$tabs = [
    'online'        => ['label' => t('meet_tab_online'), 'icon' => 'video'],
    'in_person'     => ['label' => t('meet_tab_in_person'), 'icon' => 'users'],
];
?>
<nav class="tabs-bar" aria-label="<?= e(t('adm_meetings')) ?>">
  <?php foreach ($tabs as $key => $tb): ?>
    <a class="tabs-link <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url(admin_path() . '/meetings')) ?>?tab=<?= e($key) ?>" data-tab="<?= e($key) ?>">
      <?= icon($tb['icon']) ?><span><?= e($tb['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'online'): ?>
  <div class="card">
    <h2 class="card-title"><?= icon('video') ?><?= e(t('adm_class_new')) ?></h2>
    <p class="muted small"><?= icon('shield') ?> <?= e(t('adm_class_secure')) ?></p>
    <form method="post" action="<?= e(url(admin_path() . '/classes')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field">
        <label for="c-title"><?= e(t('title')) ?> <span class="req">*</span></label>
        <input class="input" id="c-title" name="title" required maxlength="190" placeholder="<?= e(t('adm_class_title_ph')) ?>">
      </div>
      <div class="field">
        <label for="c-duration"><?= e('مدت کلاس (دقیقه)') ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="input ltr" id="c-duration" type="number" name="duration_min" min="0" max="1440" step="5" placeholder="مثلاً ۹۰">
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= icon('video') ?><?= e(t('adm_class_create')) ?></button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 class="card-title"><?= icon('calendar') ?><?= e(t('adm_class_list')) ?></h2>
    <?php if (!$rooms): ?>
      <p class="muted mb-0"><?= e(t('adm_class_none')) ?></p>
    <?php endif; ?>
    <?php foreach ($rooms as $r): ?>
      <?php $isOpen = $r['status'] === 'open'; ?>
      <div class="q-card">
        <div class="flex wrap between" style="gap:10px;align-items:flex-start">
          <div>
            <div class="flex" style="gap:8px;align-items:center;flex-wrap:wrap">
              <strong style="font-size:15px"><?= e($r['title']) ?></strong>
              <?php if ($isOpen): ?>
                <span class="badge badge-open"><?= icon('video') ?> <?= e(t('adm_class_open')) ?></span>
                <?php if ((int)$r['online_now'] > 0): ?>
                  <span class="badge badge-admin"><?= e(n((int)$r['online_now'])) ?> <?= e(t('adm_class_online')) ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge badge-expired"><?= e(t('adm_class_ended')) ?></span>
              <?php endif; ?>
            </div>
            <div class="meeting-target">
              <?= icon('user') ?><?= e($r['creator_name'] ?? '') ?>
              <?php if (!empty($r['creator_title'])): ?>· <?= e($r['creator_title']) ?><?php endif; ?>
              &nbsp;·&nbsp; <?= icon('clock') ?><?= e(fmt_date($r['created_at'], true)) ?>
              <?php if ((int)($r['duration_min'] ?? 0) > 0): ?>&nbsp;·&nbsp;<?= e('مدت: ' . n($r['duration_min']) . ' دقیقه') ?><?php endif; ?>
            </div>
          </div>
          <div class="flex wrap" style="gap:7px;align-items:center">
            <?php if ($isOpen): ?>
              <a class="btn btn-primary btn-sm" href="<?= e(url(admin_path() . '/classes/' . (int)$r['id'])) ?>"><?= icon('video') ?><?= e(t('adm_class_enter')) ?></a>
              <form method="post" action="<?= e(url(admin_path() . '/classes/' . (int)$r['id'] . '/end')) ?>" onsubmit="return confirm('<?= e(t('adm_class_end')) ?>؟')">
                <?= csrf_field() ?>
                <button class="btn btn-outline btn-sm" type="submit"><?= icon('x') ?><?= e(t('adm_class_end')) ?></button>
              </form>
            <?php endif; ?>
            <form method="post" action="<?= e(url(admin_path() . '/classes/' . (int)$r['id'] . '/delete')) ?>" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
              <?= csrf_field() ?>
              <button class="btn btn-danger btn-sm" type="submit" title="<?= e(t('adm_class_delete')) ?>"><?= icon('trash') ?></button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'in_person'): ?>
  <div class="card">
    <h2 class="card-title"><?= icon('users') ?><?= e(t('adm_inperson_new')) ?></h2>
    <form method="post" action="<?= e(url(admin_path() . '/meetings/in-person')) ?>" enctype="multipart/form-data" autocomplete="off">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field">
          <label for="ip-title"><?= e(t('title')) ?> <span class="req">*</span></label>
          <input class="input" id="ip-title" name="title" required maxlength="190" placeholder="<?= e(t('adm_inperson_title_ph')) ?>">
        </div>
        <div class="field">
          <label for="ip-loc"><?= e(t('meet_location')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
          <input class="input" id="ip-loc" name="location" maxlength="190" placeholder="<?= e(t('adm_inperson_loc_ph')) ?>">
        </div>
      </div>
      <div class="form-grid mt-2">
        <div class="field">
          <label for="ip-at"><?= e(t('adm_inperson_at')) ?> <span class="req">*</span></label>
          <input class="input ltr" id="ip-at" type="datetime-local" name="meeting_at" required>
        </div>
        <div class="field">
          <label for="ip-duration"><?= e('مدت جلسه (دقیقه)') ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
          <input class="input ltr" id="ip-duration" type="number" name="duration_min" min="0" max="1440" step="5" placeholder="مثلاً ۹۰">
        </div>
      </div>
      <div class="field mt-2">
        <label for="ip-image"><?= e(t('adm_meeting_image')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="file-input" id="ip-image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
      </div>
      <div class="field mt-2">
        <label for="ip-desc"><?= e(t('description')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <textarea class="textarea" id="ip-desc" name="description" rows="3" maxlength="4000" placeholder="<?= e(t('adm_inperson_desc_ph')) ?>"></textarea>
      </div>
      <div class="hint"><?= icon('megaphone') ?> <?= e(t('adm_inperson_notify_hint')) ?></div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= icon('calendar') ?><?= e(t('adm_inperson_save')) ?></button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 class="card-title"><?= icon('calendar') ?><?= e(t('adm_inperson_list')) ?></h2>
    <?php if (!$inPerson): ?>
      <p class="muted mb-0"><?= e(t('adm_inperson_none')) ?></p>
    <?php endif; ?>
    <?php foreach ($inPerson as $mt): ?>
      <div class="q-card">
        <div class="meeting-card">
          <?php if (!empty($mt['image'])): ?>
            <img class="thumb" src="<?= e(upload_url($mt['image'])) ?>" alt="">
          <?php endif; ?>
          <div class="body">
            <div class="flex wrap between" style="gap:8px;align-items:flex-start">
              <strong style="font-size:15px"><?= e($mt['title']) ?></strong>
              <div class="flex wrap" style="gap:6px;align-items:center">
                <a class="btn btn-primary btn-sm" href="<?= e(url(admin_path() . '/meetings/in-person/' . (int)$mt['id'])) ?>"><?= icon('users') ?><?= e(t('att_list')) ?></a>
                <form method="post" action="<?= e(url(admin_path() . '/meetings/in-person/' . (int)$mt['id'] . '/delete')) ?>" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
                  <?= csrf_field() ?>
                  <button class="btn btn-danger btn-sm" type="submit" title="<?= e(t('delete')) ?>"><?= icon('trash') ?></button>
                </form>
              </div>
            </div>
            <div class="meeting-target">
              <?= icon('clock') ?><?= e(fmt_date($mt['meeting_at'], true)) ?>
              <?php if ((int)($mt['duration_min'] ?? 0) > 0): ?>&nbsp;·&nbsp;<?= e('مدت: ' . n($mt['duration_min']) . ' دقیقه') ?><?php endif; ?>
              <?php if (!empty($mt['location'])): ?>
                &nbsp;·&nbsp; <?= icon('pin') ?><?= e($mt['location']) ?>
              <?php endif; ?>
              &nbsp;·&nbsp; <?= icon('user') ?><?= e($mt['creator_name'] ?? '') ?>
            </div>
            <div class="flex wrap" style="gap:6px;margin-bottom:6px">
              <span class="badge badge-approved"><?= e(t('att_present')) ?>: <?= e(n((int)$mt['present_count'])) ?></span>
              <span class="badge badge-rejected"><?= e(t('att_absent')) ?>: <?= e(n((int)$mt['absent_count'])) ?></span>
            </div>
            <?php if (!empty($mt['description'])): ?><div class="event-text"><?= e($mt['description']) ?></div><?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

<?php endif; ?>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

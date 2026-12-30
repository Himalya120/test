<?php
/**
 * Admin – in-person meeting detail + attendance list ("لیست").
 * Every admin is listed with photo, name and role/title; attendance is toggled
 * with blue (present) / red (absent) buttons and saved in one go.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');

$mid = (int)($params[0] ?? 0);
$meeting = in_person_meeting_get($mid);
if (!$meeting) {
    render_error_page(404);
}
$rows = in_person_meeting_admin_rows($mid);
$creator = $meeting['created_by'] ? find_user((int)$meeting['created_by']) : null;

$adminTitle = t('inperson_detail');
$adminSub = (string)$meeting['title'];
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . $meeting['title'];
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'meetings';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="mb-2 flex wrap" style="gap:8px;align-items:center">
  <a class="btn btn-outline btn-sm" href="<?= e(url(admin_path() . '/meetings')) ?>?tab=in_person"><?= icon('arrow') ?><?= e(t('inperson_back')) ?></a>
</div>

<div class="card">
  <div class="meeting-card inperson-hero">
    <?php if (!empty($meeting['image'])): ?>
      <img class="thumb" src="<?= e(upload_url($meeting['image'])) ?>" alt="">
    <?php endif; ?>
    <div class="body">
      <h2 class="card-title" style="margin-bottom:8px"><?= icon('calendar') ?><?= e($meeting['title']) ?></h2>
      <div class="meeting-target">
        <?= icon('clock') ?><?= e(fmt_date($meeting['meeting_at'], true)) ?>
        <?php if ((int)($meeting['duration_min'] ?? 0) > 0): ?>&nbsp;·&nbsp;<?= e('مدت: ' . n($meeting['duration_min']) . ' دقیقه') ?><?php endif; ?>
        <?php if (!empty($meeting['location'])): ?>
          &nbsp;·&nbsp; <?= icon('pin') ?><?= e(t('meet_location')) ?>: <?= e($meeting['location']) ?>
        <?php endif; ?>
        &nbsp;·&nbsp; <?= icon('user') ?><?= e($meeting['creator_name'] ?? '') ?>
        <?php if (!empty($meeting['creator_title'])): ?>· <?= e($meeting['creator_title']) ?><?php endif; ?>
      </div>
      <?php if (!empty($meeting['description'])): ?>
        <div class="event-text" style="margin-top:8px"><?= e($meeting['description']) ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card">
  <h2 class="card-title"><?= icon('users') ?><?= e(t('att_title')) ?></h2>
  <p class="muted small" style="margin-top:-6px"><?= e(t('att_sub')) ?></p>
  <form method="post" action="<?= e(url(admin_path() . '/meetings/in-person/' . $mid . '/attendance')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="att-list">
      <?php foreach ($rows as $a): ?>
        <?php
          $aid = (int)$a['id'];
          $status = (string)($a['attendance_status'] ?? 'present');
          if (!in_array($status, ['present', 'absent'], true)) {
              $status = 'present';
          }
        ?>
        <div class="att-row" data-att-admin="<?= $aid ?>">
          <div class="att-person">
            <?= avatar_html($a, 'md') ?>
            <div class="att-person-info">
              <div class="att-name">
                <?= e($a['full_name']) ?>
                <?php if ((int)$a['id'] === (int)current_user()['id']): ?><span class="badge badge-admin"><?= e(t('adm_you')) ?></span><?php endif; ?>
              </div>
              <div class="att-role">
                <?php if ($a['role'] === 'super'): ?><span class="badge badge-admin"><?= e(t('adm_admin_super')) ?></span><?php endif; ?>
                <span><?= e(admin_role_label($a)) ?></span>
              </div>
            </div>
          </div>
          <div class="att-toggle" role="radiogroup" aria-label="<?= e($a['full_name']) ?>">
            <label class="att-pill att-present <?= $status === 'present' ? 'is-on' : '' ?>">
              <input type="radio" name="status[<?= $aid ?>]" value="present" <?= $status === 'present' ? 'checked' : '' ?>>
              <span><?= icon('check') ?><?= e(t('att_present')) ?></span>
            </label>
            <label class="att-pill att-absent <?= $status === 'absent' ? 'is-on' : '' ?>">
              <input type="radio" name="status[<?= $aid ?>]" value="absent" <?= $status === 'absent' ? 'checked' : '' ?>>
              <span><?= icon('x') ?><?= e(t('att_absent')) ?></span>
            </label>
          </div>
          <label class="att-minutes" title="ساعات حضور">
            <span><?= icon('clock') ?></span>
            <input type="number" name="minutes[<?= $aid ?>]" value="<?= (int)($a['attendance_minutes'] ?? 0) ?>" min="0" max="1440" step="5" aria-label="دقائق حضور <?= e($a['full_name']) ?>">
            <small>دقیقه</small>
          </label>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= e(t('att_save')) ?></button>
    </div>
  </form>
  <div class="hint"><?= icon('bolt') ?> <?= e(t('att_absence_hint')) ?></div>
</div>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

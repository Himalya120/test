<?php
/**
 * Admin – ceremonies (مراسم) list + create (title, description, cover image, date).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('tournaments');

if (is_post()) {
    require_csrf();
    $title = post('title');
    $description = post('description');
    $eventDate = trim(post('event_date'));
    if ($eventDate !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $eventDate)) {
        $eventDate = '';
    }
    if ($title === '') {
        flash_set('error', t('err_required'));
        redirect(admin_path() . '/tournaments');
    }
    $imagePath = null;
    $up = upload_file('image', ['jpg', 'jpeg', 'png', 'webp'], 12);
    if ($up['ok']) {
        $imagePath = $up['path'];
    } elseif ($up['error'] !== 'no_file') {
        flash_set('error', upload_error_message($up['error']));
        redirect(admin_path() . '/tournaments');
    }
    $tid = db_insert('tournaments', [
        'title' => mb_substr($title, 0, 190),
        'description' => $description !== '' ? mb_substr($description, 0, 3000) : null,
        'image' => $imagePath,
        'event_date' => $eventDate !== '' ? $eventDate : null,
        'status' => 'open',
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    flash_set('success', t('adm_saved'));
    redirect(admin_path() . '/tournaments/' . $tid);
}

$tournaments = q_all(
    "SELECT t.*,
            (SELECT COUNT(*) FROM tournament_questions q WHERE q.tournament_id = t.id) AS q_count,
            (SELECT COUNT(*) FROM tournament_entries e WHERE e.tournament_id = t.id) AS e_count,
            (SELECT COUNT(*) FROM tournament_entries e WHERE e.tournament_id = t.id AND e.status = 'pending') AS p_count
     FROM tournaments t ORDER BY t.id DESC"
);

$adminTitle = 'مراسم‌ها';
$adminSub = t('tournaments_sub');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . $adminTitle;
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'tournaments';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="card">
  <h2 class="card-title"><?= icon('plus') ?><?= e(t('adm_new_tournament')) ?></h2>
  <form method="post" action="<?= e(url(admin_path() . '/tournaments')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="t-title"><?= e(t('title')) ?> <span class="req">*</span></label>
        <input class="input" id="t-title" name="title" required maxlength="190" placeholder="<?= e(t('adm_tournament_title_ph')) ?>">
      </div>
      <div class="field">
        <label for="t-date">تاریخ برگزاری <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="input" id="t-date" name="event_date" type="date" dir="ltr">
      </div>
    </div>
    <div class="field">
      <label for="t-desc"><?= e(t('description')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
      <textarea class="textarea" id="t-desc" name="description" maxlength="3000" rows="3" placeholder="<?= e(t('adm_tournament_desc_ph')) ?>"></textarea>
    </div>
    <div class="field">
      <label for="t-image">تصویر نمونهٔ مراسم <span class="opt">(<?= e(t('optional')) ?>)</span></label>
      <input class="file-input" id="t-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
      <div class="hint">این تصویر روی کارت و صفحهٔ مراسم نمایش داده می‌شود.</div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('trophy') ?><?= e(t('adm_tournament_create')) ?></button>
    </div>
  </form>
</div>

<div class="card">
  <h2 class="card-title"><?= icon('trophy') ?><?= e(t('adm_tournaments')) ?></h2>
  <?php if (!$tournaments): ?>
    <p class="muted mb-0"><?= e(t('tournaments_empty')) ?></p>
  <?php else: ?>
    <div class="p-list ceremony-admin-list">
      <?php foreach ($tournaments as $t): ?>
        <?php $tTitle = (string)$t['title']; ?>
        <div class="p-item ceremony-admin-item">
          <?php if (!empty($t['image'])): ?>
            <span class="ceremony-cover"><img src="<?= e(upload_url($t['image'])) ?>" alt=""></span>
          <?php else: ?>
            <span class="ceremony-cover ceremony-cover--ph"><svg><use href="#i-trophy"/></svg></span>
          <?php endif; ?>
          <div class="p-item-main">
            <b><?= e($tTitle) ?></b>
            <small>
              <?php if (!empty($t['event_date'])): ?><?= icon('calendar') ?> <?= e(fmt_date($t['event_date'], false)) ?> · <?php endif; ?>
              <?= e(n($t['q_count'])) ?> سوال · <?= e(n($t['e_count'])) ?> ثبت‌نام
              <?php if ((int)$t['p_count'] > 0): ?> · <span class="p-tag p-tag--open"><?= e(n($t['p_count'])) ?> در انتظار</span><?php endif; ?>
            </small>
            <small>
              <?php if ($t['status'] === 'open'): ?>
                <span class="p-tag p-tag--ok">ثبت‌نام باز</span>
              <?php else: ?>
                <span class="p-tag">ثبت‌نام بسته</span>
              <?php endif; ?>
            </small>
          </div>
          <div class="p-item-actions">
            <a class="btn btn--primary btn--sm" href="<?= e(url(admin_path() . '/tournaments/' . (int)$t['id'])) ?>"><?= icon('edit') ?>سوالات و مدیریت</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

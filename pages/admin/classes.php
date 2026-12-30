<?php
/**
 * Admin – online class meetings (team / admins only).
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('meetings');

if (is_post()) {
    require_csrf();
    $title = trim((string)post('title'));
    if ($title === '') {
        flash_set('error', t('err_required'));
        redirect(admin_path() . '/classes');
    }
    $me = current_user();
    $rid = db_insert('online_rooms', [
        'title' => mb_substr($title, 0, 190),
        'created_by' => (int)$me['id'],
        'status' => 'open',
        'duration_min' => max(0, min(1440, (int)post('duration_min'))),
        'created_at' => date('Y-m-d H:i:s'),
        'ended_at' => null,
    ]);
    flash_set('success', t('adm_class_created'));
    redirect(admin_path() . '/classes/' . $rid);
}

$me = current_user();
$threshold = date('Y-m-d H:i:s', time() - 20);
$rooms = q_all(
    'SELECT r.*, u.full_name AS creator_name, u.role_title AS creator_title,
            (SELECT COUNT(*) FROM online_peers p WHERE p.room_id = r.id AND p.last_seen > ?) AS online_now
     FROM online_rooms r LEFT JOIN users u ON u.id = r.created_by
     ORDER BY (r.status = \'open\') DESC, r.id DESC',
    [$threshold]
);

$adminTitle = t('adm_class');
$adminSub = t('adm_class_sub');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . t('adm_class');
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'meetings';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="mb-2">
  <a class="btn btn-outline btn-sm" href="<?= e(url(admin_path() . '/meetings?tab=online')) ?>"><?= icon('arrow') ?><?= e(t('adm_meetings')) ?></a>
</div>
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

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

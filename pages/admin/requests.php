<?php
/**
 * Admin – user requests (skills/interests): approve with a responsibility or reject.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('requests');

$requests = q_all(
    "SELECT r.*, u.email, u.phone, u.username
     FROM requests r LEFT JOIN users u ON u.id = r.user_id
     ORDER BY (r.status = 'pending') DESC, r.id DESC"
);

$adminTitle = t('adm_requests');
$adminSub = t('requests_sub');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . t('adm_requests');
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'requests';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<?php if (!$requests): ?>
  <div class="empty"><div class="empty-icon">📋</div><?= e(t('adm_requests_none')) ?></div>
<?php endif; ?>

<?php foreach ($requests as $r): ?>
  <div class="ticket-card">
    <div class="ticket-meta">
      <?= avatar_html(['id' => (int)$r['user_id'], 'full_name' => $r['name'], 'avatar' => null], 'sm') ?>
      <strong style="color:var(--ink)"><?= e($r['name']) ?></strong>
      <span class="ltr"><?= e($r['email'] ?? $r['phone'] ?? $r['username'] ?? '') ?></span>
      <span class="flex" style="gap:5px"><?= icon('clock') ?><?= e(fmt_date($r['created_at'], true)) ?></span>
      <?php if ($r['status'] === 'approved'): ?>
        <span class="badge badge-approved"><?= e(t('approved')) ?></span>
      <?php elseif ($r['status'] === 'rejected'): ?>
        <span class="badge badge-rejected"><?= e(t('rejected')) ?></span>
      <?php else: ?>
        <span class="badge badge-pending"><?= e(t('pending')) ?></span>
      <?php endif; ?>
    </div>

    <div class="answer-list" style="margin-bottom:12px">
      <div class="answer-item">
        <div class="answer-q"><?= e(t('requests_skills')) ?></div>
        <div class="answer-a"><?= $r['skills'] !== '' && $r['skills'] !== null ? nl2br(e($r['skills'])) : '<span class="muted">—</span>' ?></div>
      </div>
      <div class="answer-item">
        <div class="answer-q"><?= e(t('requests_interests')) ?></div>
        <div class="answer-a"><?= $r['interests'] !== '' && $r['interests'] !== null ? nl2br(e($r['interests'])) : '<span class="muted">—</span>' ?></div>
      </div>
    </div>

    <?php if ($r['status'] === 'approved' && !empty($r['responsibility'])): ?>
      <div class="ticket-reply" style="margin-bottom:10px">
        <span class="who"><?= e(t('adm_responsibility')) ?></span>
        <?= e($r['responsibility']) ?>
      </div>
    <?php endif; ?>

    <div class="flex wrap" style="gap:10px;align-items:flex-end">
      <form method="post" action="<?= e(url(admin_path() . '/requests/' . (int)$r['id'] . '/approve')) ?>" class="flex wrap grow" style="gap:8px;align-items:flex-end">
        <?= csrf_field() ?>
        <div class="field grow" style="margin-bottom:0;min-width:220px">
          <label for="resp_<?= (int)$r['id'] ?>"><?= e(t('adm_responsibility')) ?></label>
          <input class="input" id="resp_<?= (int)$r['id'] ?>" name="responsibility" required maxlength="190" value="<?= e($r['responsibility'] ?? '') ?>" placeholder="<?= e(t('adm_responsibility_ph')) ?>">
        </div>
        <button class="btn btn-green btn-sm" type="submit"><?= icon('check') ?><?= e(t('adm_request_approve')) ?></button>
      </form>
      <?php if ($r['status'] !== 'rejected'): ?>
        <form method="post" action="<?= e(url(admin_path() . '/requests/' . (int)$r['id'] . '/reject')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-danger btn-sm" type="submit"><?= icon('x') ?><?= e(t('adm_request_reject')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

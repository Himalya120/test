<?php
/**
 * Admin – support tickets list + reply forms.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('support');

$tickets = q_all("SELECT t.*, a.full_name AS replied_name FROM support_tickets t LEFT JOIN users a ON a.id = t.replied_by ORDER BY (t.status = 'open') DESC, t.id DESC");

$adminTitle = t('adm_support');
$adminSub = t('support_sub');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . t('adm_support');
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'support';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="card" style="background:#eef5ff;border-color:#c7d9fb;color:#1d3f8f;font-size:13px">
  <?= icon('support') ?> جواب شما همان لحظه داخل کادر شناور پشتیبانی در سایت به کاربر نمایش داده می‌شود و کنار دکمهٔ پشتیبانی نشانگر «جواب مشکلت اومده» ظاهر می‌شود. (ارسال پیامک/ایمیل فعلاً غیرفعال است.)
</div>

<?php if (!$tickets): ?>
  <div class="empty"><div class="empty-icon">💬</div><?= e(t('adm_tickets_none')) ?></div>
<?php endif; ?>

<?php foreach ($tickets as $tk): ?>
  <div class="ticket-card">
    <div class="ticket-meta">
      <span class="flex" style="gap:6px"><?= icon('user') ?><strong style="color:var(--ink)"><?= e($tk['name']) ?></strong></span>
      <?php if (!empty($tk['contact'])): ?>
        <span class="flex" style="gap:5px"><?= icon('lock') ?><span class="ltr"><?= e($tk['contact']) ?></span></span>
      <?php endif; ?>
      <?php if (!empty($tk['email'])): ?>
        <span class="flex" style="gap:5px"><?= icon('mail') ?><span class="ltr"><?= e($tk['email']) ?></span></span>
      <?php endif; ?>
      <span class="flex" style="gap:5px"><?= icon('clock') ?><?= e(fmt_date($tk['created_at'], true)) ?></span>
      <?php if ($tk['status'] === 'open'): ?>
        <span class="badge badge-pending"><?= e(t('adm_ticket_open')) ?></span>
      <?php else: ?>
        <span class="badge badge-approved"><?= e(t('adm_ticket_answered')) ?></span>
      <?php endif; ?>
      <span class="muted small">#<?= e(n($tk['id'])) ?></span>
    </div>

    <div class="ticket-body"><?= e($tk['body']) ?></div>
    <?php if (!empty($tk['attachment'])): ?>
      <p style="margin:8px 0 0"><a class="btn btn-outline btn-sm" href="<?= e(upload_url($tk['attachment'])) ?>" target="_blank" rel="noopener"><?= icon('paperclip') ?>مشاهدهٔ فایل پیوست</a></p>
    <?php endif; ?>

    <?php if (!empty($tk['reply'])): ?>
      <div class="ticket-reply">
        <span class="who"><?= icon('send') ?> <?= e(t('adm_ticket_reply')) ?> — <?= e($tk['replied_name'] ?? '') ?> — <?= e(fmt_date($tk['replied_at'], true)) ?></span>
        <?= e($tk['reply']) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url(admin_path() . '/support/' . (int)$tk['id'] . '/reply')) ?>">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:10px">
        <label for="reply_<?= (int)$tk['id'] ?>"><?= e(t('adm_ticket_reply')) ?><?= !empty($tk['reply']) ? ' (' . e(t('edit')) . ')' : '' ?></label>
        <textarea class="textarea" id="reply_<?= (int)$tk['id'] ?>" name="reply" required maxlength="4000" style="min-height:80px"><?= e($tk['reply'] ?? '') ?></textarea>
      </div>
      <button class="btn btn-primary btn-sm" type="submit"><?= icon('send') ?><?= e(t('adm_ticket_reply_btn')) ?></button>
    </form>
  </div>
<?php endforeach; ?>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

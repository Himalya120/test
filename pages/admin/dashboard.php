<?php
/**
 * Admin panel – dashboard (approved concept design, backed by MySQL).
 */
defined('HANIEF_ROOT') || exit;
require_admin();

$me = current_user();
$adminTitle = 'داشبورد';
$adminSub = 'یک نگاه کلی به پاتوق حنیف؛ کارهای باز و میان‌بُرها';
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . $adminTitle;
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'dashboard';
require HANIEF_ROOT . '/pages/admin/_header.php';

$usersCount = (int)q_val("SELECT COUNT(*) FROM users WHERE role = 'user'");
$eventsCount = (int)q_val('SELECT COUNT(*) FROM events');
$cerCount = (int)q_val('SELECT COUNT(*) FROM tournaments');
$openTicketsCount = (int)q_val("SELECT COUNT(*) FROM support_tickets WHERE status = 'open'");

$openTickets = can('support') ? q_all("SELECT * FROM support_tickets WHERE status = 'open' ORDER BY id DESC LIMIT 4") : [];
$pendingReqs = can('requests') ? q_all("SELECT * FROM requests WHERE status = 'pending' ORDER BY id DESC LIMIT 4") : [];
$supers = q_all("SELECT * FROM users WHERE role = 'super' ORDER BY id ASC");

$firstName = explode(' ', trim((string)$me['full_name']))[0] ?: 'رفیق';
$roleTitle = trim((string)($me['role_title'] ?? ''));
$adminBase = url(admin_path());
?>
<div class="p-hero">
  <div class="p-hero-copy">
    <span class="hero-kicker"><i class="dot"></i> پنل مدیریت حنیف<?= $roleTitle !== '' ? ' · ' . e($roleTitle) : '' ?></span>
    <h2>سلام <?= e($firstName) ?> عزیز؛ پاتوق زیر نظر توئه.</h2>
    <p>از اینجا لحظه‌ها، مراسم‌ها، پشتیبانی، درخواست‌ها و کاربران را مدیریت کن. هر تغییری بدهی همان لحظه در صفحهٔ خانه دیده می‌شود.</p>
  </div>
  <div class="p-hero-actions">
    <?php if (can('events')): ?>
      <a class="btn btn--light btn--sm" href="<?= e($adminBase . '/events') ?>"><svg><use href="#i-plus"/></svg>ثبت لحظهٔ تازه</a>
    <?php endif; ?>
    <?php if (can('tournaments')): ?>
      <a class="btn btn--ghost btn--sm" href="<?= e($adminBase . '/ceremonies') ?>"><svg><use href="#i-trophy"/></svg>مراسم‌ها</a>
    <?php endif; ?>
  </div>
</div>

<div class="p-stats">
  <div class="p-stat"><span class="ico3d "><svg><use href="#i-users"/></svg></span><div><b><?= e(n($usersCount)) ?></b><small>کاربران عضو</small></div></div>
  <div class="p-stat"><span class="ico3d ico3d--cyan"><svg><use href="#i-star8"/></svg></span><div><b><?= e(n($eventsCount)) ?></b><small>لحظه‌های ثبت‌شده</small></div></div>
  <div class="p-stat"><span class="ico3d ico3d--indigo"><svg><use href="#i-trophy"/></svg></span><div><b><?= e(n($cerCount)) ?></b><small>مراسم‌ها</small></div></div>
  <div class="p-stat"><span class="ico3d "><svg><use href="#i-ticket"/></svg></span><div><b><?= e(n($openTicketsCount)) ?></b><small>تیکت‌های در انتظار پاسخ</small></div></div>
</div>

<?php if (can('support') || can('requests')): ?>
<div class="p-grid2">
  <?php if (can('support')): ?>
  <div class="p-card">
    <div class="p-card-head"><h2><svg><use href="#i-ticket"/></svg>تیکت‌های پشتیبانی در انتظار</h2><a class="btn btn--outline btn--sm" href="<?= e($adminBase . '/support') ?>">همهٔ تیکت‌ها</a></div>
    <?php if ($openTickets): ?>
      <div class="p-list">
        <?php foreach ($openTickets as $t): ?>
          <?php $msgTxt = trim((string)$t['body']); $shortMsg = mb_strlen($msgTxt, 'UTF-8') > 80 ? mb_substr($msgTxt, 0, 80, 'UTF-8') . '…' : $msgTxt; ?>
          <div class="p-item">
            <span class="ico3d ico3d--sm"><svg><use href="#i-ticket"/></svg></span>
            <div class="p-item-main"><b><?= e($t['name']) ?></b><small><?= e($shortMsg) ?></small></div>
            <div class="p-item-actions"><a class="btn btn--primary btn--sm" href="<?= e($adminBase . '/support') ?>">پاسخ</a></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="p-empty"><span class="ico3d ico3d--indigo"><svg><use href="#i-ticket"/></svg></span><b>تیکتِ در انتظاری نیست.</b><p>هر پیامی که از ویجت پشتیبانی سایت یا پنل کاربری بیاید همین‌جا نشان داده می‌شود.</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (can('requests')): ?>
  <div class="p-card">
    <div class="p-card-head"><h2><svg><use href="#i-doc"/></svg>درخواست‌های در انتظار</h2><a class="btn btn--outline btn--sm" href="<?= e($adminBase . '/requests') ?>">همهٔ درخواست‌ها</a></div>
    <?php if ($pendingReqs): ?>
      <div class="p-list">
        <?php foreach ($pendingReqs as $r): ?>
          <?php
          $rTitle = trim((string)($r['skills'] ?: $r['interests'] ?: ''));
          if ($rTitle === '') $rTitle = 'درخواست عضویت / همکاری';
          $rSub = (string)$r['name'];
          if (!empty($r['responsibility'])) $rSub .= ' · ' . $r['responsibility'];
          ?>
          <div class="p-item">
            <span class="ico3d ico3d--sm ico3d--indigo"><svg><use href="#i-doc"/></svg></span>
            <div class="p-item-main"><b><?= e($rTitle) ?></b><small><?= e($rSub) ?></small></div>
            <div class="p-item-actions"><a class="btn btn--primary btn--sm" href="<?= e($adminBase . '/requests') ?>">بررسی</a></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="p-empty"><span class="ico3d ico3d--indigo"><svg><use href="#i-doc"/></svg></span><b>درخواستِ در انتظاری نیست.</b><p>درخواست‌های تازهٔ کاربران از پنل کاربری همین‌جا می‌آید.</p></div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="p-card">
  <div class="p-card-head"><h2><svg><use href="#i-shield"/></svg>سوپر ادمین‌های اصلی</h2><small>نام و مشخصات این دو حساب ثابت است</small></div>
  <div class="adm-grid">
    <?php foreach ($supers as $si => $s): ?>
      <?php $sTitle = admin_role_label($s); ?>
      <div class="adm-card">
        <span class="adm-ava"><?php if (!empty($s['avatar'])): ?><img src="<?= e(upload_url($s['avatar'])) ?>" alt=""><?php else: ?><?= e(mb_substr(trim((string)$s['full_name']), 0, 1, 'UTF-8') ?: 'ح') ?><?php endif; ?></span>
        <div class="adm-info">
          <b><?= e($s['full_name']) ?></b>
          <?php if ($sTitle !== ''): ?><span class="adm-title"><?= e($sTitle) ?></span><?php endif; ?>
          <span class="adm-user"><svg><use href="#i-user"/></svg>@<?= e($s['username'] ?? '') ?><?php if (!empty($s['email'])): ?> · <?= e($s['email']) ?><?php endif; ?></span>
          <span class="adm-lock"><svg><use href="#i-lock"/></svg>سوپر ادمین <?= $si === 0 ? 'اصلی اول' : 'اصلی دوم' ?> · ثابت و غیرقابل‌تغییر</span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

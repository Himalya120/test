<?php
/**
 * Admin panel – users list (approved concept design, backed by MySQL).
 * Only role='user' accounts; no search/filter/pagination/suspend.
 * Each row has a compact popover (not <details>) to assign / clear «سمت».
 */
defined('HANIEF_ROOT') || exit;
require_admin();

$me = current_user();
$adminTitle = 'کاربران';
$adminSub = 'کاربرانی که در حنیف حساب ساخته‌اند.';
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . $adminTitle;
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'users';
require HANIEF_ROOT . '/pages/admin/_header.php';

$users = q_all("SELECT * FROM users WHERE role = 'user' ORDER BY id DESC");
?>
<div class="p-card">
  <div class="p-card-head">
    <h2><svg class="ico"><use href="#i-users"/></svg>کاربران حنیف</h2>
    <small><?= e(n(count($users))) ?> نفر</small>
  </div>
  <div class="p-note" style="margin-bottom:12px">
    رمز عبور کاربران به صورت هش‌شده و امن ذخیره می‌شود و قابل مشاهده نیست. سمت یا توضیح سازمانی هر عضو را می‌توانید از بخش تعیین سمت وارد کنید.
  </div>
  <?php if ($users): ?>
    <div class="p-list">
      <?php foreach ($users as $u): ?>
        <?php
        $uName = trim((string)$u['full_name']) ?: (string)$u['username'];
        $uTitle = trim((string)($u['role_title'] ?? ''));
        $handleBits = ['@' . (string)($u['username'] ?? '')];
        if (!empty($u['phone'])) { $handleBits[] = (string)$u['phone']; }
        if (!empty($u['email'])) { $handleBits[] = (string)$u['email']; }
        $metaLine = implode(' · ', $handleBits);
        $schoolLine = !empty($u['school']) ? (string)$u['school'] : '—';
        $joinedLine = !empty($u['created_at']) ? fmt_date($u['created_at']) : '—';
        ?>
        <div class="p-item p-item--wrap p-item--user">
          <span class="p-user-ava p-user-ava--42"><?php if (!empty($u['avatar'])): ?><img src="<?= e(upload_url($u['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($uName)) ?><?php endif; ?></span>
          <div class="p-item-main">
            <b><?= e($uName) ?><?php if ($uTitle !== ''): ?> <span class="p-tag p-tag--blue user-role-badge"><?= e($uTitle) ?></span><?php endif; ?> <span class="p-tag p-tag--ok">عضو</span></b>
            <small dir="ltr" style="display:block;text-align:right"><?= e($metaLine) ?></small>
            <small><?= e($schoolLine) ?> · عضویت: <?= e($joinedLine) ?></small>
          </div>
          <div class="p-item-actions">
            <div class="ut-wrap">
              <button type="button" class="btn btn--sm btn--outline" data-utoggle="<?= (int)$u['id'] ?>" aria-expanded="false" title="<?= $uTitle !== '' ? 'سمت فعلی: ' . e($uTitle) : 'تعیین سمت' ?>">تعیین سمت</button>
              <div class="ut-pop" id="utpop-<?= (int)$u['id'] ?>" hidden>
                <form method="post" action="<?= e(url(admin_path() . '/users/' . (int)$u['id'] . '/title')) ?>">
                  <?= csrf_field() ?>
                  <label for="utitle-<?= (int)$u['id'] ?>">سمت یا عنوان عضو</label>
                  <input id="utitle-<?= (int)$u['id'] ?>" type="text" name="title" maxlength="120" value="<?= e($uTitle) ?>" placeholder="مثلاً عضو تیم رسانه">
                  <p class="user-title-note">خالی بگذار تا سمت برداشته شود.</p>
                  <div class="ut-pop-actions">
                    <button type="submit" class="btn btn--primary btn--sm">ذخیره</button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="p-empty"><span class="ico3d ico3d--indigo"><svg><use href="#i-users"/></svg></span><b>هنوز کاربری ثبت‌نام نکرده.</b><p>به‌محض اینکه کسی از صفحهٔ ثبت‌نام حساب بسازد، همین‌جا نمایش داده می‌شود.</p></div>
  <?php endif; ?>
</div>

<script>
(function () {
  function closeAll(except) {
    document.querySelectorAll('.ut-pop').forEach(function (p) {
      if (p === except) return;
      p.hidden = true;
      var b = document.querySelector('[data-utoggle="' + p.id.replace('utpop-', '') + '"]');
      if (b) b.setAttribute('aria-expanded', 'false');
    });
  }
  document.querySelectorAll('[data-utoggle]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var id = btn.getAttribute('data-utoggle');
      var pop = document.getElementById('utpop-' + id);
      if (!pop) return;
      var willOpen = pop.hidden;
      closeAll(pop);
      pop.hidden = !willOpen;
      btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      if (willOpen) {
        var inp = document.getElementById('utitle-' + id);
        if (inp) setTimeout(function () { try { inp.focus(); } catch (er) {} }, 30);
      }
    });
  });
  document.addEventListener('click', function (e) {
    if (e.target && e.target.closest && e.target.closest('.ut-pop')) return;
    closeAll(null);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAll(null);
  });
})();
</script>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

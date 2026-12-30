<?php
/**
 * Public layout footer — approved concept design (footer + support widget).
 */
defined('HANIEF_ROOT') || exit;
$footUser = current_user();
$footRoute = current_route();
$footIsJoin = in_array($footRoute, ['register', 'login'], true);
$footInAdmin = ($footRoute === admin_path() || str_starts_with($footRoute, admin_path() . '/'));
$footIsPanel = $footInAdmin || $footRoute === 'panel' || str_starts_with($footRoute, 'panel/');
$footHome = url('');
?>
<?php if (!$footIsPanel && $footRoute !== '' && empty($mainClosedByPage)): ?></main><?php endif; ?>
<?php if (!$footIsJoin && !$footIsPanel): ?>
<footer class="footer">
  <div class="wrap footer-in">
    <a class="brand" href="<?= e($footHome) ?>#top" aria-label="حنیف">
      <img class="brand-mark" src="<?= e(asset('img/logo.jpg')) ?>" alt="" width="64" height="64">
      <span class="brand-text"><span class="brand-name">حنیف</span><span class="brand-latin">hanief</span></span>
    </a>
    <nav class="footer-nav" aria-label="پیوندهای پایین صفحه">
      <a href="<?= e($footHome) ?>#moments">لحظه‌ها</a>
      <a href="<?= e($footHome) ?>#talk">گفت‌وگو</a>
      <a href="<?= e($footHome) ?>#strip">دورهمی</a>
      <a href="<?= e($footHome) ?>#about">دربارهٔ ما</a>
    </nav>
    <div class="footer-note">
      <p>خودمونی‌ترین پاتوق دانش‌آموزی و دانشجویی</p>
      <small>پایهٔ سفید و آبی، با تنوع آبی‌ها در بخش‌ها · هر پنجشنبه از ساعت ۱۸، مسجد محمودیه</small>
      <div class="footer-bottom">
        <span class="footer-copy">© مجموعه حنیف — ساخته‌شده برای رفاقت و لحظه‌های خوب</span>
        <a class="footer-eitaa" href="https://eitaa.com/hanief_ir" target="_blank" rel="noopener noreferrer"><svg><use href="#i-send"/></svg>کانال ایتای حنیف</a>
      </div>
    </div>
  </div>
  <?php if (!$footInAdmin): ?>
    <a class="admin-trap" href="<?= e(is_admin($footUser) ? url(admin_path()) : url('login') . '?booth=1') ?>" tabindex="-1" aria-hidden="true" rel="nofollow"></a>
  <?php endif; ?>
</footer>
<?php endif; ?>

<?php if (!$footIsJoin && !$footIsPanel): ?>
<div class="support" id="support">
  <div class="support-teaser" id="supportTeaser" role="status">
    <span>اگر به کمک احتیاج دارید ما هستیم</span>
    <button type="button" class="support-teaser-x" id="supportTeaserX" aria-label="بستن پیام">✕</button>
  </div>
  <div class="support-reply-note" id="supportReplyNote" role="status" hidden>
    <button type="button" class="support-reply-note-btn" id="supportReplyNoteBtn">جواب مشکلت اومده</button>
    <button type="button" class="support-reply-note-x" id="supportReplyNoteX" aria-label="بستن نشانگر">✕</button>
  </div>
  <button class="support-fab" id="supportFab" type="button" aria-label="گفت‌وگو با پشتیبانی" aria-expanded="false" aria-controls="supportPanel">
    <img src="<?= e(asset('img/support-icon.png')) ?>" alt="" width="46" height="48">
    <span class="support-fab-dot" id="supportFabDot" hidden aria-hidden="true"></span>
  </button>
  <section class="support-panel" id="supportPanel" aria-label="پشتیبانی حنیف" hidden>
    <header class="support-head">
      <span class="support-head-ico"><img src="<?= e(asset('img/support-icon.png')) ?>" alt="" width="46" height="48"></span>
      <div><b>پشتیبانی حنیف</b><small>معمولاً کمتر از چند دقیقه جواب می‌دهیم</small></div>
      <button type="button" class="support-x" id="supportClose" aria-label="بستن">✕</button>
    </header>
    <div class="support-reply-banner" id="supportReplyBanner" hidden>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.8-.9L3 20l1.1-4.1A8.4 8.4 0 0 1 12 3.1a8.4 8.4 0 0 1 9 8.4z"/></svg>
      <span>جواب مشکلت اومده</span>
    </div>
    <div class="support-thread" id="supportThread" hidden></div>
    <form class="support-form" id="supportForm" novalidate>
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="redirect" value="home">
      <div class="support-guest" id="supportGuest" <?= $footUser ? 'hidden' : '' ?>>
        <p class="support-hint">اول اسم و شماره‌ات را بگو، بعد پیامت را بنویس؛ شمارهٔ تماس اجباری است و ایمیل اختیاری.</p>
        <label class="field"><span>نام و نام خانوادگی</span><input type="text" name="name" autocomplete="name" placeholder="مثلاً امیر رضایی" <?= $footUser ? '' : 'required' ?>></label>
        <label class="field"><span>شمارهٔ تماس (اجباری)</span><input type="tel" name="contact" inputmode="numeric" autocomplete="tel" placeholder="۰۹۱۲ ۰۰۰ ۰۰۰۰" <?= $footUser ? '' : 'required' ?>></label>
        <label class="field"><span>ایمیل (اختیاری)</span><input type="email" name="email" autocomplete="email" placeholder="example@mail.com"></label>
      </div>
      <p class="support-user" id="supportUser" <?= $footUser ? '' : 'hidden' ?>>
        <span class="support-user-ava" id="supportUserAva"><?= $footUser ? e(initials($footUser['full_name'])) : 'ا' ?></span>
        <span><b id="supportUserName"><?= $footUser ? e($footUser['full_name']) : 'عضو حنیف' ?></b><small>با حساب حنیف پیام می‌فرستی؛ شمارهٔ حسابت ثبت می‌شود.</small></span>
      </p>
      <label class="field"><span>پیام تو</span><textarea name="body" rows="3" placeholder="هر سؤالی داری بپرس…" required></textarea></label>
      <input type="file" id="supportFile" name="file" accept="image/*,video/*,.pdf,.zip,.rar" hidden>
      <label class="support-file" for="supportFile"><svg><use href="#i-paperclip"/></svg><span>پیوست فایل (عکس، فیلم، PDF)</span><small id="supportFileName"></small></label>
      <p class="support-err" id="supportErr" hidden></p>
      <button class="btn btn--primary support-send" type="submit">تأیید و ارسال پیام</button>
      <p class="support-foot">جوابت داخل همین کادر نمایش داده می‌شود؛ لازم نیست جایی بروی.</p>
    </form>
    <div class="support-done" id="supportDone" hidden>
      <span class="support-done-ico"><svg><use href="#i-shield"/></svg></span>
      <b>پیامت رسید!</b>
      <p>تیم پشتیبانی حنیف جوابت را همین‌جا در همین کادر می‌نویسد؛ وقتی پاسخ بیاید کپسول «جواب مشکلت اومده» را می‌بینی.</p>
      <button type="button" class="btn btn--primary btn--sm" id="supportAgain">ارسال پیام تازه</button>
    </div>
  </section>
</div>
<?php endif; ?>

<script>
window.HANIEF = window.HANIEF || {};
window.HANIEF.csrf = <?= json_encode(csrf_token()) ?>;
window.HANIEF.user = <?= json_encode($footUser ? [
    'id' => (int)$footUser['id'],
    'name' => $footUser['full_name'],
    'username' => $footUser['username'],
    'role' => $footUser['role'],
    'avatar' => $footUser['avatar'] ? upload_url($footUser['avatar']) : '',
] : null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
window.HANIEF.base = <?= json_encode(url('')) ?>;
window.HANIEF.adminPath = <?= json_encode(admin_path()) ?>;
window.HANIEF.upload = function (rel) {
  if (!rel) return '';
  if (/^https?:\/\//i.test(rel)) return rel;
  var base = (window.HANIEF.base || '').replace(/\/$/, '');
  var clean = String(rel).replace(/^\/+/, '');
  if (base) {
    var bare = base.replace(/^\/+/, '');
    if (clean.indexOf(bare + '/') === 0) return '/' + clean;
  }
  return base + '/' + clean;
};
</script>
<script src="<?= e(asset('js/main.js')) ?>?v=1"></script>
<script src="<?= e(asset('js/concept_shell.js')) ?>?v=12"></script>
</body>
</html>

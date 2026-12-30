<?php
/**
 * Shared concept join view (registration + login tabs).
 * Expects: $authTab ('register'|'login'), $errors (array), $old (array)
 */
defined('HANIEF_ROOT') || exit;
$authTab = $authTab ?? 'register';
$errors = $errors ?? [];
$old = $old ?? [];
$pageTitle = $authTab === 'login' ? t('login') : t('register');
$activeNav = '';
require HANIEF_ROOT . '/inc/layout_header.php';
?>
<div class="join-wrap">
<section class="auth-card" aria-labelledby="authTitle">
  <a class="auth-brand" href="<?= e(url('')) ?>" aria-label="بازگشت به خانهٔ حنیف">
    <img class="brand-mark" src="<?= e(asset('img/logo.jpg')) ?>" alt="" width="64" height="64">
    <span class="brand-text"><span class="brand-name">حنیف</span><span class="brand-latin">hanief</span></span>
  </a>
  <h1 id="authTitle">به پاتوق خودمونی خوش آمدی</h1>
  <p class="auth-sub" id="authSub"><?= $authTab === 'login' ? 'با حساب حنیفت وارد شو و به گفت‌وگو، مراسم‌ها و لحظه‌ها بپیوند.' : 'یک حساب بساز تا عضو گفت‌وگو، مراسم‌ها و لحظه‌های حنیف بشوی.' ?></p>

  <div class="auth-tabs" role="tablist" aria-label="ورود یا ثبت‌نام">
    <a href="<?= e(url('register')) ?>" role="tab" data-tab="register" class="<?= $authTab === 'register' ? 'is-on' : '' ?>" aria-selected="<?= $authTab === 'register' ? 'true' : 'false' ?>">ثبت‌نام</a>
    <a href="<?= e(url('login')) ?>" role="tab" data-tab="login" class="<?= $authTab === 'login' ? 'is-on' : '' ?>" aria-selected="<?= $authTab === 'login' ? 'true' : 'false' ?>">ورود</a>
  </div>

  <?php foreach ($errors as $err): ?>
    <div class="flash error" style="margin-bottom:12px;display:block"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form class="auth-form <?= $authTab === 'register' ? 'is-on' : '' ?>" id="formRegister" data-form="register" method="post" action="<?= e(url('register')) ?>" novalidate>
    <?= csrf_field() ?>
    <label class="field auth-field">
      <span>نام و نام خانوادگی</span>
      <input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" autocomplete="name" placeholder="مثلاً امیر رضایی" maxlength="60" required>
      <small class="field-err" data-err="name"></small>
    </label>

    <label class="field auth-field">
      <span>شماره موبایل <i class="field-opt">(اجباری)</i></span>
      <input type="text" name="contact" value="<?= e($old['contact'] ?? '') ?>" inputmode="numeric" autocomplete="tel" placeholder="۰۹۱۲ ۰۰۰ ۰۰۰۰" maxlength="20" required>
      <small class="field-err" data-err="contact"></small>
    </label>

    <label class="field auth-field">
      <span>نام کاربری</span>
      <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" autocomplete="off" placeholder="amir_rezaei" maxlength="20" required spellcheck="false" autocapitalize="off">
      <small class="field-msg" data-msg="username" aria-live="polite"></small>
      <small class="field-hint">حروف لاتین، عدد و _ ؛ ۳ تا ۲۰ کاراکتر. هر نام کاربری فقط یک بار قابل انتخاب است.</small>
    </label>

    <div class="auth-grid2">
      <label class="field auth-field">
        <span>رمز عبور</span>
        <input type="password" name="password" autocomplete="new-password" placeholder="حداقل ۸ کاراکتر" maxlength="64" required>
        <small class="field-err" data-err="password"></small>
      </label>
      <label class="field auth-field">
        <span>تکرار رمز عبور</span>
        <input type="password" name="password2" autocomplete="new-password" placeholder="همان رمز، دوباره" maxlength="64" required>
        <small class="field-err" data-err="password2"></small>
      </label>
    </div>

    <label class="field auth-field">
      <span>مدرسه <i class="field-opt">(اختیاری)</i></span>
      <input type="text" name="school" value="<?= e($old['school'] ?? '') ?>" autocomplete="organization" placeholder="نام مدرسه یا دانشگاه" maxlength="80">
    </label>

    <button class="btn btn--primary" type="submit"><svg><use href="#i-users"/></svg>ساختن حساب</button>
    <p class="auth-ok" data-ok role="status"></p>
    <p class="auth-switch">قبلاً حساب ساختی؟ <a href="<?= e(url('login')) ?>">وارد شو</a></p>
  </form>

  <form class="auth-form <?= $authTab === 'login' ? 'is-on' : '' ?>" id="formLogin" data-form="login" method="post" action="<?= e(url('login')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($old['next'])): ?><input type="hidden" name="next" value="<?= e($old['next']) ?>"><?php endif; ?>
    <?php if (!empty($old['booth'])): ?><input type="hidden" name="booth" value="1"><?php endif; ?>
    <label class="field auth-field">
      <span>نام کاربری، شماره موبایل یا ایمیل</span>
      <input type="text" name="identifier" value="<?= e($old['identifier'] ?? '') ?>" autocomplete="username" placeholder="نام کاربری، موبایل یا ایمیلی که با آن ثبت‌نام کردی" maxlength="80" required spellcheck="false" autocapitalize="off">
      <small class="field-err" data-err="identifier"></small>
    </label>

    <label class="field auth-field">
      <span>رمز عبور</span>
      <input type="password" name="password" autocomplete="current-password" placeholder="رمز عبورت را بنویس" maxlength="64" required>
      <small class="field-err" data-err="password"></small>
    </label>

    <label class="check">
      <input type="checkbox" name="remember" value="1" <?= !empty($old['remember']) ? 'checked' : '' ?>>
      <span class="check-box" aria-hidden="true"></span>
      <span>من را به خاطر بسپار</span>
    </label>

    <button class="btn btn--primary" type="submit"><svg><use href="#i-shield"/></svg>ورود به حساب</button>
    <p class="auth-ok" data-ok role="status"></p>
    <p class="auth-switch">هنوز عضو نشدی؟ <a href="<?= e(url('register')) ?>">ساختن حساب</a></p>
  </form>

  <a class="btn btn--soft btn--sm auth-back" href="<?= e(url('')) ?>"><svg><use href="#i-arrow"/></svg>بازگشت به خانه</a>
</section>

<div class="join-visual" aria-hidden="true">
  <span class="jv-star"><svg><use href="#i-star8"/></svg></span>
  <figure class="jv jv--tall jv--framed"><img src="<?= e(asset('img/scene-stage.svg')) ?>" alt=""></figure>
  <figure class="jv jv--logo">
    <img src="<?= e(asset('img/logo.jpg')) ?>" alt="">
    <b>حنیف</b>
    <small>hanief</small>
  </figure>
  <figure class="jv jv--framed"><img src="<?= e(asset('img/scene-controller.svg')) ?>" alt=""></figure>
  <figure class="jv jv--framed"><img src="<?= e(asset('img/scene-trophy.svg')) ?>" alt=""><figcaption class="jv-chip">لحظاتی شاد</figcaption></figure>
  <figure class="jv jv--framed"><img src="<?= e(asset('img/scene-lounge.svg')) ?>" alt=""></figure>
  <figure class="jv jv--wide jv--framed"><img src="<?= e(asset('img/scene-board.svg')) ?>" alt=""><figcaption class="jv-chip">خودمونی‌ترین پاتوق دانش‌آموزی و دانشجویی</figcaption></figure>
</div>
</div>

<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>
<script src="<?= e(asset('js/concept_join.js')) ?>?v=8"></script>

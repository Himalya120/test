<?php
/**
 * Public layout header + floating glass taskbar (approved concept design).
 * Expects: $pageTitle (string), $activeNav (home|socials|tournaments|events|support|'')
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/icons.php';

$me = current_user();
$activeNav = $activeNav ?? '';
$pageTitle = $pageTitle ?? t('brand');
$fullTitle = $pageTitle === t('brand') ? $pageTitle . ' | ' . t('tagline') : $pageTitle . ' | ' . t('brand');
$flashes = flash_pull();
$routeNow = current_route();
$isConceptHome = ($routeNow === '');
$isJoin = in_array($routeNow, ['register', 'login'], true);
$inAdminArea = ($routeNow === admin_path() || str_starts_with($routeNow, admin_path() . '/'));
$inUserPanel = str_starts_with($routeNow, 'panel') || $routeNow === 'panel';
$isPanelArea = $inAdminArea || $inUserPanel;
$taskbarHome = url('');
$taskUser = $me;
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e(t('tagline')) ?>">
<meta name="theme-color" content="#0b1f4b">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="<?= e(asset('img/logo.jpg')) ?>" type="image/jpeg">
<script>
(function () {
  function loadFonts() {
    var l = document.createElement('link');
    l.rel = 'stylesheet';
    l.href = 'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800;900&family=Orbitron:wght@600;800&display=swap';
    document.head.appendChild(l);
  }
  if (document.readyState === 'complete') { setTimeout(loadFonts, 0); }
  else { window.addEventListener('load', function () { setTimeout(loadFonts, 0); }); }
})();
</script>
<?php if ($isConceptHome || $isJoin || $isPanelArea): ?>
<link rel="stylesheet" href="<?= e(asset('css/concept.css')) ?>?v=14">
<link rel="stylesheet" href="<?= e(asset('css/ui_extra.css')) ?>?v=14">
<link rel="stylesheet" href="<?= e(asset('css/concept_compat.css')) ?>?v=14">
<?php if ($isPanelArea): ?>
<link rel="stylesheet" href="<?= e(asset('css/concept_panel.css')) ?>?v=14">
<?php endif; ?>
<?php else: ?>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=11">
<link rel="stylesheet" href="<?= e(asset('css/concept_shell.css')) ?>?v=9">
<link rel="stylesheet" href="<?= e(asset('css/ui_extra.css')) ?>?v=9">
<?php endif; ?>
<script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= $isConceptHome ? 'concept-home' : ($isJoin ? 'join-page' : ($isPanelArea ? 'panel-page' : 'v7-page')) ?>">

<!-- آیکون‌های طراحی تأییدشده -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
  <symbol id="i-home" viewBox="0 0 24 24"><path d="M12 3.2 2.8 11h2.6v8.2a1 1 0 0 0 1 1h4.2v-5.4h2.8v5.4h4.2a1 1 0 0 0 1-1V11h2.6L12 3.2Z" fill="currentColor"/></symbol>
  <symbol id="i-star8" viewBox="0 0 24 24"><path d="m12 1.6 2.9 5.5 5.9-1.9-1.9 5.9 5.5 2.9-5.5 2.9 1.9 5.9-5.9-1.9-2.9 5.5-2.9-5.5-5.9 1.9 1.9-5.9L1.6 12l5.5-2.9L5.2 3.2l5.9 1.9L12 1.6Zm0 5.6a4.8 4.8 0 1 0 0 9.6 4.8 4.8 0 0 0 0-9.6Z" fill="currentColor" fill-rule="evenodd"/></symbol>
  <symbol id="i-chat" viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 0 1 2 2v9.4a2 2 0 0 1-2 2H9.4L4.8 21.7A.8.8 0 0 1 3.5 21v-3.6H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm3.3 5.2a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8Zm4.7 0a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8Zm4.7 0a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8Z" fill="currentColor"/></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 2a7.2 7.2 0 0 0-7.2 7.2c0 5.2 6.4 11.6 6.7 11.9a.8.8 0 0 0 1 0c.3-.3 6.7-6.7 6.7-11.9A7.2 7.2 0 0 0 12 2Zm0 9.8a2.7 2.7 0 1 1 0-5.4 2.7 2.7 0 0 1 0 5.4Z" fill="currentColor"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 10.6 3.6 2.1-1 1.7-4.6-2.7V6.6h2v6Z" fill="currentColor"/></symbol>
  <symbol id="i-trophy" viewBox="0 0 24 24"><path d="M6 3h12v2h3v3.2c0 2.5-1.9 4.5-4.3 4.8A6 6 0 0 1 13 15.8V18h3.2v2.8H7.8V18H11v-2.2a6 6 0 0 1-3.7-3C4.9 12.7 3 10.7 3 8.2V5h3V3Zm0 4H5v1.2c0 1.3.9 2.4 2 2.7V7Zm12 0v3.9c1.1-.3 2-1.4 2-2.7V7h-2Z" fill="currentColor"/></symbol>
  <symbol id="i-game" viewBox="0 0 24 24"><path d="M7.4 6h9.2c2.9 0 5 2.3 5.2 5.6.2 3-.9 6.4-3.5 6.4-1.5 0-2.4-1-3.3-2.2-.5-.6-1.1-1-1.9-1h-2.2c-.8 0-1.4.4-1.9 1C9.1 17 8.2 18 6.7 18 4.1 18 3 14.6 3.2 11.6 3.4 8.3 5.5 6 7.4 6ZM7 9v1.8H5.2v2H7v1.8h2v-1.8h1.8v-2H9V9H7Zm8.6 1.2a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6Zm2.6 2.6a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6Z" fill="currentColor"/></symbol>
  <symbol id="i-users" viewBox="0 0 24 24"><path d="M9 11.2a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-3.4 0-7 1.7-7 4.6V20h14v-2.2c0-2.9-3.6-4.6-7-4.6Zm8.5-2.1a3.3 3.3 0 1 0 0-6.6 5.8 5.8 0 0 1 0 6.6Zm.9 2.3c-.7 0-1.4.1-2 .3 1.7 1.2 2.6 2.8 2.6 4.5V20H22v-2.1c0-2.4-2.2-4.5-3.6-4.5Z" fill="currentColor"/></symbol>
  <symbol id="i-spark" viewBox="0 0 24 24"><path d="M12 2.5 14 9l6.5 2-6.5 2-2 6.5-2-6.5L3.5 11 10 9l2-6.5ZM19 2l.9 2.6L22.5 5.5l-2.6.9L19 9l-.9-2.6-2.6-.9 2.6-.9L19 2ZM5 16l.8 2.2L8 19l-2.2.8L5 22l-.8-2.2L2 19l2.2-.8L5 16Z" fill="currentColor"/></symbol>
  <symbol id="i-login" viewBox="0 0 24 24"><path d="M13 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5v-2h5V5h-5V3Zm-1.3 5.3 1.4 1.4L11.2 12H16v2h-4.8l1.9 2.3-1.4 1.4L7.5 13l4.2-4.7Z" fill="currentColor"/></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M11 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h6v-2H5V5h6V3Zm5.3 5.3-1.4 1.4L16.8 12H8v2h8.8l-1.9 2.3 1.4 1.4 4.2-4.7-4.2-4.7Z" fill="currentColor"/></symbol>
  <symbol id="i-send" viewBox="0 0 24 24"><path d="M3 11.5 21 3l-8.5 18-2.6-7.4L3 11.5Z" fill="currentColor"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M20 12a1 1 0 0 1-1 1H7.8l4.6 4.6-1.4 1.4L4.6 12.6a.9.9 0 0 1 0-1.2L11 4l1.4 1.4L7.8 11H19a1 1 0 0 1 1 1Z" fill="currentColor"/></symbol>
  <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 2.2 4.2 5.4v6.1c0 4.7 3.2 8.6 7.8 10.3 4.6-1.7 7.8-5.6 7.8-10.3V5.4L12 2.2Zm-1 13.6-3.3-3.3 1.5-1.5 1.9 1.9 4.2-4.4 1.5 1.5-5.8 5.8Z" fill="currentColor"/></symbol>
  <symbol id="i-bolt" viewBox="0 0 24 24"><path d="M13.5 2 4 13.2h6.2L9.6 22 20 10.6h-6.4L13.5 2Z" fill="currentColor"/></symbol>
  <symbol id="i-paperclip" viewBox="0 0 24 24"><path d="M16.5 6.5 8.6 14.4a2.5 2.5 0 0 0 3.5 3.5l7.2-7.2a4.5 4.5 0 0 0-6.4-6.4L5.3 11.9a6.5 6.5 0 0 0 9.2 9.2l6.3-6.3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
  <symbol id="i-calendar" viewBox="0 0 24 24"><path d="M7 2.5v2H5a2 2 0 0 0-2 2v3h18v-3a2 2 0 0 0-2-2h-2v-2h-2v2H9v-2H7Zm14 9H3v6a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-6Z" fill="currentColor"/></symbol>
  <symbol id="i-ticket" viewBox="0 0 24 24"><path d="M4 5h16a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7a2 2 0 0 1 2-2Zm11 2h-2v2h2V7Zm0 4h-2v2h2v-2Zm0 4h-2v2h2v-2Z" fill="currentColor" fill-rule="evenodd"/></symbol>
  <symbol id="i-doc" viewBox="0 0 24 24"><path d="M6 2h8l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1.5V8h4.5L13 3.5ZM8 12h8v2H8v-2Zm0 4h6v2H8v-2Z" fill="currentColor"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5Z" fill="currentColor"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M9.5 16.2 5.3 12l-1.4 1.4 5.6 5.6L20.1 8.4 18.7 7 9.5 16.2Z" fill="currentColor"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6V5Z" fill="currentColor"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><path d="M12 2a5 5 0 0 0-5 5v2H5.5A1.5 1.5 0 0 0 4 10.5v9A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 18.5 9H17V7a5 5 0 0 0-5-5Zm-3 7V7a3 3 0 0 1 6 0v2H9Zm3 4a1.8 1.8 0 0 1 1 3.3V18h-2v-1.7A1.8 1.8 0 0 1 12 13Z" fill="currentColor"/></symbol>
  <symbol id="i-edit" viewBox="0 0 24 24"><path d="M4 17.3 15.6 5.7l2.7 2.7L6.7 20H4v-2.7Zm14-13.2 1.9-1.9 2.7 2.7-1.9 1.9-2.7-2.7Z" fill="currentColor"/></symbol>
  <symbol id="i-trash" viewBox="0 0 24 24"><path d="M9 3h6l1 2h4v2H4V5h4l1-2Zm-3 6h12l-.9 11.1A2 2 0 0 1 15.1 22H8.9a2 2 0 0 1-2-1.9L6 9Zm4 2v7h2v-7h-2Zm4 0v7h2v-7h-2Z" fill="currentColor"/></symbol>
  <symbol id="i-image" viewBox="0 0 24 24"><path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm2.5 4.5a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM5 19h14l-4.5-6-3.5 4.6-2.4-3.1L5 19Z" fill="currentColor"/></symbol>
  <symbol id="i-megaphone" viewBox="0 0 24 24"><path d="M3 10a1 1 0 0 1 1-1h6l9-4v14l-9-4H4a1 1 0 0 1-1-1v-4Zm18 0a3 3 0 0 1 1.5 2 3 3 0 0 1-1.5 2v-4Z" fill="currentColor"/></symbol>
</defs></svg>

<header class="taskbar" id="top">
  <div class="taskbar-inner">
    <a class="brand" href="<?= e($taskbarHome) ?>" aria-label="حنیف — خانه">
      <img class="brand-mark" src="<?= e(asset('img/logo.jpg')) ?>" alt="آرم حنیف" width="64" height="64" decoding="async">
      <span class="brand-text"><span class="brand-name">حنیف</span><span class="brand-latin">hanief</span></span>
    </a>
    <nav class="task-nav" id="taskNav" aria-label="منوی اصلی">
      <a class="<?= $isConceptHome ? 'is-active' : '' ?>" href="<?= e($taskbarHome) ?>"><svg><use href="#i-home"/></svg>خانه</a>
      <a href="<?= e($taskbarHome) ?>#moments"><svg><use href="#i-star8"/></svg>لحظه‌ها</a>
      <a href="<?= e($taskbarHome) ?>#talk"><svg><use href="#i-chat"/></svg>گفت‌وگو</a>
      <a href="<?= e($taskbarHome) ?>#strip"><svg><use href="#i-clock"/></svg>دورهمی</a>
      <a href="<?= e($taskbarHome) ?>#about"><svg><use href="#i-users"/></svg>دربارهٔ ما</a>
    </nav>
    <div class="task-actions">
      <?php if ($taskUser): ?>
        <?php $taskDest = is_admin($taskUser) ? admin_path() : 'panel/dashboard'; ?>
        <a class="task-user" href="<?= e(url($taskDest)) ?>" title="<?= e(t('my_panel')) ?>">
          <span class="task-user-ava"><?php if (!empty($taskUser['avatar'])): ?><img src="<?= e(upload_url($taskUser['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($taskUser['full_name'])) ?><?php endif; ?></span>
          <span class="task-user-name"><?= e($taskUser['full_name']) ?></span>
        </a>
        <a class="btn btn--ghost btn--sm task-logout" href="<?= e(url('logout')) ?>" title="<?= e(t('logout')) ?>" aria-label="<?= e(t('logout')) ?>"><svg><use href="#i-logout"/></svg></a>
      <?php else: ?>
        <span class="task-auth">
          <a class="btn btn--ghost btn--sm" href="<?= e(url('login')) ?>"><svg><use href="#i-login"/></svg>ورود</a>
          <a class="btn btn--primary btn--sm" href="<?= e(url('register')) ?>">ثبت‌نام</a>
        </span>
      <?php endif; ?>
      <button class="menu-btn" id="menuBtn" type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="taskNav"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<?php if ($flashes): ?>
<div class="flash-wrap">
  <?php foreach ($flashes as $f): ?>
    <div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="<?= $isJoin ? 'join-main' : ($isPanelArea ? 'panel-main' : '') ?>">

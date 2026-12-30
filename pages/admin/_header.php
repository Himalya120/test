<?php
/**
 * Admin panel layout header — approved concept design (panel-side + p-head).
 * Expects: $adminActive, $adminTitle (optional fallback), $adminSub (optional fallback).
 * The page must already have required the public layout header.
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/icons.php';

$adm = require_admin();
$adminBase = url(admin_path());

$activeAliases = [
    'tournaments' => 'ceremonies',
    'classes' => 'meetings',
    'in_person' => 'meetings',
    'attendance' => 'meetings',
];
$rawActive = (string)($adminActive ?? 'dashboard');
$activeKey = $activeAliases[$rawActive] ?? $rawActive;

$adminMetaMap = [
    'dashboard'     => ['داشبورد', 'یک نگاه کلی به پاتوق حنیف؛ کارهای باز و میان‌بُرها'],
    'events'        => ['لحظه‌ها و رویدادها', 'عکس یا فیلم هر لحظه را ثبت کن، دسته و جایگاهش در خانه را انتخاب کن.'],
    'ceremonies'    => ['مراسم‌ها', 'مراسم‌ها و اردوها را ثبت کن، ثبت‌نامی‌ها را ببین و گالری هر مراسم را کامل کن.'],
    'meetings'      => ['جلسات', 'جلسات آنلاین و حضوری، حضور و غیاب، تعداد حاضر/غایب، ساعات و چت کلاس.'],
    'announcements' => ['اطلاعیه‌ها', 'اطلاعیه بفرست برای همه یا یک کاربر خاص، همراه با تصویر یا پیوست.'],
    'support'       => ['پشتیبانی', 'پیام‌هایی که از سایت، پنل کاربری و ویجت گوشهٔ سایت آمده را جواب بده.'],
    'requests'      => ['درخواست‌ها', 'درخواست‌ها و پیشنهادهای کاربران را بررسی، تأیید یا رد کن.'],
    'users'         => ['کاربران', 'کاربرانی که در حنیف حساب ساخته‌اند.'],
    'admins'        => ['ادمین‌ها', 'دو سوپر ادمین اصلی ثابت و غیرقابل‌تغییرند؛ ادمین‌های دیگر را اینجا اضافه یا حذف کن.'],
];
if (isset($adminMetaMap[$activeKey])) {
    [$viewTitleText, $viewSubText] = $adminMetaMap[$activeKey];
} else {
    $viewTitleText = (string)($adminTitle ?? $adminMetaMap['dashboard'][0]);
    $viewSubText = (string)($adminSub ?? '');
}

$openTickets = (int)q_val("SELECT COUNT(*) FROM support_tickets WHERE status = 'open'");
$pendingRequests = (int)q_val("SELECT COUNT(*) FROM requests WHERE status = 'pending'");
$eventsCount = (int)q_val('SELECT COUNT(*) FROM events');
$ceremoniesCount = (int)q_val('SELECT COUNT(*) FROM tournaments');
$usersCount = (int)q_val("SELECT COUNT(*) FROM users WHERE role = 'user'");

$adminNav = [
    ['key' => 'dashboard',     'href' => $adminBase,                        'label' => 'داشبورد',                 'icon' => 'i-home',      'perm' => null,            'badge' => '',                      'warn' => false, 'id' => ''],
    ['key' => 'events',        'href' => $adminBase . '/events',            'label' => 'لحظه‌ها',                 'icon' => 'i-star8',     'perm' => 'events',        'badge' => $eventsCount ? n($eventsCount) : '',       'warn' => false, 'id' => 'badgeEv'],
    ['key' => 'ceremonies',    'href' => $adminBase . '/ceremonies',        'label' => 'مراسم‌ها',                'icon' => 'i-trophy',    'perm' => 'tournaments',   'badge' => $ceremoniesCount ? n($ceremoniesCount) : '', 'warn' => false, 'id' => 'badgeCer'],
    ['key' => 'meetings',      'href' => $adminBase . '/meetings',          'label' => 'جلسات',                   'icon' => 'i-calendar',  'perm' => 'meetings',      'badge' => '',                      'warn' => false, 'id' => ''],
    ['key' => 'announcements', 'href' => $adminBase . '/announcements',     'label' => 'اطلاعیه‌ها',              'icon' => 'i-megaphone', 'perm' => 'announcements', 'badge' => '',                      'warn' => false, 'id' => ''],
    ['key' => 'support',       'href' => $adminBase . '/support',           'label' => 'پشتیبانی',                'icon' => 'i-ticket',    'perm' => 'support',       'badge' => $openTickets ? n($openTickets) : '',       'warn' => true,  'id' => 'badgeSupport'],
    ['key' => 'requests',      'href' => $adminBase . '/requests',          'label' => 'درخواست‌ها',              'icon' => 'i-doc',       'perm' => 'requests',      'badge' => $pendingRequests ? n($pendingRequests) : '', 'warn' => true, 'id' => 'badgeReq'],
    ['key' => 'users',         'href' => $adminBase . '/users',             'label' => 'کاربران',                 'icon' => 'i-users',     'perm' => null,            'badge' => $usersCount ? n($usersCount) : '',        'warn' => false, 'id' => 'badgeUsers'],
    ['key' => 'admins',        'href' => $adminBase . '/admins',            'label' => 'ادمین‌ها',                'icon' => 'i-shield',    'perm' => '__super',       'badge' => '',                      'warn' => false, 'id' => ''],
];

$admFirstChar = mb_substr(trim((string)$adm['full_name']), 0, 1, 'UTF-8') ?: 'ح';
?>
<div class="panel-wrap">
  <aside class="panel-side">
    <div class="p-user">
      <span class="p-user-ava" id="sideAva"><?php if (!empty($adm['avatar'])): ?><img src="<?= e(upload_url($adm['avatar'])) ?>" alt=""><?php else: ?><?= e($admFirstChar) ?><?php endif; ?></span>
      <div class="p-user-info">
        <b id="sideName"><?= e($adm['full_name']) ?></b>
        <small id="sideUser">@<?= e($adm['username'] ?? '') ?></small>
        <span class="p-role" id="sideRole"><?= e(admin_role_label($adm)) ?></span>
      </div>
    </div>
    <nav class="p-nav" id="pNav" aria-label="منوی پنل مدیریت">
      <?php foreach ($adminNav as $item): ?>
        <?php
        if ($item['perm'] === '__super' && !is_super($adm)) continue;
        if ($item['perm'] !== null && $item['perm'] !== '__super' && !can($item['perm'])) continue;
        ?>
        <a<?= $activeKey === $item['key'] ? ' class="is-active"' : '' ?> href="<?= e($item['href']) ?>"><svg><use href="#<?= e($item['icon']) ?>"/></svg><?= e($item['label']) ?><?php if ($item['id'] !== ''): ?><span class="p-badge<?= $item['warn'] ? ' p-badge--warn' : '' ?>" id="<?= e($item['id']) ?>"><?= $item['badge'] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('panel/dashboard')) ?>"><svg><use href="#i-user"/></svg>پنل کاربری من</a>
    </nav>
    <div class="p-side-foot">
      <b>راهنمای سریع</b>
      هر چیزی که در «لحظه‌ها» ثبت کنی همان لحظه روی صفحهٔ خانه و پنجرهٔ دسته‌ها می‌نشیند؛ پیام‌های پشتیبانی و درخواست‌ها هم مستقیم از سایت به همین پنل می‌آیند.
    </div>
  </aside>

  <section class="panel-content" aria-live="polite">
    <?= top_banners_html($adm) ?>
    <header class="p-head">
      <div><h1 id="viewTitle"><?= e($viewTitleText) ?></h1><p id="viewSub"><?= e($viewSubText) ?></p></div>
      <div class="p-head-actions" id="viewActions"></div>
    </header>
    <div class="p-view" id="viewRoot">

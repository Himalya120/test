<?php
/**
 * Public home — approved concept design, fed entirely from MySQL.
 * Public sections: hero frames, لحظه‌ها, گفت‌وگو (showcase — chat is coming soon), دورهمی, دربارهٔ ما.
 */
defined('HANIEF_ROOT') || exit;

$me = current_user();
$pageTitle = t('brand');
$activeNav = 'home';

/* ── Admin-fed hero frames (R: only events with show_home=1 and image/gif/video, newest first, max 6) ── */
$homeRows = q_all("SELECT * FROM events WHERE show_home = 1 AND media_type IN ('image','gif','video') ORDER BY id DESC LIMIT 6");
$homeMedia = [];
foreach ($homeRows as $ev) {
    $homeMedia[] = [
        'id' => (int)$ev['id'],
        'title' => (string)$ev['title'],
        'date_label' => (string)($ev['date_label'] ?? ''),
        'media_url' => upload_url($ev['media_path']),
        'media_type' => (string)$ev['media_type'],
        'link' => url('events') . '#event-' . (int)$ev['id'],
    ];
}
/* Real, live site statistics (no hardcoded example numbers). */
$statMembers = (int)q_val("SELECT COUNT(*) FROM users WHERE role = 'user'");
$statMoments = (int)q_val('SELECT COUNT(*) FROM events');
$statCeremonies = (int)q_val('SELECT COUNT(*) FROM tournaments');
$statEventsAndCups = $statMoments + $statCeremonies;

$mainHero = $homeMedia[0] ?? null;
$archHero = null;
foreach ($homeMedia as $hm) {
    if (in_array($hm['media_type'], ['image', 'gif'], true)) {
        $archHero = $hm;
        break;
    }
}

/* ── «این هفته در پاتوق»: real events with show_week=1 (max 3, newest first), no fake data ── */
$weekIconWhitelist = ['i-star8', 'i-game', 'i-trophy', 'i-users', 'i-clock', 'i-spark', 'i-bolt', 'i-pin'];
$weekTones = ['', 'ico3d--indigo', 'ico3d--cyan'];
$weekItems = [];
foreach (q_all("SELECT * FROM events WHERE show_week = 1 ORDER BY id DESC LIMIT 3") as $wi) {
    $icon = (string)($wi['week_icon'] ?? 'i-star8');
    if (!in_array($icon, $weekIconWhitelist, true)) {
        $icon = 'i-star8';
    }
    $label = trim((string)($wi['date_label'] ?? ''));
    $weekItems[] = [
        'title' => (string)$wi['title'],
        'sub' => $label !== '' ? $label : fmt_date($wi['created_at'], false),
        'icon' => $icon,
        'tone' => $weekTones[count($weekItems) % 3],
    ];
}
if (!$weekItems) {
    $weekItems[] = ['title' => 'هر پنجشنبه از ساعت ۱۸', 'sub' => '', 'icon' => 'i-clock', 'tone' => ''];
}

/* Real count of the first open ceremony that already has pending/approved entries; otherwise the fixed line. */
$sideFootText = 'هر پنجشنبه از ساعت ۱۸ در پاتوق';
$openCeremonies = q_all("SELECT t.id, t.title,
    (SELECT COUNT(*) FROM tournament_entries e WHERE e.tournament_id = t.id AND e.status IN ('pending','approved')) AS n
    FROM tournaments t WHERE t.status = 'open' ORDER BY t.id ASC");
foreach ($openCeremonies as $oc) {
    if ((int)$oc['n'] > 0) {
        $sideFootText = n((int)$oc['n']) . ' نفر برای ' . $oc['title'] . ' ثبت‌نام کرده‌اند';
        break;
    }
}

/* ── لحظه‌ها: four fixed categories, fed from events/event_media + tournaments ── */
$catDefs = [
    'ceremonies' => ['مراسم', 'i-trophy', '', 'مراسم و اردو', 'مراسم و اردوهای حنیف؛ هر مراسم را ادمین ثبت می‌کند و بعد از برگزاری، عکس‌ها و فیلم‌هایش را همین‌جا قاب می‌کنیم.', 'دیدن مراسم‌ها', 'mcard--feature'],
    'nights'     => ['شب‌های بازی', 'i-game', '', 'هر پنجشنبه', 'بردگیم، کنسول و خنده‌های دسته‌جمعی؛ قاب‌های هر شب بازی را ادمین همین‌جا می‌گذارد.', 'دیدن لحظه‌ها', 'mcard--small'],
    'gatherings' => ['دورهمی', 'i-users', 'ico3d--indigo', 'خودمونی', 'دورهمی‌های خودمانی، پرس‌وپاسخ و شب‌هایی که فقط هستیم و می‌خندیم؛ عکس‌ها و فیلم‌هایش را ادمین ثبت می‌کند.', 'دیدن لحظه‌ها', 'mcard--small'],
    'arts'       => ['هنر', 'i-bolt', 'ico3d--cyan', 'هنر', 'از طراحی و نقاشی تا تدوین و ارائه؛ هر چیزی که بچه‌های پاتوق می‌سازند و روی صحنه می‌آورند، با قاب‌هایی که ادمین ثبت می‌کند.', 'دیدن لحظه‌ها', 'mcard--wide'],
];
$catByName = [];
foreach (q_all("SELECT * FROM event_categories ORDER BY sort_order, id") as $c) {
    $catByName[trim((string)$c['name'])] = $c;
}
$allEvents = q_all("SELECT e.*, c.name AS category_name FROM events e LEFT JOIN event_categories c ON c.id = e.category_id ORDER BY e.id DESC");
$catEvents = [];
foreach ($allEvents as $ev) {
    $cname = trim((string)($ev['category_name'] ?? ''));
    $key = null;
    foreach ($catDefs as $k => $d) {
        if ($k === 'ceremonies') continue;
        if ($cname === $d[0] || ($k === 'gatherings' && in_array($cname, ['دورهمی', 'دورهمی‌ها'], true))) { $key = $k; break; }
    }
    if ($key === null) continue;
    if ((int)($ev['show_home'] ?? 0) === 0 && empty($ev['media_path']) && empty($ev['body'])) continue;
    $gallery = [];
    if (!empty($ev['media_path'])) {
        $gallery[] = ['src' => (string)$ev['media_path'], 'type' => $ev['media_type'] ?: 'image', 'title' => $ev['title'], 'desc' => (string)($ev['body'] ?? ''), 'when' => fmt_date($ev['created_at'], false), 'event_id' => (int)$ev['id'], 'tournament_id' => 0];
    }
    foreach (q_all("SELECT * FROM event_media WHERE event_id = ? ORDER BY sort_order, id", [(int)$ev['id']]) as $x) {
        $gallery[] = ['src' => (string)$x['file'], 'type' => $x['media_type'] ?: 'image', 'title' => $ev['title'], 'desc' => (string)($ev['body'] ?? ''), 'when' => fmt_date($ev['created_at'], false), 'event_id' => (int)$ev['id'], 'tournament_id' => 0];
    }
    if (!$gallery) continue;
    $catEvents[$key][] = [
        'id' => (int)$ev['id'],
        'title' => $ev['title'],
        'desc' => (string)($ev['body'] ?? ''),
        'when' => fmt_date($ev['created_at'], false),
        'gallery' => $gallery,
    ];
}

/* Ceremonies (R11): list -> per-ceremony gallery from tournaments + tournament-specific event_media. */
$cerList = [];
foreach (q_all("SELECT * FROM tournaments ORDER BY (status = 'open') DESC, id DESC") as $t) {
    $tid = (int)$t['id'];
    $frames = [];
    $cover = null;
    if (!empty($t['image'])) {
        $cover = ['src' => (string)$t['image'], 'type' => 'image'];
        $frames[] = ['src' => (string)$t['image'], 'type' => 'image', 'title' => $t['title'], 'desc' => (string)($t['description'] ?? ''), 'when' => !empty($t['event_date']) ? fmt_date($t['event_date'], false) : fmt_date($t['created_at'], false), 'event_id' => 0, 'tournament_id' => $tid];
    }
    foreach (q_all("SELECT * FROM event_media WHERE tournament_id = ? ORDER BY sort_order, id", [$tid]) as $tm) {
        $ty = $tm['media_type'] ?: 'image';
        if ($cover === null) {
            $cover = ['src' => (string)$tm['file'], 'type' => $ty];
        }
        $frames[] = ['src' => (string)$tm['file'], 'type' => $ty, 'title' => $t['title'], 'desc' => (string)($t['description'] ?? ''), 'when' => !empty($t['event_date']) ? fmt_date($t['event_date'], false) : fmt_date($t['created_at'], false), 'event_id' => 0, 'tournament_id' => $tid];
    }
    $cerList[] = [
        'id' => $tid,
        'title' => (string)$t['title'],
        'desc' => (string)($t['description'] ?? ''),
        'when' => !empty($t['event_date']) ? fmt_date($t['event_date'], false) : fmt_date($t['created_at'], false),
        'status' => (string)($t['status'] ?? 'open'),
        'cover' => $cover,
        'frames' => $frames,
    ];
}

$momentData = [];
$momentOrder = ['ceremonies', 'nights', 'gatherings', 'arts'];
foreach ($momentOrder as $key) {
    $d = $catDefs[$key];
    if ($key === 'ceremonies') {
        $frames = [];
        foreach ($cerList as $ce) {
            foreach ($ce['frames'] as $fr) { $frames[] = $fr; }
        }
        $momentData[$key] = [
            'title' => $d[0],
            'icon' => $d[1],
            'desc' => $d[4],
            'events' => [],
            'ceremonies' => $cerList,
            'frames' => $frames,
        ];
        continue;
    }
    $events = $catEvents[$key] ?? [];
    $frames = [];
    foreach ($events as $ev) {
        foreach ($ev['gallery'] as $g) { $frames[] = $g; }
    }
    $momentData[$key] = [
        'title' => $d[0],
        'icon' => $d[1],
        'desc' => $d[4],
        'events' => $events,
        'ceremonies' => [],
        'frames' => $frames,
    ];
}

/**
 * Render an image or a R10 10-second muted inline video preview (with click-to-full handled in concept_home.js).
 */
function concept_media_tag(?string $url, string $type, string $alt, string $extra = ''): string
{
    $url = (string)$url;
    $isVideo = ($type === 'video' || preg_match('~\.(mp4|webm|m4v|mov)$~i', $url));
    if ($isVideo) {
        return '<video src="' . e($url) . '" ' . $extra . ' playsinline muted autoplay loop preload="metadata" data-preview-sec="10" data-video-mode="inline"></video>'
            . '<span class="vprev-badge"><i class="pulse"></i> پیش‌نمایش ۱۰ ثانیه</span>';
    }
    return '<img src="' . e($url) . '" alt="' . e($alt) . '" ' . $extra . '>';
}

require HANIEF_ROOT . '/inc/layout_header.php';
?>
<main>
<!-- ═══════════ خانه / هیرو ═══════════ -->
<section class="hero" aria-labelledby="heroTitle">
  <span class="hero-corner tl" aria-hidden="true"></span><span class="hero-corner tr" aria-hidden="true"></span>
  <span class="hero-corner bl" aria-hidden="true"></span><span class="hero-corner br" aria-hidden="true"></span>
  <div class="wrap hero-inner">
    <div class="hero-copy reveal">
      <span class="hero-kicker"><i class="dot"></i> hanief // مجموعه حنیف</span>
      <h1 id="heroTitle">به <span class="grad">حنیف</span> خوش آمدید</h1>
      <div class="hero-slogan">
        <svg aria-hidden="true"><use href="#i-spark"/></svg>
        <span>خودمونی‌ترین پاتوق دانش‌آموزی و دانشجویی</span>
      </div>
      <p class="lead">اینجا جاییه که دور هم جمع می‌شیم، بازی می‌کنیم، تورنمنت برگزار می‌کنیم و رفاقت‌ها رو زنده نگه می‌داریم. یک پنجره‌ی رنگی رو به پاتوق ما باز کن.</p>
      <div class="hero-chips">
        <span class="chip chip--blue">سرگرمی</span>
        <span class="chip chip--cyan">لحظاتی شاد</span>
        <span class="chip chip--indigo">بگو بخند</span>
      </div>
      <div class="hero-cta">
        <?php if ($me): ?>
          <a class="btn btn--primary" href="<?= e(url(is_admin($me) ? admin_path() : 'panel/dashboard')) ?>"><svg><use href="#i-users"/></svg>ورود به پنل من</a>
          <a class="btn btn--ghost" href="#talk"><svg><use href="#i-chat"/></svg>رفتن به گفت‌وگو</a>
        <?php else: ?>
          <a class="btn btn--primary" href="<?= e(url('register')) ?>"><svg><use href="#i-users"/></svg>به جمع ما بپیوند</a>
          <a class="btn btn--ghost" href="https://eitaa.com/hanief_ir" target="_blank" rel="noopener noreferrer"><svg><use href="#i-send"/></svg>عضویت در کانال ایتا</a>
        <?php endif; ?>
      </div>
      <div class="hero-stats">
        <div><b><bdi>24/7</bdi></b><span>همیشه آنلاین</span></div>
        <div><b><?= e(n($statEventsAndCups)) ?></b><span>رویداد و تورنمنت</span></div>
        <div><b><?= e(n($statMembers)) ?></b><span>رفیق دور هم</span></div>
      </div>
    </div>

    <div class="mosaic reveal" aria-label="پنجره‌های تصویری حنیف">
      <span class="orbit orbit--1" aria-hidden="true"></span>
      <span class="orbit orbit--2" aria-hidden="true"></span>
      <figure class="frame frame--notch">
        <?php if ($mainHero): ?>
          <div class="notch-slides" data-home-slides>
            <?php foreach ($homeMedia as $idx => $hm): ?>
              <div class="notch-slide<?= $idx === 0 ? ' is-active' : '' ?>" data-title="<?= e($hm['title']) ?>" data-date="<?= e($hm['date_label']) ?>" data-link="<?= e($hm['link']) ?>">
                <?= concept_media_tag($hm['media_url'], $hm['media_type'], $hm['title'], $idx === 0 ? 'loading="eager"' : 'loading="lazy"') ?>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="frame-cap" data-home-cap>
            <div><b data-home-cap-title><?= e($mainHero['title']) ?></b><small data-home-cap-date<?= $mainHero['date_label'] === '' ? ' hidden' : '' ?>><?= e($mainHero['date_label']) ?></small></div>
            <a data-home-cap-link href="<?= e($mainHero['link']) ?>" aria-label="دیدن لحظه‌های این رویداد"><svg><use href="#i-star8"/></svg></a>
          </div>
        <?php else: ?>
          <img src="<?= e(asset('img/scene-stage.svg')) ?>" alt="قاب اصلی رویداد حنیف" loading="eager">
        <?php endif; ?>
      </figure>

      <div class="mosaic-row">
        <figure class="frame frame--arch">
          <?php if ($archHero): ?>
            <?php if ($archHero['media_type'] === 'gif'): ?>
              <img src="<?= e($archHero['media_url']) ?>" alt="قاب یادگاری از پاتوق حنیف" loading="lazy">
            <?php else: ?>
              <img src="<?= e($archHero['media_url']) ?>" alt="قاب یادگاری از پاتوق حنیف" loading="lazy">
            <?php endif; ?>
          <?php else: ?>
            <img src="<?= e(asset('img/scene-lounge.svg')) ?>" alt="قاب یادگاری از پاتوق حنیف" loading="lazy">
          <?php endif; ?>
        </figure>

        <div class="mosaic-side">
          <span class="hero-kicker"><i class="dot"></i> این هفته در پاتوق</span>
          <ul class="side-list">
            <?php foreach ($weekItems as $wi): ?>
              <li>
                <span class="ico3d ico3d--sm <?= e($wi['tone']) ?>"><svg><use href="#<?= e($wi['icon']) ?>"/></svg></span>
                <div><b><?= e($wi['title']) ?></b><?php if ($wi['sub'] !== ''): ?><small><?= e($wi['sub']) ?></small><?php endif; ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="side-foot">
            <span><?= e($sideFootText) ?></span>
          </div>
        </div>

        <figure class="frame frame--star" aria-hidden="true">
          <img src="<?= e(asset('img/scene-controller.svg')) ?>" alt="" loading="lazy">
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════ لحظه‌ها ═══════════ -->
<section class="section section--moments" id="moments" aria-labelledby="momentsTitle">
  <div class="wrap">
    <header class="sec-head reveal">
      <span class="kicker"><i class="dot"></i> hanief // لحظه‌ها</span>
      <h2 id="momentsTitle">هر دسته، یک قاب؛ هر قاب، یک خاطره.</h2>
      <p>مراسم، شب‌های بازی، دورهمی‌ها و هنر؛ عکس‌ها و فیلم‌های هر دسته را ادمین از پنل اضافه می‌کند و تازه‌ترین قاب هر دسته روی کارت همان دسته می‌نشیند. روی هر دسته بزن تا قاب‌هایش را ببینی؛ «مراسم» اول فهرست مراسم را نشان می‌دهد و بعد گالری عکس و فیلم همان مراسم را.</p>
    </header>
    <div class="moments-grid">
      <?php foreach ($momentOrder as $key):
        $d = $catDefs[$key];
        $framesAll = $momentData[$key]['frames'] ?? [];
        $frame = $framesAll[0] ?? null;
        $frame2 = $framesAll[1] ?? null;
        $frame3 = $framesAll[2] ?? null;
        $stackCount = count($framesAll);
        $totalFrames = $stackCount;
      ?>
        <button class="mcard <?= e($d[6]) ?> reveal" type="button" data-cat="<?= e($key) ?>">
          <span class="mcard-stack <?= $frame ? '' : 'mcard-stack--empty' ?>" aria-hidden="true">
            <?php
            $stackTag = function (?array $fr, string $cls): string {
                if (!$fr || empty($fr['src'])) { return ''; }
                $u = upload_url($fr['src']);
                $t = (string)($fr['type'] ?? 'image');
                if ($t === 'video' || preg_match('~\.(mp4|webm|m4v|mov)$~i', (string)$fr['src'])) {
                    return '<video class="' . e($cls) . '" src="' . e($u) . '" playsinline muted loop preload="metadata" data-preview-sec="10" data-video-mode="inline"></video>';
                }
                return '<img class="' . e($cls) . '" src="' . e($u) . '" alt="" loading="lazy">';
            };
            ?>
            <?= $stackTag($frame3, 'st st--3') ?>
            <?= $stackTag($frame2, 'st st--2') ?>
            <?php if ($frame): ?>
              <?= $stackTag($frame, 'st st--1') ?>
            <?php else: ?>
              <?php for ($s = $key === 'ceremonies' ? 3 : 2; $s >= 1; $s--): ?>
                <img class="st st--<?= $s ?>" src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt="">
              <?php endfor; ?>
            <?php endif; ?>
            <span class="mcard-peek"><?= e(n($totalFrames)) ?> قاب</span>
          </span>
          <span class="mcard-body">
            <span class="mcard-top"><span class="ico3d ico3d--sm <?= e($d[2]) ?>"><svg><use href="#<?= e($d[1]) ?>"/></svg></span><span class="chip"><?= e($d[3]) ?></span></span>
            <b class="mcard-title"><?= e($d[0]) ?></b>
            <span class="mcard-count"><?= e($totalFrames ? n($totalFrames) . ' قاب' : 'به‌زودی') ?></span>
            <span class="mcard-text"><?= e($d[4]) ?></span>
            <span class="mcard-go"><?= e($d[5]) ?> <i>←</i></span>
          </span>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════════ گفت‌وگو (نمایشی — به‌زودی) ═══════════ -->
<section class="section section--talk on-dark" id="talk" aria-labelledby="talkTitle">
  <div class="wrap talk">
    <div class="talk-copy reveal">
      <span class="hero-kicker"><i class="dot"></i> hanief // گفت‌وگوی زنده</span>
      <h2 id="talkTitle">چتی که شبیه چت است؛<br>نه یک صفحهٔ خالی.</h2>
      <p>گفت‌وگوی زندهٔ حنیف — گروه عمومی پاتوق، کانال رسمی و پی‌وی ادمین — فعلاً در حال بازسازی است و به‌زودی میاد. این پنجره فعلاً نمایشی است و به‌زودی میاد!</p>
      <ul class="ticks">
        <li><span class="ico3d"><svg><use href="#i-megaphone"/></svg></span><div><b>کانال رسمی حنیف</b><small>اطلاعیه‌های مهم و خبرهای پاتوق، یک‌جا و مرتب.</small></div></li>
        <li><span class="ico3d ico3d--cyan"><svg><use href="#i-users"/></svg></span><div><b>گروه عمومی پاتوق</b><small>برای خنده، هماهنگی و حرف‌های خودمانی پنجشنبه‌ها.</small></div></li>
        <li><span class="ico3d ico3d--indigo"><svg><use href="#i-shield"/></svg></span><div><b>پی‌وی ادمین</b><small>گفت‌وگوی مستقیم و خصوصی با مدیران حنیف.</small></div></li>
      </ul>
    </div>

    <div class="chat-shell reveal">
      <div class="chat-phone" aria-label="نمایش گفت‌وگوی حنیف — به‌زودی">
        <div class="chat-head">
          <span class="chat-ava"><img src="<?= e(asset('img/logo.jpg')) ?>" alt=""></span>
          <div class="chat-who"><b>پاتوق حنیف</b><small><i class="pulse"></i> به‌زودی میاد</small></div>
          <div class="chat-head-ic" aria-hidden="true"><span></span><span></span><span></span></div>
        </div>
        <div class="chat-body" id="chatBody">
          <div class="msg msg--in"><span class="msg-ava">س</span><p>بچه‌ها عکس‌های پنجشنبهٔ قبل رفت روی سایت؟</p><time>۲۰:۱۷</time></div>
          <div class="msg msg--out"><p>آره! توی بخش «لحظه‌ها» قاب‌هاش رو گذاشتیم 📸</p><time>۲۰:۱۸ <i>✓✓</i></time></div>
          <div class="msg msg--in"><span class="msg-ava">ح</span><p>گفت‌وگوی زنده هم به‌زودی میاد؛ خبرت می‌کنیم!</p><time>۲۰:۱۹</time></div>
        </div>
        <div class="chat-form chat-form--guest" data-chat-guest>
          <span class="chat-join-btn chat-join-btn--soon"><span>به‌زودی میاد</span><i>⏳</i></span>
        </div>
      </div>
      <p class="chat-note"><b>به‌زودی میاد!</b> گفت‌وگوی زندهٔ حنیف فعلاً غیرفعال است و به‌زودی با شکل و شمایل تازه برمی‌گرده. تا اون موقع می‌تونی از بخش‌های مراسم‌ها، لحظه‌ها و پشتیبانی استفاده کنی.</p>
    </div>
  </div>
</section>

<!-- ═══════════ شعار + زمان و نشانی ═══════════ -->
<section class="wrap strip-wrap" id="strip" aria-label="شعار و اطلاعات دورهمی">
  <div class="strip reveal">
    <div class="strip-slogan on-dark">
      <span class="strip-star" aria-hidden="true"><svg><use href="#i-star8"/></svg></span>
      <span class="hero-kicker"><i class="dot"></i> پاتوق ما، جای تو</span>
      <h2>اینجا، جای تو خالیه.</h2>
      <p>یک حساب بساز، وارد پاتوق شو و اولین لحظه‌ات را ثبت کن. بقیه‌اش با ما.</p>
      <a class="btn btn--light" href="<?= e(url('register')) ?>">ساختن حساب <i>←</i></a>
    </div>
    <div class="strip-info">
      <div class="info-row">
        <span class="ico3d"><svg><use href="#i-clock"/></svg></span>
        <div><small>زمان دورهمی</small><b>هر پنجشنبه از ساعت ۱۸</b></div>
      </div>
      <div class="info-row">
        <span class="ico3d ico3d--indigo"><svg><use href="#i-pin"/></svg></span>
        <div>
          <small>نشانی پاتوق</small>
          <b>اصفهان، چهارباغ بالا، خیابان شهید نیکبخت غربی، رو به روی دادگستری، مسجد محمودیه</b>
          <a class="info-link" href="https://eitaa.com/hanief_ir" target="_blank" rel="noopener noreferrer"><svg><use href="#i-send"/></svg><span>کانال ایتای حنیف</span><i>↗</i></a>
        </div>
      </div>
      <span class="info-ornament" aria-hidden="true"></span>
    </div>
  </div>
</section>

<!-- ═══════════ دربارهٔ ما ═══════════ -->
<section class="wrap about" id="about" aria-labelledby="aboutTitle">
  <div class="about-copy reveal">
    <span class="kicker"><i class="dot"></i> hanief // دربارهٔ ما</span>
    <h2 id="aboutTitle">حنیف؛ جایی که بازی بهانه است و رفاقت، اصل ماجرا.</h2>
    <div class="about-text">
      <p>حنیف از یک دورهمی کوچک شروع شد؛ چند دانش‌آموز و دانشجو که می‌خواستند بعد از مدرسه و دانشگاه جای امنی برای بازی، یادگیری و خندیدن داشته باشند. حالا حنیف یک پاتوق دیجیتال است: مراسم و اردوها، شب‌های بازی، دسته‌های لحظه‌ها و گفت‌وگویی که به‌زودی میاد و خاطره‌های واقعی بچه‌ها را نگه می‌دارد.</p>
      <p>اینجا هر کسی با اسم خودش شناخته می‌شود، صدایش شنیده می‌شود و توی ساختن پاتوق سهیم است؛ همان «خودمونی‌ترین پاتوق» که توی شعارمان قولش را داده‌ایم.</p>
    </div>
    <div class="about-stats">
      <div><span class="ico3d"><svg><use href="#i-users"/></svg></span><span class="about-num"><b><?= e(n($statMembers)) ?></b><small>عضو</small></span></div>
      <div><span class="ico3d ico3d--indigo"><svg><use href="#i-star8"/></svg></span><span class="about-num"><b><?= e(n($statMoments)) ?></b><small>لحظه</small></span></div>
      <div><span class="ico3d ico3d--cyan"><svg><use href="#i-trophy"/></svg></span><span class="about-num"><b><?= e(n($statCeremonies)) ?></b><small>مراسم و رویداد</small></span></div>
    </div>
  </div>
</section>
</main>

<div class="viewer" id="viewer" role="dialog" aria-modal="true" aria-labelledby="viewerTitle" hidden>
  <div class="viewer-back" data-close></div>
  <div class="viewer-panel" role="document">
    <div class="viewer-head">
      <button class="viewer-backbtn" id="viewerBack" type="button" aria-label="بازگشت" hidden><svg><use href="#i-arrow"/></svg></button>
      <span class="ico3d" id="viewerIco"><svg><use href="#i-trophy"/></svg></span>
      <div><h3 id="viewerTitle">مراسم</h3><p id="viewerDesc"></p></div>
      <button class="viewer-x" type="button" data-close aria-label="بستن">✕</button>
    </div>
    <div class="viewer-body" id="viewerBody"></div>
  </div>
</div>

<script>
window.HANIEF_MOMENTS = <?= json_encode($momentData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>
<script src="<?= e(asset('js/concept_home.js')) ?>?v=12"></script>

<?php
/**
 * Admin – لحظه‌ها (events): create (upload image/short video/gif + title/text),
 * fixed four categories, home placement toggles, and geometric frame previews
 * showing exactly which home shape each photo/video will appear in.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
require_perm('events');

/* Fixed four لحظه‌ها categories — no free-form category manager anymore. */
$fixedCats = [
    ['name' => 'مراسم',       'icon' => 'i-trophy', 'icon2' => 'i-calendar', 'label' => 'مراسم و اردو'],
    ['name' => 'شب‌های بازی', 'icon' => 'i-game',   'icon2' => 'i-game',     'label' => 'هر پنجشنبه'],
    ['name' => 'دورهمی',      'icon' => 'i-users',  'icon2' => 'i-users',    'label' => 'خودمونی'],
    ['name' => 'هنر',         'icon' => 'i-bolt',   'icon2' => 'i-bolt',     'label' => 'هنر'],
];
function events_fixed_category(string $name): ?array
{
    $name = trim($name);
    if ($name === 'دورهمی‌ها' || $name === 'دورهمی ها' || $name === 'دورهمیها') {
        $name = 'دورهمی';
    }
    $row = q_one('SELECT * FROM event_categories WHERE name = ? LIMIT 1', [$name]);
    if ($row) {
        return $row;
    }
    return null;
}
$weekIconWhitelist = ['i-star8', 'i-game', 'i-trophy', 'i-users', 'i-clock', 'i-spark', 'i-bolt', 'i-pin'];
function events_week_icon(string $icon): string
{
    global $weekIconWhitelist;
    return in_array($icon, $weekIconWhitelist, true) ? $icon : 'i-star8';
}
foreach ($fixedCats as $ord => $fc) {
    if (!events_fixed_category($fc['name'])) {
        db_insert('event_categories', ['name' => $fc['name'], 'sort_order' => $ord + 1, 'created_at' => date('Y-m-d H:i:s')]);
    }
}

if (is_post()) {
    require_csrf();
    $title = post('title');
    $body = post('body');
    if ($title === '') {
        flash_set('error', t('err_required'));
        redirect(admin_path() . '/events');
    }
    $mediaPath = null;
    $mediaType = null;
    $up = upload_file('media', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'mov'], (int)config('uploads_max_mb', 25));
    if ($up['ok']) {
        $mediaPath = $up['path'];
        $mediaType = $up['type'];
    } elseif ($up['error'] !== 'no_file') {
        flash_set('error', upload_error_message($up['error']));
        redirect(admin_path() . '/events');
    }
    $showHome = isset($_POST['show_home']) && in_array((string)$_POST['show_home'], ['1', 'on', 'true'], true);
    $showWeek = isset($_POST['show_week']) && in_array((string)$_POST['show_week'], ['1', 'on', 'true'], true);
    $weekIcon = events_week_icon(post('week_icon', 'i-star8'));
    $dateLabel = trim(post('date_label'));
    $dateLabel = $dateLabel !== '' ? mb_substr($dateLabel, 0, 190) : null;
    $catName = post('category_name');
    if ($catName === '' && (int)post('category_id') > 0) {
        $catRow = q_one('SELECT name FROM event_categories WHERE id = ?', [(int)post('category_id')]);
        $catName = $catRow ? (string)$catRow['name'] : '';
    }
    $cat = events_fixed_category($catName);
    $eid = db_insert('events', [
        'title' => mb_substr($title, 0, 190),
        'body' => $body !== '' ? mb_substr($body, 0, 4000) : null,
        'media_path' => $mediaPath,
        'media_type' => $mediaType,
        'show_home' => ($showHome && in_array((string)$mediaType, ['image', 'gif', 'video'], true)) ? 1 : 0,
        'show_week' => $showWeek ? 1 : 0,
        'week_icon' => $weekIcon,
        'date_label' => $dateLabel,
        'category_id' => $cat ? (int)$cat['id'] : null,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    // Multiple gallery frames (photos / videos) for the moments viewer.
    if (isset($_FILES['gallery']) && is_array($_FILES['gallery']['name'])) {
        $count = count($_FILES['gallery']['name']);
        for ($i = 0; $i < $count; $i++) {
            $one = [
                'name' => $_FILES['gallery']['name'][$i],
                'type' => $_FILES['gallery']['type'][$i],
                'tmp_name' => $_FILES['gallery']['tmp_name'][$i],
                'error' => $_FILES['gallery']['error'][$i],
                'size' => $_FILES['gallery']['size'][$i],
            ];
            if ((int)$one['error'] === UPLOAD_ERR_NO_FILE) continue;
            $gup = store_upload($one, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm', 'mov'], (int)config('uploads_max_mb', 25));
            if ($gup['ok']) {
                db_insert('event_media', [
                    'event_id' => $eid,
                    'file' => $gup['path'],
                    'media_type' => $gup['type'],
                    'sort_order' => $i,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
    flash_set('success', t('adm_saved'));
    redirect(admin_path() . '/events');
}

$categories = [];
foreach ($fixedCats as $fc) {
    $row = events_fixed_category($fc['name']);
    if ($row) {
        $row['events_count'] = (int)q_val('SELECT COUNT(*) FROM events WHERE category_id = ?', [(int)$row['id']]);
        $categories[] = $row;
    }
}
$categoryNames = array_map(static fn($c) => (string)$c['name'], $categories);
$events = q_all('SELECT e.*, c.name AS category_name FROM events e LEFT JOIN event_categories c ON c.id = e.category_id ORDER BY e.id DESC');
$homeCount = 0;
foreach ($events as $ev) {
    if ((int)$ev['show_home'] === 1 && in_array((string)$ev['media_type'], ['image', 'gif', 'video'], true)) {
        $homeCount++;
    }
}

$adminTitle = t('adm_events');
$adminSub = t('events_sub');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . $adminTitle;
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'events';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="ev-cats-fixed" id="event-categories">
  <span class="ev-cats-label"><?= icon('folder') ?>دسته‌های ثابت لحظه‌ها:</span>
  <?php foreach ($categories as $idx => $cat): ?>
    <span class="event-cat-chip event-cat-chip--fixed">
      <span class="ev-cat-dot ev-cat-dot--<?= (int)$idx ?>"></span>
      <strong><?= e($cat['name']) ?></strong>
      <span class="event-cat-count"><?= e(n((int)$cat['events_count'])) ?></span>
    </span>
  <?php endforeach; ?>
</div>

<div class="ev-create-layout">
  <div class="card ev-create-form">
    <h2 class="card-title"><?= icon('plus') ?><?= e(t('adm_new_event')) ?></h2>
    <form method="post" action="<?= e(url(admin_path() . '/events')) ?>" enctype="multipart/form-data" id="evCreateForm">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field">
          <label for="ev-title"><?= e(t('title')) ?> <span class="req">*</span></label>
          <input class="input" id="ev-title" name="title" required maxlength="190">
        </div>
        <div class="field">
          <label for="ev-cat"><?= e(t('adm_event_category')) ?></label>
          <select class="select" id="ev-cat" name="category_name">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat['name']) ?>" data-cat-index="<?= (int)array_search($cat['name'], $categoryNames, true) ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="ev-body"><?= e(t('description')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <textarea class="textarea" id="ev-body" name="body" maxlength="4000"></textarea>
      </div>
      <div class="field">
        <label for="ev-media"><?= e(t('adm_event_media')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="file-input" id="ev-media" type="file" name="media" accept="image/*,video/mp4,video/webm,.gif">
        <div class="hint"><?= e(t('adm_event_media_hint')) ?></div>
      </div>
      <div class="field">
        <label for="ev-gallery"><?= e('قاب‌های بیشتر برای گالری لحظه‌ها') ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="file-input" id="ev-gallery" type="file" name="gallery[]" multiple accept="image/*,video/mp4,video/webm,.gif">
        <div class="hint">چندین عکس یا فیلم را هم‌زمان انتخاب کن تا در نمایشگر «لحظه‌ها» نمایش داده شوند.</div>
      </div>
      <div class="field">
        <label class="check-row">
          <input type="checkbox" name="show_home" value="1" id="ev-show-home">
          <span><?= e(t('adm_event_show_home')) ?></span>
        </label>
        <div class="hint"><?= e(t('adm_event_show_home_hint')) ?> (عکس، گیف یا فیلم؛ در قاب اصلی، قاب طاقی یا اسلایدهای بالای سایت دیده می‌شود.)</div>
      </div>
      <div class="field">
        <label class="check-row">
          <input type="checkbox" name="show_week" value="1" id="ev-show-week">
          <span>نمایش در «این هفته در پاتوق» (فهرست کنار هیرو)</span>
        </label>
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="ev-week-icon">آیکون فهرست هفته</label>
          <select class="select" id="ev-week-icon" name="week_icon">
            <?php foreach ([
                'i-star8' => 'ستاره', 'i-game' => 'دستهٔ بازی', 'i-trophy' => 'جام', 'i-users' => 'افراد',
                'i-clock' => 'ساعت', 'i-spark' => 'درخشش', 'i-bolt' => 'برق', 'i-pin' => 'مکان',
            ] as $wv => $wl): ?>
              <option value="<?= e($wv) ?>"><?= e($wl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="ev-date-label">برچسب تاریخ / توضیح کوتاه فهرست هفته <span class="opt">(<?= e(t('optional')) ?>)</span></label>
          <input class="input" id="ev-date-label" name="date_label" maxlength="190" placeholder="مثلاً پنجشنبه ۱۸ بهمن · ساعت ۱۸">
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= icon('calendar') ?><?= e(t('adm_event_create')) ?></button>
      </div>
    </form>
  </div>

  <aside class="card ev-shape-side" aria-label="شکل قاب‌های عکس در صفحهٔ اصلی">
    <h2 class="card-title"><?= icon('star8') ?>عکست کجا می‌نشیند؟</h2>
    <p class="p-note">شکل هندسی قاب‌های صفحهٔ اصلی همین‌جاست؛ با انتخاب دسته، عکس و «نمایش در خانه» پیش‌نمایش زندهٔ همین کادرها عوض می‌شود.</p>
    <div class="ev-shapes" id="evShapes" data-cat="0">
      <div class="ev-shape-group">
        <div class="ev-shape-title"><b>قاب اصلی هیرو</b><small>برش گوشه‌دار ۱۶:۹ — جدیدترین عکسِ «نمایش در خانه»</small></div>
        <figure class="shape-frame shape-frame--notch" data-shape="hero-main">
          <img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt="">
          <figcaption>frame--notch · 16/9</figcaption>
        </figure>
      </div>
      <div class="ev-shape-group">
        <div class="ev-shape-title"><b>قاب طاقی هیرو</b><small>طاقی ۴:۵ — دومین عکسِ «نمایش در خانه»</small></div>
        <figure class="shape-frame shape-frame--arch" data-shape="hero-arch">
          <img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt="">
          <figcaption>frame--arch · 4/5</figcaption>
        </figure>
      </div>
      <div class="ev-shape-group ev-shape-group--wide">
        <div class="ev-shape-title"><b>کارت‌های لحظه‌ها</b><small>هر دسته یک کارت با شکل مخصوص خودش دارد؛ عکس‌ها به‌صورت قاب‌های روی‌هم می‌نشینند.</small></div>
        <div class="ev-shape-cards">
          <div class="shape-card-preview" data-card="0">
            <div class="shape-stack shape-stack--feature">
              <span class="shape-st st--3"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
              <span class="shape-st st--2"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
              <span class="shape-st st--1"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
            </div>
            <b>مراسم</b><small>کارت ویژه: قاب ۱۶:۹ + ۴:۳ + ۱:۱</small>
          </div>
          <div class="shape-card-preview" data-card="1">
            <div class="shape-stack shape-stack--small">
              <span class="shape-st st--2"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
              <span class="shape-st st--1"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
            </div>
            <b>شب‌های بازی</b><small>کارت کوچک: قاب ۱۶:۹ + ۴:۳</small>
          </div>
          <div class="shape-card-preview" data-card="2">
            <div class="shape-stack shape-stack--small">
              <span class="shape-st st--2"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
              <span class="shape-st st--1"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
            </div>
            <b>دورهمی</b><small>کارت کوچک: قاب ۱۶:۹ + ۴:۳</small>
          </div>
          <div class="shape-card-preview" data-card="3">
            <div class="shape-stack shape-stack--wide">
              <span class="shape-st st--2"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
              <span class="shape-st st--1"><img src="<?= e(asset('img/placeholder-frame.svg')) ?>" alt=""></span>
            </div>
            <b>هنر</b><small>کارت عریض: قاب ۱۶:۹ + ۴/۳ (۴۲٪ عرض کارت)</small>
          </div>
        </div>
      </div>
      <p class="ev-shape-now" id="evShapeNow">دستهٔ انتخاب‌شده: <b>مراسم</b> · نمایش در خانه: <b>خاموش</b></p>
    </div>
  </aside>
</div>

<div class="card">
  <h2 class="card-title"><?= icon('calendar') ?><?= e(t('events_title')) ?></h2>
  <?php if (!$events): ?>
    <p class="muted mb-0"><?= e(t('adm_event_none')) ?></p>
  <?php endif; ?>
  <div class="events-grid">
    <?php foreach ($events as $i => $ev): ?>
      <?php
      $evCatIdx = array_search((string)($ev['category_name'] ?? ''), $categoryNames, true);
      if ($evCatIdx === false && ($ev['category_name'] ?? '') === 'دورهمی‌ها') { $evCatIdx = 2; }
      $isHome = (int)($ev['show_home'] ?? 0) === 1 && in_array((string)$ev['media_type'], ['image', 'gif', 'video'], true);
      $shapeLabels = [0 => 'کارت ویژهٔ مراسم (۱۶:۹ + ۴:۳ + ۱:۱)', 1 => 'کارت کوچک شب‌های بازی (۱۶:۹ + ۴:۳)', 2 => 'کارت کوچک دورهمی (۱۶:۹ + ۴:۳)', 3 => 'کارت عریض هنر (۱۶:۹ + ۴:۳)'];
      ?>
      <article class="event-card" style="box-shadow:none">
        <?php if (!empty($ev['media_path'])): ?>
          <div class="event-media">
            <?php if ($ev['media_type'] === 'video'): ?>
              <video src="<?= e(upload_url($ev['media_path'])) ?>" playsinline muted autoplay preload="metadata" data-preview-sec="10" data-video-mode="inline"></video>
            <?php else: ?>
              <img src="<?= e(upload_url($ev['media_path'])) ?>" alt="" loading="lazy">
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="event-body">
          <div class="flex between" style="gap:8px;align-items:flex-start">
            <h3 class="event-title" style="margin:0"><?= e($ev['title']) ?></h3>
            <form method="post" action="<?= e(url(admin_path() . '/events/' . (int)$ev['id'] . '/delete')) ?>" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
              <?= csrf_field() ?>
              <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?></button>
            </form>
          </div>
          <div class="flex wrap" style="gap:6px;margin:6px 0">
            <span class="badge <?= !empty($ev['category_name']) ? 'badge-admin' : 'badge-expired' ?>"><?= icon('folder') ?><?= e($ev['category_name'] ?? t('events_uncategorized')) ?></span>
            <?php if ($evCatIdx !== false): ?>
              <span class="ev-shape-badge" title="<?= e($shapeLabels[(int)$evCatIdx]) ?>"><span class="ev-shape-ico ev-shape-ico--<?= (int)$evCatIdx ?>"></span><?= e(['مراسم', 'شب‌های بازی', 'دورهمی', 'هنر'][(int)$evCatIdx]) ?>: <?= e(['ویژه ۱۶:۹+۴:۳+۱:۱', 'کوچک ۱۶:۹+۴:۳', 'کوچک ۱۶:۹+۴:۳', 'عریض ۱۶:۹+۴:۳'][(int)$evCatIdx]) ?></span>
            <?php endif; ?>
            <?php if ($isHome): ?>
              <span class="ev-shape-badge ev-shape-badge--home" title="در قاب اصلی/طاقی هیرو صفحهٔ اصلی"><span class="ev-shape-ico ev-shape-ico--notch"></span>هیرو: قاب گوشه‌دار ۱۶:۹ / طاقی ۴:۵</span>
            <?php endif; ?>
            <?php if ((int)($ev['show_week'] ?? 0) === 1): ?>
              <span class="ev-shape-badge" title="در فهرست «این هفته در پاتوق» صفحهٔ اصلی">این هفته در پاتوق</span>
            <?php endif; ?>
          </div>
          <?php if (!empty($ev['body'])): ?><div class="event-text mt-1"><?= e($ev['body']) ?></div><?php endif; ?>
          <?php $gallery = q_all('SELECT * FROM event_media WHERE event_id = ? ORDER BY sort_order, id', [(int)$ev['id']]); ?>
          <?php if ($gallery): ?>
            <div class="flex wrap" style="gap:6px;margin:8px 0">
              <?php foreach (array_slice($gallery, 0, 6) as $g): ?>
                <span class="ev-thumb" style="width:56px;height:44px">
                  <?php if ($g['media_type'] === 'video'): ?><video src="<?= e(upload_url($g['file'])) ?>" playsinline muted autoplay preload="metadata" data-preview-sec="10" data-video-mode="inline"></video>
                  <?php else: ?><img src="<?= e(upload_url($g['file'])) ?>" alt=""><?php endif; ?>
                </span>
              <?php endforeach; ?>
              <span class="badge badge-admin"><?= e(n(count($gallery))) ?> قاب</span>
            </div>
          <?php endif; ?>
          <span class="event-date"><?= icon('calendar') ?><?= e(fmt_date($ev['created_at'], true)) ?></span>
          <form class="event-cat-move" method="post" action="<?= e(url(admin_path() . '/events/' . (int)$ev['id'] . '/category')) ?>">
            <?= csrf_field() ?>
            <select class="select select-sm" name="category_id" aria-label="<?= e(t('adm_event_category')) ?>">
              <option value="0"><?= e(t('adm_event_category_choose')) ?></option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= (int)($ev['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-outline btn-sm" type="submit"><?= e(t('adm_event_category_move')) ?></button>
          </form>
          <form class="event-cat-move" method="post" action="<?= e(url(admin_path() . '/events/' . (int)$ev['id'] . '/week')) ?>" style="flex-wrap:wrap;gap:6px">
            <?= csrf_field() ?>
            <input type="hidden" name="show_week" value="0">
            <label class="check-row" style="margin:0"><input type="checkbox" name="show_week" value="1" <?= (int)($ev['show_week'] ?? 0) === 1 ? 'checked' : '' ?>><span>این هفته</span></label>
            <select class="select select-sm" name="week_icon" aria-label="آیکون فهرست هفته">
              <?php foreach (['i-star8' => 'ستاره', 'i-game' => 'بازی', 'i-trophy' => 'جام', 'i-users' => 'افراد', 'i-clock' => 'ساعت', 'i-spark' => 'درخشش', 'i-bolt' => 'برق', 'i-pin' => 'مکان'] as $wv => $wl): ?>
                <option value="<?= e($wv) ?>" <?= ((string)($ev['week_icon'] ?? 'i-star8')) === $wv ? 'selected' : '' ?>><?= e($wl) ?></option>
              <?php endforeach; ?>
            </select>
            <input class="input select-sm" name="date_label" maxlength="190" value="<?= e((string)($ev['date_label'] ?? '')) ?>" placeholder="برچسب تاریخ (اختیاری)" style="min-width:150px;flex:1">
            <button class="btn btn-outline btn-sm" type="submit">ذخیرهٔ هفته</button>
          </form>
          <?php if (!empty($ev['media_path']) && in_array((string)$ev['media_type'], ['image', 'gif', 'video'], true)): ?>
            <form class="event-home-toggle" method="post" action="<?= e(url(admin_path() . '/events/' . (int)$ev['id'] . '/home')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="show_home" value="0">
              <label class="check-row">
                <input type="checkbox" name="show_home" value="1" <?= (int)($ev['show_home'] ?? 0) === 1 ? 'checked' : '' ?> onchange="this.form.submit()">
                <span><?= e(t('adm_event_home_col')) ?></span>
              </label>
              <noscript><button class="btn btn-outline btn-sm" type="submit"><?= e(t('save')) ?></button></noscript>
              <?php if ((int)($ev['show_home'] ?? 0) === 1): ?>
                <span class="badge badge-open"><?= e(t('adm_event_on_home')) ?></span>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<script>
(function () {
  var shapes = document.getElementById('evShapes');
  var form = document.getElementById('evCreateForm');
  if (!shapes || !form) return;
  var catSel = document.getElementById('ev-cat');
  var showHome = document.getElementById('ev-show-home');
  var mediaIn = document.getElementById('ev-media');
  var nowEl = document.getElementById('evShapeNow');
  var heroShapes = shapes.querySelectorAll('.shape-frame[data-shape]');
  var cardPreviews = shapes.querySelectorAll('.shape-card-preview');
  var catNames = <?= json_encode(array_values($categoryNames), JSON_UNESCAPED_UNICODE) ?>;
  var placeholder = <?= json_encode(asset('img/placeholder-frame.svg')) ?>;
  var objectUrl = '';

  function currentCat() {
    var opt = catSel && catSel.options[catSel.selectedIndex];
    var idx = opt ? parseInt(opt.getAttribute('data-cat-index'), 10) : 0;
    return isNaN(idx) ? 0 : idx;
  }
  function isVideoUrl(url) {
    return /\.(mp4|webm|m4v|mov)(\?|$)/i.test(url || '');
  }
  function setMedia(container, url, video, dim) {
    if (!container) return;
    var img = container.querySelector('img');
    var vid = container.querySelector('video.ev-prev-video');
    container.classList.toggle('is-dim', !!dim);
    if (video && url) {
      if (img) img.style.visibility = 'hidden';
      if (!vid) {
        vid = document.createElement('video');
        vid.className = 'ev-prev-video';
        vid.muted = true;
        vid.loop = true;
        vid.autoplay = true;
        vid.playsInline = true;
        vid.setAttribute('playsinline', '');
        vid.setAttribute('muted', '');
        vid.setAttribute('data-preview-sec', '10');
        vid.setAttribute('data-video-mode', 'inline');
        container.appendChild(vid);
      }
      if (vid.getAttribute('src') !== url) {
        vid.setAttribute('src', url);
        try { vid.currentTime = 0; } catch (e) {}
      }
      try { var pr = vid.play(); if (pr && pr.catch) pr.catch(function () {}); } catch (e) {}
    } else {
      if (vid) vid.remove();
      if (img) {
        img.style.visibility = '';
        if (url) img.src = url;
      }
    }
  }
  function renderPreview() {
    var idx = currentCat();
    shapes.setAttribute('data-cat', String(idx));
    var isHome = !!(showHome && showHome.checked);
    var f = mediaIn && mediaIn.files && mediaIn.files[0] ? mediaIn.files[0] : null;
    var isVideo = !!(f && /^video\//.test(f.type));
    var url = objectUrl || '';
    var hasVisual = !!url;
    cardPreviews.forEach(function (card, i) {
      card.classList.toggle('is-target', i === idx);
      card.classList.toggle('is-dim', i !== idx);
      var top = card.querySelector('.shape-st.st--1');
      if (top) {
        if (i === idx && hasVisual) {
          setMedia(top, url, isVideo, false);
        } else {
          setMedia(top, placeholder, false, false);
        }
      }
    });
    heroShapes.forEach(function (shape) {
      var show = isHome && hasVisual;
      setMedia(shape, show ? url : placeholder, show ? isVideo : false, !show);
    });
    if (nowEl) {
      var catTxt = catNames[Math.min(idx, catNames.length - 1)] || '';
      nowEl.innerHTML = 'دستهٔ انتخاب‌شده: <b></b> · نمایش در خانه: <b></b>';
      var bs = nowEl.querySelectorAll('b');
      if (bs[0]) bs[0].textContent = catTxt;
      if (bs[1]) bs[1].textContent = isHome ? 'روشن' : 'خاموش';
    }
  }
  if (mediaIn) mediaIn.addEventListener('change', function () {
    if (objectUrl) { try { URL.revokeObjectURL(objectUrl); } catch (e) {} objectUrl = ''; }
    var f = mediaIn.files && mediaIn.files[0];
    if (f && /^(image|video)\//.test(f.type) && window.URL && URL.createObjectURL) {
      objectUrl = URL.createObjectURL(f);
    }
    renderPreview();
  });
  if (catSel) catSel.addEventListener('change', renderPreview);
  if (showHome) showHome.addEventListener('change', renderPreview);
  renderPreview();
})();
</script>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

<?php
/**
 * Public – all events, displayed as saved category lists.
 */
defined('HANIEF_ROOT') || exit;

$pageTitle = t('events_title');
$activeNav = 'events';
$categories = q_all('SELECT * FROM event_categories ORDER BY sort_order ASC, id ASC');
$events = q_all('SELECT * FROM events ORDER BY id DESC');

$byCat = [];
$uncategorized = [];
foreach ($events as $ev) {
    $cid = (int)($ev['category_id'] ?? 0);
    if ($cid > 0) {
        $byCat[$cid][] = $ev;
    } else {
        $uncategorized[] = $ev;
    }
}

require HANIEF_ROOT . '/inc/layout_header.php';
?>
<section class="section section-alt pattern-bg" style="padding-bottom:40px">
  <div class="container">
    <div class="sec-head">
      <span class="sec-kicker">HANEEF // EVENTS</span>
      <h1 class="sec-title"><?= e(t('events_title')) ?></h1>
      <p class="sec-sub"><?= e(t('events_sub')) ?></p>
    </div>

    <?php if ($categories): ?>
      <nav class="event-cat-pills" aria-label="<?= e(t('events_categories')) ?>">
        <a class="event-cat-pill active" href="#ev-list-all"><?= icon('list') ?><?= e(t('events_all')) ?> <span><?= e(n(count($events))) ?></span></a>
        <?php foreach ($categories as $cat): ?>
          <a class="event-cat-pill" href="#ev-cat-<?= (int)$cat['id'] ?>"><?= icon('folder') ?><?= e($cat['name']) ?> <span><?= e(n(count($byCat[(int)$cat['id']] ?? []))) ?></span></a>
        <?php endforeach; ?>
        <?php if ($uncategorized): ?>
          <a class="event-cat-pill" href="#ev-cat-none"><?= icon('folder') ?><?= e(t('events_uncategorized')) ?> <span><?= e(n(count($uncategorized))) ?></span></a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>

    <div id="ev-list-all">
      <?php if (!$events): ?>
        <div class="empty"><div class="empty-icon">📅</div><?= e(t('events_empty')) ?></div>
      <?php elseif (!$categories): ?>
        <div class="events-grid">
          <?php foreach ($events as $i => $ev): ?>
            <?php $featured = ($i === 0); require HANIEF_ROOT . '/pages/public/_event_card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <?php $firstCard = true; ?>
        <?php foreach ($categories as $cat): ?>
          <?php $list = $byCat[(int)$cat['id']] ?? []; ?>
          <section class="event-list" id="ev-cat-<?= (int)$cat['id'] ?>">
            <div class="events-cat-head">
              <h2 class="events-cat-title"><?= icon('folder') ?><span><?= e($cat['name']) ?></span></h2>
              <span class="badge badge-admin"><?= e(n(count($list))) ?> <?= e(t('events_title')) ?></span>
            </div>
            <?php if ($list): ?>
              <div class="events-grid">
                <?php foreach ($list as $li => $ev): ?>
                  <?php $featured = ($li === 0); require HANIEF_ROOT . '/pages/public/_event_card.php'; ?>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="muted event-list-empty"><?= e(t('events_cat_none')) ?></p>
            <?php endif; ?>
          </section>
        <?php endforeach; ?>
        <?php if ($uncategorized): ?>
          <section class="event-list" id="ev-cat-none">
            <div class="events-cat-head">
              <h2 class="events-cat-title"><?= icon('folder') ?><span><?= e(t('events_uncategorized')) ?></span></h2>
              <span class="badge badge-expired"><?= e(n(count($uncategorized))) ?> <?= e(t('events_title')) ?></span>
            </div>
            <div class="events-grid">
              <?php foreach ($uncategorized as $li => $ev): ?>
                <?php $featured = ($li === 0); require HANIEF_ROOT . '/pages/public/_event_card.php'; ?>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="center" style="margin-top:22px"><a class="btn btn-outline" href="<?= e(url('')) ?>#moments"><svg><use href="#i-star8"/></svg>بازگشت به لحظه‌ها</a></div>
  </div>
</section>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

<?php
/**
 * Admin – manage one ceremony (مراسم): details, cover/date, plain questions, registrations.
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/qa.php';
require_admin();
require_perm('tournaments');

$tid = (int)($params[0] ?? 0);
$tournament = q_one('SELECT * FROM tournaments WHERE id = ?', [$tid]);
if (!$tournament) {
    render_error_page(404);
}

if (is_post()) {
    require_csrf();
    $title = post('title');
    $description = post('description');
    $eventDate = trim(post('event_date'));
    if ($eventDate !== '' && !preg_match('~^\d{4}-\d{2}-\d{2}$~', $eventDate)) {
        $eventDate = '';
    }
    if ($title === '') {
        flash_set('error', t('err_required'));
        redirect(admin_path() . '/tournaments/' . $tid);
    }
    $data = [
        'title' => mb_substr($title, 0, 190),
        'description' => $description !== '' ? mb_substr($description, 0, 3000) : null,
        'event_date' => $eventDate !== '' ? $eventDate : null,
    ];
    $up = upload_file('image', ['jpg', 'jpeg', 'png', 'webp'], 12);
    if ($up['ok']) {
        $data['image'] = $up['path'];
    } elseif ($up['error'] !== 'no_file') {
        flash_set('error', upload_error_message($up['error']));
        redirect(admin_path() . '/tournaments/' . $tid);
    }
    if (isset($_POST['remove_image']) && (string)$_POST['remove_image'] === '1' && empty($data['image'])) {
        $data['image'] = null;
    }
    db_update('tournaments', $data, 'id = ?', [$tid]);
    flash_set('success', t('adm_saved'));
    redirect(admin_path() . '/tournaments/' . $tid);
}

$questions = q_all('SELECT * FROM tournament_questions WHERE tournament_id = ? ORDER BY sort ASC, id ASC', [$tid]);
$entries = q_all(
    'SELECT e.*, u.full_name, u.email, u.phone, u.username
     FROM tournament_entries e JOIN users u ON u.id = e.user_id
     WHERE e.tournament_id = ? ORDER BY e.id DESC',
    [$tid]
);

$adminTitle = $tournament['title'];
$adminSub = 'مراسم‌ها';
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . $tournament['title'];
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'tournaments';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>
<div class="flex wrap between mb-2" style="gap:10px">
  <a class="btn btn-outline btn-sm" href="<?= e(url(admin_path() . '/tournaments')) ?>"><?= icon('arrow') ?><?= e(t('adm_tournaments')) ?></a>
  <div class="flex wrap" style="gap:8px">
    <form method="post" action="<?= e(url(admin_path() . '/tournaments/' . $tid . '/status')) ?>" style="margin:0">
      <?= csrf_field() ?>
      <?php if ($tournament['status'] === 'open'): ?>
        <button class="btn btn-outline btn-sm" type="submit"><?= icon('lock') ?><?= e(t('adm_tournament_closed')) ?></button>
      <?php else: ?>
        <button class="btn btn-green btn-sm" type="submit"><?= icon('check') ?><?= e(t('adm_tournament_open')) ?></button>
      <?php endif; ?>
    </form>
    <form method="post" action="<?= e(url(admin_path() . '/tournaments/' . $tid . '/delete')) ?>" style="margin:0" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
      <?= csrf_field() ?>
      <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?><?= e(t('delete')) ?></button>
    </form>
  </div>
</div>

<div class="card ceremony-edit-card">
  <h2 class="card-title"><?= icon('trophy') ?><?= e($tournament['title']) ?> — <?= $tournament['status'] === 'open' ? e(t('status_open')) : e(t('status_closed')) ?></h2>
  <?php if (!empty($tournament['image'])): ?>
    <div class="ceremony-edit-cover"><img src="<?= e(upload_url($tournament['image'])) ?>" alt="<?= e($tournament['title']) ?>"></div>
  <?php endif; ?>
  <form method="post" action="<?= e(url(admin_path() . '/tournaments/' . $tid)) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field">
        <label for="t-title"><?= e(t('title')) ?> <span class="req">*</span></label>
        <input class="input" id="t-title" name="title" required maxlength="190" value="<?= e($tournament['title']) ?>">
      </div>
      <div class="field">
        <label for="t-date">تاریخ برگزاری <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="input" id="t-date" name="event_date" type="date" dir="ltr" value="<?= e((string)($tournament['event_date'] ?? '')) ?>">
      </div>
    </div>
    <div class="field">
      <label for="t-desc"><?= e(t('description')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
      <textarea class="textarea" id="t-desc" name="description" maxlength="3000" rows="3"><?= e($tournament['description'] ?? '') ?></textarea>
    </div>
    <div class="form-grid">
      <div class="field">
        <label for="t-image">تصویر نمونهٔ مراسم <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="file-input" id="t-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
      </div>
      <?php if (!empty($tournament['image'])): ?>
        <div class="field">
          <label class="check-row">
            <input type="checkbox" name="remove_image" value="1">
            <span>حذف تصویر فعلی</span>
          </label>
        </div>
      <?php endif; ?>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?><?= e(t('save')) ?></button>
    </div>
  </form>
</div>

<div class="card" id="ceremony-questions">
  <h2 class="card-title"><?= icon('clipboard') ?><?= e(t('adm_questions')) ?></h2>
  <p class="p-note" style="margin-bottom:12px">سوال‌های این مراسم فقط «متن سوال» و در صورت نیاز «کادر توضیح نوشتن» هستند؛ پاسخ‌دهنده جوابش را در یک کادر متنی می‌نویسد.</p>
  <?php if (!$questions): ?>
    <p class="muted"><?= e(t('adm_q_none')) ?></p>
  <?php endif; ?>
  <?php foreach ($questions as $qi => $q): ?>
    <?php $hint = function_exists('question_hint') ? question_hint($q) : ''; ?>
    <div class="q-card">
      <div class="q-head">
        <span class="q-label"><?= e(n($qi + 1)) ?>. <?= e($q['label']) ?></span>
        <?php if ((int)$q['required'] === 1): ?>
          <span class="badge badge-pending"><?= e(t('required')) ?></span>
        <?php else: ?>
          <span class="badge badge-admin"><?= e(t('optional')) ?></span>
        <?php endif; ?>
        <form method="post" action="<?= e(url(admin_path() . '/questions/' . (int)$q['id'] . '/delete')) ?>" style="margin-inline-start:auto" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
          <?= csrf_field() ?>
          <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?></button>
        </form>
      </div>
      <?php if ($hint !== ''): ?>
        <div class="q-hint-box"><span>توضیح کادر پاسخ:</span> <?= e($hint) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <hr class="divider">
  <h3 class="card-title" style="font-size:15px"><?= icon('plus') ?><?= e(t('adm_add_question')) ?></h3>
  <form method="post" action="<?= e(url(admin_path() . '/tournaments/' . $tid . '/questions')) ?>" data-qform>
    <?= csrf_field() ?>
    <div class="field">
      <label for="q-label"><?= e(t('adm_q_label')) ?> <span class="req">*</span></label>
      <input class="input" id="q-label" name="label" required maxlength="500" placeholder="<?= e(t('adm_q_label_ph')) ?>">
    </div>
    <div class="field mt-2">
      <label for="q-details">کادر توضیح نوشتن <span class="opt">(<?= e(t('optional')) ?>)</span></label>
      <textarea class="textarea" id="q-details" name="details" maxlength="1000" rows="2" placeholder="اگر دوست داری زیر سوال توضیح یا راهنمایی برای نوشتن جواب بنویس؛ همین متن داخل کادر پاسخ نشان داده می‌شود."></textarea>
    </div>
    <div class="field mt-2">
      <label class="check-row">
        <input type="checkbox" name="required" value="1">
        <span><?= e(t('adm_q_required')) ?></span>
      </label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('plus') ?><?= e(t('adm_q_add')) ?></button>
    </div>
  </form>
</div>

<div class="card" id="entries">
  <h2 class="card-title"><?= icon('users') ?><?= e(t('adm_entries')) ?></h2>
  <?php if (!$entries): ?>
    <p class="muted mb-0"><?= e(t('adm_entries_none')) ?></p>
  <?php endif; ?>
  <?php foreach ($entries as $e): ?>
    <?php $eAnswers = json_decode((string)$e['answers'], true) ?: []; ?>
    <div class="entry-card">
      <div class="entry-head">
        <?= avatar_html(['id' => (int)$e['user_id'], 'full_name' => $e['full_name'], 'avatar' => null], 'sm') ?>
        <span class="entry-name"><?= e($e['full_name']) ?></span>
        <span class="entry-id"><?= e($e['email'] ?? $e['phone'] ?? '') ?></span>
        <span class="muted small"><?= e(fmt_date($e['created_at'], true)) ?></span>
        <?php if ($e['status'] === 'approved'): ?>
          <span class="badge badge-approved"><?= e(t('approved')) ?></span>
        <?php elseif ($e['status'] === 'rejected'): ?>
          <span class="badge badge-rejected"><?= e(t('rejected')) ?></span>
        <?php else: ?>
          <span class="badge badge-pending"><?= e(t('pending')) ?></span>
        <?php endif; ?>
        <span class="flex" style="margin-inline-start:auto;gap:6px">
          <?php if ($e['status'] !== 'approved'): ?>
            <form method="post" action="<?= e(url(admin_path() . '/entries/' . (int)$e['id'] . '/approve')) ?>">
              <?= csrf_field() ?>
              <button class="btn btn-green btn-sm" type="submit"><?= icon('check') ?><?= e(t('adm_entry_approve')) ?></button>
            </form>
          <?php endif; ?>
          <?php if ($e['status'] !== 'rejected'): ?>
            <form method="post" action="<?= e(url(admin_path() . '/entries/' . (int)$e['id'] . '/reject')) ?>">
              <?= csrf_field() ?>
              <button class="btn btn-danger btn-sm" type="submit"><?= icon('x') ?><?= e(t('adm_entry_reject')) ?></button>
            </form>
          <?php endif; ?>
        </span>
      </div>
      <div class="answer-list">
        <?php foreach ($questions as $q): ?>
          <div class="answer-item">
            <div class="answer-q"><?= e($q['label']) ?></div>
            <div class="answer-a"><?= render_answer($q, $eAnswers[$q['id']] ?? '') ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$questions): ?>
          <p class="muted small mb-0"><?= e(t('adm_q_none')) ?></p>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card" id="ceremony-gallery">
  <h2 class="card-title"><?= icon('image') ?>گالری عکس و فیلم این مراسم</h2>
  <p class="p-note" style="margin-bottom:10px">این قاب‌ها در بخش «لحظه‌ها ← مراسم» صفحهٔ اصلی و در گالری همین مراسم نمایش داده می‌شوند. عکس، گیف یا فیلم کوتاه مجاز است.</p>
  <?php $cerMedia = q_all('SELECT * FROM event_media WHERE tournament_id = ? ORDER BY sort_order, id', [$tid]); ?>
  <?php if ($cerMedia): ?>
    <div class="flex wrap" style="gap:10px;margin-bottom:14px">
      <?php foreach ($cerMedia as $cm): ?>
        <div style="width:150px">
          <div style="width:150px;height:100px;border-radius:14px;overflow:hidden;background:#eaf2ff;margin-bottom:6px">
            <?php if (($cm['media_type'] ?: '') === 'video'): ?>
              <video src="<?= e(upload_url($cm['file'])) ?>" playsinline muted autoplay loop preload="metadata" data-preview-sec="10" data-video-mode="inline" style="width:100%;height:100%;object-fit:cover;display:block"></video>
            <?php else: ?>
              <img src="<?= e(upload_url($cm['file'])) ?>" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block">
            <?php endif; ?>
          </div>
          <form method="post" action="<?= e(url(admin_path() . '/tournaments/' . $tid . '/media/' . (int)$cm['id'] . '/delete')) ?>" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>')">
            <?= csrf_field() ?>
            <button class="btn btn-danger btn-sm" type="submit" style="width:100%"><?= icon('trash') ?>حذف قاب</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="muted" style="margin-bottom:12px">هنوز قابی برای این مراسم ثبت نشده است.</p>
  <?php endif; ?>
  <form method="post" action="<?= e(url(admin_path() . '/tournaments/' . $tid . '/media')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field">
      <label for="cer-gallery-files">افزودن عکس / گیف / فیلم به گالری مراسم</label>
      <input class="file-input" id="cer-gallery-files" type="file" name="gallery[]" multiple accept="image/*,video/mp4,video/webm,.gif" required>
      <div class="hint">می‌توانی چند فایل را هم‌زمان انتخاب کنی؛ حداکثر حجم هر فایل <?= e(n((int)config('uploads_max_mb', 25))) ?> مگابایت.</div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= icon('plus') ?>افزودن به گالری</button>
    </div>
  </form>
</div>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

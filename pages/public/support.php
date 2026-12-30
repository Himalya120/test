<?php
/**
 * Public – support (ticket form, POST handler).
 * Rule: phone is mandatory, email is optional; replies arrive in the floating widget.
 * POST with X-Requested-With: fetch (or Accept: application/json) returns JSON.
 */
defined('HANIEF_ROOT') || exit;

function support_wants_json(): bool
{
    $xr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    return $xr === 'fetch' || $xr === 'xmlhttprequest' || str_contains($accept, 'application/json');
}

if (is_post()) {
    require_csrf();
    $u = current_user();
    $name = post('name');
    $phoneRaw = trim(post('contact'));
    $emailRaw = trim(post('email'));
    $body = trim(post('body'));
    if ($u) {
        if ($name === '') {
            $name = (string)$u['full_name'];
        }
        if ($phoneRaw === '') {
            $phoneRaw = (string)($u['phone'] ?? '');
        }
        if ($emailRaw === '') {
            $emailRaw = (string)($u['email'] ?? '');
        }
    }
    $redirect = post('redirect') === 'home' ? 'home' : 'support';

    $error = '';
    $phone = '';
    $email = null;
    $attachment = null;
    $up = support_store_upload($_FILES['file'] ?? []);
    if (!empty($up['ok'])) {
        $attachment = $up['path'];
    } elseif (($up['error'] ?? 'no_file') !== 'no_file') {
        $error = upload_error_message((string)$up['error']);
    }
    if ($error === '' && ($name === '' || $body === '')) {
        $error = t('err_required');
    } elseif ($phoneRaw === '') {
        $error = 'شمارهٔ تماس اجباری است.';
    } else {
        $phoneNorm = normalize_phone($phoneRaw);
        if (!is_valid_phone($phoneNorm) && !preg_match('~^0\d{9,10}$~', $phoneNorm)) {
            $error = 'شمارهٔ تماس معتبر نیست (مثلاً ۰۹۱۲۱۲۳۴۵۶۷).';
        } else {
            $phone = $phoneNorm;
        }
    }
    if ($error === '' && $emailRaw !== '') {
        if (!is_email($emailRaw)) {
            $error = 'ایمیل معتبر نیست.';
        } else {
            $email = mb_substr(strtolower($emailRaw), 0, 190);
        }
    }
    if ($error !== '') {
        if (support_wants_json()) {
            json_out(['ok' => false, 'error' => $error], 422);
        }
        flash_set('error', $error);
        redirect($redirect === 'home' ? '' : 'support');
    }

    $token = $u ? null : bin2hex(random_bytes(16));
    $now = date('Y-m-d H:i:s');
    $tid = (int)db_insert('support_tickets', [
        'user_id' => $u ? (int)$u['id'] : null,
        'token' => $token,
        'name' => mb_substr($name, 0, 120),
        'contact' => $phone,
        'email' => $email,
        'body' => mb_substr($body, 0, 3000),
        'attachment' => $attachment,
        'status' => 'open',
        'created_at' => $now,
    ]);
    if (support_wants_json()) {
        json_out([
            'ok' => true,
            'ticket' => [
                'id' => $tid,
                'token' => $token,
                'name' => mb_substr($name, 0, 120),
                'body' => mb_substr($body, 0, 3000),
                'reply' => null,
                'replied_at' => null,
                'attachment_url' => $attachment ? upload_url($attachment) : null,
                'status' => 'open',
                'created_at' => $now,
            ],
        ]);
    }
    flash_set('success', t('support_sent'));
    redirect($redirect === 'home' ? '' : 'support');
}

$pageTitle = t('support_title');
$activeNav = 'support';
require HANIEF_ROOT . '/inc/layout_header.php';
?>
<section class="section section-alt pattern-bg" style="padding-bottom:40px">
  <div class="container">
    <div class="sec-head">
      <span class="sec-kicker">HANEEF // SUPPORT</span>
      <h1 class="sec-title"><?= e(t('support_title')) ?></h1>
      <p class="sec-sub"><?= e(t('support_sub')) ?></p>
    </div>
    <div class="support-grid">
      <div class="support-info">
        <h3><?= e(t('support_title')) ?></h3>
        <p><?= e(t('support_sub')) ?></p>
        <ul class="support-points">
          <li><?= icon('check') ?><?= e(t('support_contact_hint')) ?></li>
          <li><?= icon('check') ?><?= e(t('tagline')) ?></li>
          <li><?= icon('check') ?><?= e(t('hero_stat_online')) ?></li>
        </ul>
      </div>
      <?php $supportRedirect = 'support'; require HANIEF_ROOT . '/pages/public/_support_form.php'; ?>
    </div>
    <?php $supUser = current_user(); if ($supUser):
      $supHistory = q_all('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY id DESC LIMIT 10', [(int)$supUser['id']]);
      if ($supHistory): ?>
      <div class="mt-3">
        <h3 style="margin-bottom:10px">تیکت‌های قبلی تو</h3>
        <?php foreach ($supHistory as $tk): ?>
          <div class="ticket-card">
            <div class="ticket-meta">
              <span><?= icon('clock') ?><?= e(fmt_date($tk['created_at'], true)) ?></span>
              <?php if ($tk['status'] === 'open'): ?><span class="badge badge-pending">در انتظار پاسخ</span><?php else: ?><span class="badge badge-approved">پاسخ داده شد</span><?php endif; ?>
            </div>
            <div class="ticket-body"><?= e($tk['body']) ?></div>
            <?php if (!empty($tk['attachment'])): ?>
              <p style="margin:8px 0 0"><a class="btn btn-outline btn-sm" href="<?= e(upload_url($tk['attachment'])) ?>" target="_blank" rel="noopener"><?= icon('paperclip') ?>مشاهدهٔ فایل پیوست</a></p>
            <?php endif; ?>
            <?php if (!empty($tk['reply'])): ?>
              <div class="ticket-reply" style="margin-bottom:0"><span class="who"><?= icon('send') ?> پاسخ پشتیبانی — <?= e(fmt_date($tk['replied_at'], true)) ?></span><?= e($tk['reply']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; endif; ?>
  </div>
</section>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

<?php
/**
 * Renders a full error page and exits.
 */
defined('HANIEF_ROOT') || exit;

function render_error_page(int $code, ?string $message = null): void
{
    http_response_code($code);
    $titles = [
        403 => t('no_permission'),
        404 => lang() === 'fa' ? 'صفحه‌ای که دنبالش بودی پیدا نشد.' : 'The page you were looking for was not found.',
        500 => lang() === 'fa' ? 'خطایی در سرور رخ داد.' : 'Something went wrong on the server.',
    ];
    $message = $message ?? ($titles[$code] ?? $titles[404]);
    $pageTitle = (string)$code;
    $activeNav = '';
    require HANIEF_ROOT . '/inc/layout_header.php';
    ?>
    <div class="error-page">
      <div>
        <div class="error-code"><?= e((string)$code) ?></div>
        <h2 style="font-weight:900;margin:8px 0 6px"><?= e($message) ?></h2>
        <p class="muted"><?= e(t('tagline')) ?></p>
        <div class="mt-3">
          <a class="btn btn-primary" href="<?= e(url('')) ?>"><?= icon('home') ?><?= e(t('back_home')) ?></a>
        </div>
      </div>
    </div>
    </main>
    <?php
    $mainClosedByPage = true;
    require HANIEF_ROOT . '/inc/layout_footer.php';
    exit;
}

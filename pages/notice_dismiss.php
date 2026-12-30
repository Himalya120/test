<?php
/**
 * Mark a top notice/banner as read for the current user (one-time banners).
 * Regular form POST redirects back; AJAX requests get JSON.
 */
defined('HANIEF_ROOT') || exit;

$me = current_user();
if (!$me) {
    if (wants_json()) {
        json_out(['ok' => false, 'error' => 'auth'], 401);
    }
    redirect('login');
}
if (!is_post()) {
    if (wants_json()) {
        json_out(['ok' => false, 'error' => 'method'], 405);
    }
    redirect('panel/dashboard');
}
if (!csrf_valid()) {
    if (wants_json()) {
        json_out(['ok' => false, 'error' => 'csrf'], 419);
    }
    redirect('panel/dashboard');
}

$kind = (string)post('kind');
$id = (int)post('id');
$ok = dismiss_top_notice($me, $kind, $id);

if (wants_json()) {
    json_out(['ok' => $ok]);
}

$return = (string)post('return');
$return = ltrim($return, '/');
if ($return === '' || preg_match('~^[a-z]+:~i', $return) || str_contains($return, '//') || str_contains($return, '..')) {
    $return = 'panel/dashboard';
}
redirect($return);

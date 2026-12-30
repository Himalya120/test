<?php
/**
 * Translations for Hanief (fa = default RTL, en = LTR).
 */
defined('HANIEF_ROOT') || exit;

function current_lang(): string
{
    $l = $_SESSION['lang'] ?? ($_COOKIE['hanief_lang'] ?? 'fa');
    return ($l === 'en') ? 'en' : 'fa';
}

function lang(): string
{
    return current_lang();
}

function is_rtl(): bool
{
    return lang() === 'fa';
}

function set_lang(string $l): void
{
    $l = ($l === 'en') ? 'en' : 'fa';
    $_SESSION['lang'] = $l;
    setcookie('hanief_lang', $l, [
        'expires' => time() + 86400 * 365,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['hanief_lang'] = $l;
}

function t(string $key, array $replace = []): string
{
    static $strings = null;
    if ($strings === null) {
        $strings = require HANIEF_ROOT . '/inc/strings.php';
    }
    $l = current_lang();
    $str = $strings[$key][$l] ?? ($strings[$key]['fa'] ?? $key);
    if ($replace) {
        $str = strtr($str, $replace);
    }
    return $str;
}

function lang_switch_url(string $target): string
{
    return url('lang/' . ($target === 'en' ? 'fa' : 'en')) . '?to=' . rawurlencode('/' . ltrim(current_uri_path(), '/'));
}

function current_uri_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return $uri;
}

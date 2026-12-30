<?php
/**
 * Live username availability check (JSON).
 */
defined('HANIEF_ROOT') || exit;
require_once HANIEF_ROOT . '/inc/auth.php';

$u = (string)($_GET['u'] ?? '');
$res = concept_username_available($u);
json_out(['ok' => $res['ok'], 'reason' => $res['reason']]);

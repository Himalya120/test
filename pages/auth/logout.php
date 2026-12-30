<?php
/**
 * Logout.
 */
defined('HANIEF_ROOT') || exit;
logout_user();
header('Location: ' . base_path() . '/');
exit;

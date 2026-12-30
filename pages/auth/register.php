<?php
/**
 * Registration — concept spec: name, mandatory Iranian mobile, unique Latin username,
 * password (>=8) + confirm, optional school. Direct login after registration.
 */
defined('HANIEF_ROOT') || exit;

if (current_user()) {
    redirect(is_admin(current_user()) ? admin_path() : 'panel/dashboard');
}

$old = ['name' => '', 'contact' => '', 'username' => '', 'school' => ''];
$errors = [];

if (is_post()) {
    require_csrf();
    $old['name'] = trim(post('name'));
    $old['contact'] = trim(post('contact'));
    $old['username'] = trim(post('username'));
    $old['school'] = trim(post('school'));
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');
    $mobile = concept_normalize_mobile($old['contact']);

    if ($old['name'] === '' || $old['contact'] === '' || $old['username'] === '' || $password === '' || $password2 === '') {
        $errors[] = t('err_required');
    }
    if (mb_strlen($old['name']) < 3) {
        $errors[] = t('err_name');
    }
    if (!concept_valid_mobile($old['contact'])) {
        $errors[] = 'فقط شماره موبایل ایران (۰۹xxxxxxxxx) پذیرفته می‌شود.';
    }
    if (!concept_valid_username($old['username'])) {
        $errors[] = 'نام کاربری باید با حرف لاتین شروع شود و ۳ تا ۲۰ کاراکتر از حروف لاتین، عدد یا _ باشد.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = t('err_pass_short');
    }
    if ($password !== $password2) {
        $errors[] = t('err_pass_mismatch');
    }

    $uname = concept_normalize_username($old['username']);
    if (!$errors) {
        $avail = concept_username_available($uname);
        if (!$avail['ok']) {
            $errors[] = 'این نام کاربری قبلاً انتخاب شده یا رزرو است؛ نام دیگری انتخاب کن.';
        }
        if (q_one('SELECT id FROM users WHERE phone = ? LIMIT 1', [$mobile])) {
            $errors[] = 'این شماره موبایل قبلاً ثبت‌نام کرده است.';
        }
    }

    if (!$errors) {
        $now = date('Y-m-d H:i:s');
        $uid = db_insert('users', [
            'full_name' => mb_substr($old['name'], 0, 120),
            'username' => $uname,
            'email' => null,
            'phone' => $mobile,
            'school' => $old['school'] !== '' ? mb_substr($old['school'], 0, 120) : null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'email_verified' => 1,
            'phone_verified' => 1,
            'role' => 'user',
            'permissions' => null,
            'avatar' => null,
            'role_title' => null,
            'remember_token' => null,
            'created_at' => $now,
        ]);
        $user = find_user($uid);
        ensure_support_conversation($uid);
        login_user($user, false);
        flash_set('success', t('hi_user', [':name' => $user['full_name']]));
        redirect(is_admin($user) ? admin_path() : 'panel/dashboard');
    }
}

$authTab = 'register';
require HANIEF_ROOT . '/pages/auth/_join_view.php';

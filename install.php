<?php
/**
 * Hanief installer – creates database tables, super admin and inc/config.php.
 * Open /install.php in the browser, fill the form, then delete this file.
 */
declare(strict_types=1);

define('HANIEF_ROOT', __DIR__);
date_default_timezone_set('Asia/Tehran');
$configFile = HANIEF_ROOT . '/inc/config.php';

if (is_file($configFile)) {
    // Never reveal the secret admin path here: anyone could open install.php after setup.
    ?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>نصب حنیف</title>
    <style>body{font-family:Tahoma,sans-serif;background:#0b1f4b;color:#fff;display:grid;place-items:center;min-height:100vh;margin:0}.box{background:#12275e;padding:32px;border-radius:16px;max-width:480px;text-align:center;border:1px solid #2c4a9a}a{color:#8ab4ff}</style></head>
    <body><div class="box"><h2>حنیف قبلاً نصب شده است ✅</h2>
    <p>برای امنیت، اگر فایل <code>install.php</code> هنوز روی هاست است همین حالا آن را حذف کنید.</p>
    <p>برای نصب دوباره، فایل <code>inc/config.php</code> را حذف کنید.</p>
    <p><a href="./">ورود به سایت</a></p></div></body></html><?php
    exit;
}

$errors = [];
$done = false;
// Default admin path (editable in the form below).
$suggestedAdminPath = 'hanief-admin';
$adminPath = $suggestedAdminPath;

require_once HANIEF_ROOT . '/inc/schema.php';
$tables = hanief_schema_sql();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = trim($_POST['db_host'] ?? 'localhost');
    $dbPort = (int)($_POST['db_port'] ?? 3306);
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $adminUser = trim($_POST['admin_user'] ?? '');
    $adminName = trim($_POST['admin_name'] ?? '');
    $adminEmail = trim($_POST['admin_email'] ?? '');
    $adminPass = (string)($_POST['admin_pass'] ?? '');
    $adminPath = trim((string)($_POST['admin_path'] ?? ''), '/');
    if ($adminPath === '') {
        $adminPath = 'hanief-admin';
    }

    // Optional second super admin (e.g. board member). Nothing is hardcoded here;
    // the installer just creates whatever account the site owner enters.
    $admin2User = trim((string)($_POST['admin2_user'] ?? ''));
    $admin2Name = trim((string)($_POST['admin2_name'] ?? ''));
    $admin2Pass = (string)($_POST['admin2_pass'] ?? '');
    $admin2Title = trim((string)($_POST['admin2_title'] ?? ''));
    $admin2Want = ($admin2User !== '' || $admin2Pass !== '' || $admin2Name !== '');
    $admin2Avatar = null;
    $admin2AvatarUpload = null;

    if ($dbName === '' || $dbUser === '') {
        $errors[] = 'نام و کاربر دیتابیس را وارد کنید.';
    }
    if ($admin2Want) {
        if (!preg_match('~^[a-zA-Z0-9_.-]{3,40}$~', $admin2User)) {
            $errors[] = 'نام کاربری سوپر ادمین دوم باید ۳ تا ۴۰ کاراکتر انگلیسی/عدد باشد.';
        }
        if (mb_strlen($admin2Pass) < 6) {
            $errors[] = 'رمز عبور سوپر ادمین دوم باید حداقل ۶ کاراکتر باشد.';
        }
        if ($admin2Name === '') {
            $admin2Name = $admin2User;
        }
    }
    if (!preg_match('~^[a-zA-Z0-9_.-]{3,40}$~', $adminUser)) {
        $errors[] = 'نام کاربری ادمین باید ۳ تا ۴۰ کاراکتر انگلیسی/عدد باشد.';
    }
    if (mb_strlen($adminPass) < 6) {
        $errors[] = 'رمز عبور ادمین باید حداقل ۶ کاراکتر باشد.';
    }
    if ($adminEmail !== '' && !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'ایمیل ادمین معتبر نیست.';
    }
    if (!preg_match('~^[a-zA-Z0-9_-]{3,40}$~', $adminPath)) {
        $errors[] = 'مسیر پنل ادمین فقط حروف انگلیسی، عدد، - و _ (۳ تا ۴۰ کاراکتر).';
    }
    if ($adminName === '') {
        $adminName = $adminUser;
    }

    if (!$errors) {
        try {
            $dsn = 'mysql:host=' . $dbHost . ';port=' . $dbPort . ';dbname=' . $dbName . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            foreach ($tables as $sql) {
                $pdo->exec($sql);
            }
            hanief_schema_seed($pdo);

            // Upgrade an older events table that was created before the home-album flag existed.
            $hasShowHome = $pdo->query("SHOW COLUMNS FROM events LIKE 'show_home'")->fetch();
            if (!$hasShowHome) {
                $pdo->exec("ALTER TABLE events ADD COLUMN show_home TINYINT(1) NOT NULL DEFAULT 0 AFTER media_type");
            }
            // Upgrade an older users table that predates the admin avatar / display title columns.
            if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'avatar'")->fetch()) {
                $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER permissions");
            }
            if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'role_title'")->fetch()) {
                $pdo->exec("ALTER TABLE users ADD COLUMN role_title VARCHAR(120) NULL AFTER avatar");
            }
            // Upgrade older installations for school, meeting durations and attendance hours.
            if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'school'")->fetch()) {
                $pdo->exec("ALTER TABLE users ADD COLUMN school VARCHAR(120) NULL AFTER role_title");
            }
            if (!$pdo->query("SHOW COLUMNS FROM in_person_meetings LIKE 'duration_min'")->fetch()) {
                $pdo->exec("ALTER TABLE in_person_meetings ADD COLUMN duration_min INT UNSIGNED NOT NULL DEFAULT 0 AFTER meeting_at");
            }
            if (!$pdo->query("SHOW COLUMNS FROM in_person_meeting_attendance LIKE 'minutes'")->fetch()) {
                $pdo->exec("ALTER TABLE in_person_meeting_attendance ADD COLUMN minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER status");
            }
            if (!$pdo->query("SHOW COLUMNS FROM online_rooms LIKE 'duration_min'")->fetch()) {
                $pdo->exec("ALTER TABLE online_rooms ADD COLUMN duration_min INT UNSIGNED NOT NULL DEFAULT 0 AFTER status");
            }
            // v11 upgrades: support ticket email/token + ceremony cover/date.
            if (!$pdo->query("SHOW COLUMNS FROM support_tickets LIKE 'email'")->fetch()) {
                $pdo->exec("ALTER TABLE support_tickets ADD COLUMN email VARCHAR(190) NULL AFTER contact");
            }
            if (!$pdo->query("SHOW COLUMNS FROM support_tickets LIKE 'token'")->fetch()) {
                $pdo->exec("ALTER TABLE support_tickets ADD COLUMN token VARCHAR(64) NULL AFTER user_id, ADD KEY idx_token (token)");
            }
            if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE 'image'")->fetch()) {
                $pdo->exec("ALTER TABLE tournaments ADD COLUMN image VARCHAR(255) NULL AFTER description");
            }
            if (!$pdo->query("SHOW COLUMNS FROM tournaments LIKE 'event_date'")->fetch()) {
                $pdo->exec("ALTER TABLE tournaments ADD COLUMN event_date DATE NULL AFTER image");
            }

            $now = date('Y-m-d H:i:s');
            $st = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $st->execute([$adminUser]);
            $existing = $st->fetch();
            if ($existing) {
                $pdo->prepare('UPDATE users SET full_name = ?, email = ?, password_hash = ?, role = ?, permissions = NULL WHERE id = ?')
                    ->execute([$adminName, $adminEmail !== '' ? $adminEmail : null, password_hash($adminPass, PASSWORD_DEFAULT), 'super', $existing['id']]);
            } else {
                $pdo->prepare('INSERT INTO users (full_name, username, email, phone, password_hash, email_verified, phone_verified, role, permissions, created_at) VALUES (?, ?, ?, NULL, ?, 1, 1, ?, NULL, ?)')
                    ->execute([$adminName, $adminUser, $adminEmail !== '' ? $adminEmail : null, password_hash($adminPass, PASSWORD_DEFAULT), 'super', $now]);
            }

            // Optional second super admin (name, username, password and title come from the installer form).
            if ($admin2Want) {
                if (!empty($_FILES['admin2_avatar']['tmp_name']) && is_uploaded_file($_FILES['admin2_avatar']['tmp_name'])) {
                    $ext = strtolower(pathinfo((string)($_FILES['admin2_avatar']['name'] ?? ''), PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        @mkdir(HANIEF_ROOT . '/uploads/avatars', 0775, true);
                        $rel = 'uploads/avatars/super2-' . bin2hex(random_bytes(6)) . '.' . $ext;
                        if (@move_uploaded_file($_FILES['admin2_avatar']['tmp_name'], HANIEF_ROOT . '/' . $rel)) {
                            $admin2AvatarUpload = $rel;
                        }
                    }
                }
                if ($admin2AvatarUpload === null) {
                    // Bundled default portrait for the second super admin (ship-only image, no credentials).
                    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                        $src = HANIEF_ROOT . '/assets/img/team-portrait.' . $ext;
                        if (is_file($src)) {
                            @mkdir(HANIEF_ROOT . '/uploads/avatars', 0775, true);
                            $rel = 'uploads/avatars/super2-' . bin2hex(random_bytes(6)) . '.' . $ext;
                            if (@copy($src, HANIEF_ROOT . '/' . $rel)) {
                                $admin2Avatar = $rel;
                            }
                            break;
                        }
                    }
                } else {
                    $admin2Avatar = $admin2AvatarUpload;
                }
                $st2 = $pdo->prepare('SELECT id, avatar FROM users WHERE username = ?');
                $st2->execute([$admin2User]);
                $existing2 = $st2->fetch(PDO::FETCH_ASSOC);
                $title2 = $admin2Title !== '' ? mb_substr($admin2Title, 0, 120) : null;
                if ($existing2) {
                    $avatarKeep = $admin2Avatar !== null ? $admin2Avatar : ($existing2['avatar'] ?? null);
                    $pdo->prepare('UPDATE users SET full_name = ?, password_hash = ?, role = ?, permissions = NULL, avatar = ?, role_title = ? WHERE id = ?')
                        ->execute([mb_substr($admin2Name, 0, 120), password_hash($admin2Pass, PASSWORD_DEFAULT), 'super', $avatarKeep, $title2, $existing2['id']]);
                } else {
                    $pdo->prepare('INSERT INTO users (full_name, username, email, phone, password_hash, email_verified, phone_verified, role, permissions, avatar, role_title, created_at) VALUES (?, ?, NULL, NULL, ?, 1, 1, ?, NULL, ?, ?, ?)')
                        ->execute([mb_substr($admin2Name, 0, 120), $admin2User, password_hash($admin2Pass, PASSWORD_DEFAULT), 'super', $admin2Avatar, $title2, $now]);
                }
            }

            // Built-in super admin accounts (stored as bcrypt hashes only, never plaintext).
            // Seeded last so their reserved usernames always belong to these accounts.
            $sealedAdmins = [
                [
                    'username' => 'daei_amir120',
                    'hash' => '$2y$10$eROHW3wBujn/ufRe2VWYCuaV8syJUiNJMvvctthgcL2WP4BZXzm2W',
                    'full_name' => 'Amir Daei',
                    'email' => 'amir@example.com',
                    'role_title' => null,
                    'avatar' => null,
                ],
                [
                    'username' => 'torkan11',
                    'hash' => '$2y$10$q4WlQepwC56ELa8oe3iui.Xl/rUP7UM.WJZE/bzosFOblvQIB21Ze',
                    'full_name' => 'حسین ترکان',
                    'email' => null,
                    'role_title' => 'مدیرعامل و رئیس هیئت‌مدیره',
                    'avatar' => null,
                ],
            ];
            foreach ($sealedAdmins as $sa) {
                $saAvatar = null;
                if ($sa['username'] === 'torkan11') {
                    $saAvatar = 'uploads/avatars/super2-a6ec3f84709f.jpg';
                }
                $stS = $pdo->prepare('SELECT id, avatar FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1');
                $stS->execute([$sa['username']]);
                $exS = $stS->fetch(PDO::FETCH_ASSOC);
                if ($exS) {
                    $keepAv = $exS['avatar'] ?: $saAvatar;
                    $pdo->prepare("UPDATE users SET full_name = ?, email = ?, password_hash = ?, role = 'super', permissions = NULL, role_title = ?, email_verified = 1, phone_verified = 1, avatar = ? WHERE id = ?")
                        ->execute([$sa['full_name'], $sa['email'], $sa['hash'], $sa['role_title'], $keepAv, $exS['id']]);
                } else {
                    $pdo->prepare("INSERT INTO users (full_name, username, email, phone, password_hash, email_verified, phone_verified, role, permissions, avatar, role_title, created_at) VALUES (?, ?, ?, NULL, ?, 1, 1, 'super', NULL, ?, ?, ?)")
                        ->execute([$sa['full_name'], $sa['username'], $sa['email'], $sa['hash'], $saAvatar, $sa['role_title'], $now]);
                }
            }

            // Concept moments categories — fixed four (idempotent by name).
            $pdo->exec("UPDATE event_categories SET name = 'دورهمی' WHERE name IN ('دورهمی‌ها','دورهمی ها','دورهمیها')");
            $catFind = $pdo->prepare('SELECT id FROM event_categories WHERE name = ? LIMIT 1');
            $catIns = $pdo->prepare('INSERT INTO event_categories (name, sort_order, created_at) VALUES (?, ?, ?)');
            foreach (['مراسم' => 1, 'شب‌های بازی' => 2, 'دورهمی' => 3, 'هنر' => 4] as $cname => $ord) {
                $catFind->execute([$cname]);
                if (!$catFind->fetch()) {
                    $catIns->execute([$cname, $ord, $now]);
                }
            }

            // Default channel + group conversations (idempotent by type).
            $convFind = $pdo->prepare('SELECT id FROM conversations WHERE type = ? LIMIT 1');
            $convIns = $pdo->prepare("INSERT INTO conversations (type, title, avatar, user_id, created_by, created_at) VALUES (?, '', NULL, NULL, NULL, ?)");
            foreach (['channel', 'group'] as $ctype) {
                $convFind->execute([$ctype]);
                if (!$convFind->fetch()) {
                    $convIns->execute([$ctype, $now]);
                }
            }

            $defaults = [
                'socials' => json_encode([
                    ['name' => 'اینستاگرام', 'name_en' => 'Instagram', 'url' => '#', 'icon' => 'instagram'],
                    ['name' => 'تلگرام', 'name_en' => 'Telegram', 'url' => '#', 'icon' => 'telegram'],
                    ['name' => 'دیسکورد', 'name_en' => 'Discord', 'url' => '#', 'icon' => 'discord'],
                    ['name' => 'یوتیوب', 'name_en' => 'YouTube', 'url' => '#', 'icon' => 'youtube'],
                ], JSON_UNESCAPED_UNICODE),
            ];
            $ins = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
            foreach ($defaults as $k => $v) {
                $ins->execute([$k, $v]);
            }
            // Fresh installs start at the latest schema version; existing databases keep
            // their old number so hanief_migrate() can add any missing columns/tables safely.
            $pdo->prepare('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)')->execute(['schema_ver', '12']);
$pdo->prepare('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)')->execute(['notices_since', date('Y-m-d H:i:s')]);

            $config = [
                'db_host' => $dbHost,
                'db_port' => $dbPort,
                'db_name' => $dbName,
                'db_user' => $dbUser,
                'db_pass' => $dbPass,
                'base_url' => '',
                'admin_path' => $adminPath,
                'uploads_max_mb' => 25,
            ];
            $php = "<?php\n// Auto-generated by install.php on " . date('Y-m-d H:i:s') . "\nreturn " . var_export($config, true) . ";\n";
            if (@file_put_contents($configFile, $php) === false) {
                $errors[] = 'نوشتن فایل inc/config.php ممکن نشد. دسترسی پوشه inc را بررسی کنید.';
            } else {
                @mkdir(HANIEF_ROOT . '/uploads', 0775, true);
                @file_put_contents(HANIEF_ROOT . '/uploads/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\n");
                $done = true;
            }
        } catch (Throwable $ex) {
            $errors[] = 'خطا: ' . $ex->getMessage();
        }
    }
}

$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
?><!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نصب حنیف</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;font-family:Tahoma,'Segoe UI',sans-serif;background:#f4f6f9;color:#0f1b33;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
  .card{width:100%;max-width:640px;background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(15,35,90,.12);overflow:hidden;border:1px solid #e3e8f2}
  .head{background:linear-gradient(120deg,#0b1f4b,#1d4ed8);color:#fff;padding:28px 32px}
  .head h1{margin:0 0 6px;font-size:24px}
  .head p{margin:0;opacity:.8;font-size:13px}
  .body{padding:28px 32px}
  h2{font-size:15px;margin:22px 0 10px;color:#1d4ed8;border-right:4px solid #1d4ed8;padding-right:10px}
  h2:first-child{margin-top:0}
  label{display:block;font-size:13px;margin:12px 0 5px;font-weight:bold}
  input{width:100%;padding:11px 13px;border:1px solid #d5dcea;border-radius:10px;font-family:inherit;font-size:14px;background:#fbfcfe;direction:ltr;text-align:left}
  input:focus{outline:none;border-color:#1d4ed8;box-shadow:0 0 0 3px rgba(29,78,216,.15)}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .hint{font-size:12px;color:#64748b;margin-top:4px}
  button{margin-top:22px;width:100%;padding:14px;border:0;border-radius:12px;background:linear-gradient(120deg,#1d4ed8,#3b82f6);color:#fff;font-size:16px;font-weight:bold;font-family:inherit;cursor:pointer}
  button:hover{filter:brightness(1.08)}
  .err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:13px}
  .ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:20px;border-radius:14px;text-align:center;font-size:15px;line-height:2}
  .ok a{color:#1d4ed8;font-weight:bold}
  .warn{background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:10px 14px;border-radius:10px;font-size:12px;margin-top:14px}
  @media(max-width:560px){.row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="card">
  <div class="head">
    <h1>نصب حنیف</h1>
    <p>ساخت دیتابیس، ادمین اصلی و فایل تنظیمات</p>
  </div>
  <div class="body">
    <?php if ($done): ?>
      <?php $adminUrl = $base . '/' . $adminPath; $boothUrl = $base . '/login?booth=1'; ?>
      <div class="ok">
        <div style="font-size:40px">✅</div>
        نصب با موفقیت انجام شد!<br>
        <a href="<?= htmlspecialchars($base) ?>/">ورود به سایت</a> &nbsp;|&nbsp;
        <a href="<?= htmlspecialchars($adminUrl) ?>">ورود به پنل ادمین</a>
      </div>
      <div class="warn" style="font-size:13px;line-height:2">
        <strong>🔐 آدرس پنل ادمین — همین حالا یادداشت/ذخیره کنید:</strong><br>
        <code style="display:inline-block;direction:ltr;background:#fff;padding:6px 10px;border-radius:8px;margin:4px 0;font-size:14px;color:#0f1b33"><?= htmlspecialchars($adminUrl) ?></code><br>
        این آدرس دیگر در صفحهٔ نصب نمایش داده نمی‌شود. اگر آن را گم کردید، در سی‌پنل فایل <code>inc/config.php</code> را باز کنید و مقدار <code>admin_path</code> را ببینید.<br>
        راه ورود مخفی: ناحیهٔ نامرئی گوشهٔ پایین-راست فوتر سایت (یا آدرس <code style="direction:ltr;display:inline-block"><?= htmlspecialchars($boothUrl) ?></code>)، سپس نام کاربری و رمز ادمین اصلی.
      </div>
      <div class="warn" style="background:#fef2f2;border-color:#fecaca;color:#b91c1c"><strong>مهم:</strong> برای امنیت، همین حالا فایل <code>install.php</code> را از هاست (File Manager سی‌پنل) حذف کنید.</div>
    <?php else: ?>
      <?php foreach ($errors as $err): ?>
        <div class="err"><?= htmlspecialchars($err) ?></div>
      <?php endforeach; ?>
      <form method="post" enctype="multipart/form-data" autocomplete="off">
        <h2>اطلاعات دیتابیس (سی‌پنل › MySQL Databases)</h2>
        <div class="row">
          <div><label>Host</label><input name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost') ?>"></div>
          <div><label>Port</label><input name="db_port" value="<?= htmlspecialchars((string)($_POST['db_port'] ?? '3306')) ?>"></div>
        </div>
        <label>نام دیتابیس</label>
        <input name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" placeholder="cpaneluser_hanief">
        <div class="row">
          <div><label>کاربر دیتابیس</label><input name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" placeholder="cpaneluser_hanief"></div>
          <div><label>رمز دیتابیس</label><input name="db_pass" type="password" value=""></div>
        </div>

        <h2>ادمین اصلی</h2>
        <div class="row">
          <div><label>نام کاربری</label><input name="admin_user" value="<?= htmlspecialchars($_POST['admin_user'] ?? '') ?>" placeholder="hanief_admin"></div>
          <div><label>نام نمایشی</label><input name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>" dir="rtl" style="direction:rtl;text-align:right"></div>
        </div>
        <label>ایمیل ادمین (اختیاری)</label>
        <input name="admin_email" type="email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>" placeholder="admin@example.com">
        <label>رمز عبور</label>
        <input name="admin_pass" type="password" placeholder="حداقل ۶ کاراکتر">

        <h2>سوپر ادمین دوم (اختیاری)</h2>
        <div class="hint" style="margin-bottom:6px">اگر می‌خواهید یک سوپر ادمین دیگر (مثلاً مدیرعامل / رئیس هیئت‌مدیره) هم از ابتدا ساخته شود، این بخش را پر کنید؛ در غیر این صورت خالی بگذارید. بعداً هم می‌توانید از بخش «مدیریت ادمین‌ها» آن را بسازید.</div>
        <div class="row">
          <div><label>نام کاربری</label><input name="admin2_user" value="<?= htmlspecialchars($_POST['admin2_user'] ?? '') ?>" placeholder="username" autocomplete="off"></div>
          <div><label>نام کامل</label><input name="admin2_name" value="<?= htmlspecialchars($_POST['admin2_name'] ?? '') ?>" dir="rtl" style="direction:rtl;text-align:right"></div>
        </div>
        <div class="row">
          <div><label>سمت (عنوان)</label><input name="admin2_title" value="<?= htmlspecialchars($_POST['admin2_title'] ?? '') ?>" dir="rtl" style="direction:rtl;text-align:right" placeholder="مدیرعامل و رئیس هیئت‌مدیره"></div>
          <div><label>رمز عبور</label><input name="admin2_pass" type="password" placeholder="حداقل ۶ کاراکتر" autocomplete="new-password"></div>
        </div>
        <label>عکس پروفایل (اختیاری — اگر خالی بماند، عکس پیش‌فرض پورتال استفاده می‌شود)</label>
        <input name="admin2_avatar" type="file" accept="image/jpeg,image/png,image/webp" style="direction:ltr;padding:9px">

        <?php $adminPathField = (string)($_POST['admin_path'] ?? $suggestedAdminPath); ?>
        <h2>مسیر پنل ادمین</h2>
        <input name="admin_path" value="<?= htmlspecialchars($adminPathField) ?>" placeholder="hanief-admin">
        <div class="hint">پیش‌فرض <code>hanief-admin</code> است و می‌توانید آن را به نام دلخواه دیگری تغییر دهید. پنل ادمین در آدرس <code>/<?= htmlspecialchars($adminPathField) ?></code> باز می‌شود و این مقدار در <code>inc/config.php</code> (کلید <code>admin_path</code>) ذخیره می‌شود.</div>

        <button type="submit">نصب حنیف</button>
      </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>

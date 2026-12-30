<?php
/**
 * Database connection (PDO / MySQL).
 */
defined('HANIEF_ROOT') || exit;

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        if (!is_array($c)) {
            $c = [
                'host' => config('db_host', 'localhost'),
                'port' => (int)config('db_port', 3306),
                'name' => config('db_name', ''),
                'user' => config('db_user', ''),
                'pass' => config('db_pass', ''),
            ];
        }
        $dsn = 'mysql:host=' . $c['host'] . ';port=' . (int)($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/**
 * Small query helpers.
 */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

function q_exec(string $sql, array $params = []): int
{
    return q($sql, $params)->rowCount();
}

function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function db_update(string $table, array $data, string $where, array $params = []): int
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = $col . ' = ?';
    }
    return q_exec('UPDATE ' . $table . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where, array_merge(array_values($data), $params));
}

/* ---------------- Settings ---------------- */

function &setting_cache_store(): array
{
    static $cache = [];
    return $cache;
}

function setting_cache_loaded(?bool $set = null): bool
{
    static $loaded = false;
    if ($set !== null) {
        $loaded = $set;
    }
    return $loaded;
}

function setting_get(string $key, $default = null)
{
    $cache = &setting_cache_store();
    if (!setting_cache_loaded()) {
        setting_cache_loaded(true);
        try {
            foreach (q_all('SELECT k, v FROM settings') as $row) {
                $cache[$row['k']] = $row['v'];
            }
        } catch (Throwable $e) {
            // table may not exist yet
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function setting_set(string $key, $value): void
{
    q_exec('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, (string)$value]);
    // Keep the per-request cache in sync so loops (e.g. round-robin support
    // assignment) see the value they just wrote.
    $cache = &setting_cache_store();
    $cache[$key] = (string)$value;
}

function setting_json(string $key, $default = [])
{
    $raw = setting_get($key);
    if ($raw === null || $raw === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

/**
 * Lightweight schema upgrades for sites installed with an older version.
 * Runs once per schema version and never throws.
 */
function hanief_migrate(): void
{
    try {
        $ver = (int)setting_get('schema_ver', 1);
        if ($ver >= 12) {
            return;
        }
        // v2: home album flag
        if ($ver < 2 && !q_val("SHOW COLUMNS FROM events LIKE 'show_home'")) {
            q_exec("ALTER TABLE events ADD COLUMN show_home TINYINT(1) NOT NULL DEFAULT 0 AFTER media_type");
        }
        // v3: admin display title + avatar, chat bans, online class
        if ($ver < 3) {
        if (!q_val("SHOW COLUMNS FROM users LIKE 'avatar'")) {
            q_exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER permissions");
        }
        if (!q_val("SHOW COLUMNS FROM users LIKE 'role_title'")) {
            q_exec("ALTER TABLE users ADD COLUMN role_title VARCHAR(120) NULL AFTER avatar");
        }
        q_exec("CREATE TABLE IF NOT EXISTS conversation_bans (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          conversation_id INT UNSIGNED NOT NULL,
          user_id INT UNSIGNED NOT NULL,
          banned_by INT UNSIGNED NULL,
          reason VARCHAR(190) NULL,
          expires_at DATETIME NULL,
          created_at DATETIME NOT NULL,
          PRIMARY KEY (id),
          KEY idx_conv_user (conversation_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        q_exec("CREATE TABLE IF NOT EXISTS online_rooms (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          title VARCHAR(190) NOT NULL,
          created_by INT UNSIGNED NOT NULL,
          status VARCHAR(10) NOT NULL DEFAULT 'open',
          created_at DATETIME NOT NULL,
          ended_at DATETIME NULL,
          PRIMARY KEY (id),
          KEY idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        q_exec("CREATE TABLE IF NOT EXISTS online_peers (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          room_id INT UNSIGNED NOT NULL,
          user_id INT UNSIGNED NOT NULL,
          peer_id VARCHAR(40) NOT NULL,
          display_name VARCHAR(120) NULL,
          has_media TINYINT(1) NOT NULL DEFAULT 0,
          last_seen DATETIME NOT NULL,
          joined_at DATETIME NOT NULL,
          PRIMARY KEY (id),
          UNIQUE KEY uq_peer (room_id, peer_id),
          KEY idx_seen (room_id, last_seen)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        q_exec("CREATE TABLE IF NOT EXISTS online_signals (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          room_id INT UNSIGNED NOT NULL,
          from_peer VARCHAR(40) NOT NULL,
          to_peer VARCHAR(40) NOT NULL,
          kind VARCHAR(16) NOT NULL,
          payload MEDIUMTEXT NOT NULL,
          created_at DATETIME NOT NULL,
          PRIMARY KEY (id),
          KEY idx_to (room_id, to_peer, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        q_exec("CREATE TABLE IF NOT EXISTS online_messages (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          room_id INT UNSIGNED NOT NULL,
          user_id INT UNSIGNED NOT NULL,
          body TEXT NOT NULL,
          created_at DATETIME NOT NULL,
          PRIMARY KEY (id),
          KEY idx_room (room_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        // v4: messenger upgrade (group description/avatar, user-to-user DMs, replies,
        // delete-for-everyone tracking, shared admin GIFs, user display name / bio)
        if ($ver < 4) {
            if (!q_val("SHOW COLUMNS FROM conversations LIKE 'description'")) {
                q_exec("ALTER TABLE conversations ADD COLUMN description TEXT NULL AFTER avatar");
            }
            if (!q_val("SHOW COLUMNS FROM conversations LIKE 'peer_id'")) {
                q_exec("ALTER TABLE conversations ADD COLUMN peer_id INT UNSIGNED NULL AFTER user_id, ADD KEY idx_peer (peer_id)");
            }
            if (!q_val("SHOW COLUMNS FROM messages LIKE 'reply_to'")) {
                q_exec("ALTER TABLE messages ADD COLUMN reply_to INT UNSIGNED NULL AFTER sticker");
            }
            if (!q_val("SHOW COLUMNS FROM messages LIKE 'updated_at'")) {
                q_exec("ALTER TABLE messages ADD COLUMN updated_at DATETIME NULL AFTER created_at");
            }
            q_exec("ALTER TABLE messages MODIFY sticker VARCHAR(80) NULL");
            q_exec("UPDATE messages SET updated_at = created_at WHERE updated_at IS NULL");
            if (!q_val("SHOW COLUMNS FROM gif_library LIKE 'is_global'")) {
                q_exec("ALTER TABLE gif_library ADD COLUMN is_global TINYINT(1) NOT NULL DEFAULT 0 AFTER user_id");
            }
            if (!q_val("SHOW COLUMNS FROM users LIKE 'display_name'")) {
                q_exec("ALTER TABLE users ADD COLUMN display_name VARCHAR(120) NULL AFTER full_name");
            }
            if (!q_val("SHOW COLUMNS FROM users LIKE 'bio'")) {
                q_exec("ALTER TABLE users ADD COLUMN bio VARCHAR(500) NULL AFTER display_name");
            }
        }
        // v5: login rate limiting (failed attempts per identifier+IP and per IP)
        if ($ver < 5) {
            q_exec("CREATE TABLE IF NOT EXISTS login_attempts (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              ident_hash CHAR(64) NOT NULL,
              ip VARCHAR(45) NOT NULL,
              attempted_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              KEY idx_ident_ip (ident_hash, ip, attempted_at),
              KEY idx_ip (ip, attempted_at),
              KEY idx_time (attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        // v6: role dashboards, in-person meetings + attendance, top notices,
        // support-chat auto assignment, user visit/activity tracking.
        if ($ver < 6) {
            if (!q_val("SHOW COLUMNS FROM users LIKE 'visit_count'")) {
                q_exec("ALTER TABLE users ADD COLUMN visit_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER role_title");
            }
            if (!q_val("SHOW COLUMNS FROM users LIKE 'last_visit_at'")) {
                q_exec("ALTER TABLE users ADD COLUMN last_visit_at DATETIME NULL AFTER visit_count");
            }
            if (!q_val("SHOW COLUMNS FROM conversations LIKE 'assigned_admin_id'")) {
                q_exec("ALTER TABLE conversations ADD COLUMN assigned_admin_id INT UNSIGNED NULL AFTER peer_id");
            }
            if (!q_val("SHOW INDEX FROM conversations WHERE Key_name = 'idx_assigned'")) {
                q_exec("ALTER TABLE conversations ADD KEY idx_assigned (assigned_admin_id)");
            }
            q_exec("CREATE TABLE IF NOT EXISTS in_person_meetings (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              title VARCHAR(190) NOT NULL,
              location VARCHAR(190) NULL,
              meeting_at DATETIME NOT NULL,
              image VARCHAR(255) NULL,
              description TEXT NULL,
              created_by INT UNSIGNED NULL,
              created_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              KEY idx_meeting_at (meeting_at),
              KEY idx_created_by (created_by)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            q_exec("CREATE TABLE IF NOT EXISTS in_person_meeting_attendance (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              meeting_id INT UNSIGNED NOT NULL,
              admin_id INT UNSIGNED NOT NULL,
              status VARCHAR(10) NOT NULL DEFAULT 'present',
              absence_seen_at DATETIME NULL,
              updated_at DATETIME NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_meeting_admin (meeting_id, admin_id),
              KEY idx_admin (admin_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            q_exec("CREATE TABLE IF NOT EXISTS in_person_meeting_notices (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              meeting_id INT UNSIGNED NOT NULL,
              admin_id INT UNSIGNED NOT NULL,
              read_at DATETIME NULL,
              created_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_meeting_admin (meeting_id, admin_id),
              KEY idx_admin_read (admin_id, read_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            q_exec("CREATE TABLE IF NOT EXISTS meeting_reads (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              meeting_id INT UNSIGNED NOT NULL,
              user_id INT UNSIGNED NOT NULL,
              read_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_meeting_user (meeting_id, user_id),
              KEY idx_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (setting_get('notices_since') === null) {
                // Existing announcements should not suddenly pop up as new top banners.
                setting_set('notices_since', date('Y-m-d H:i:s'));
            }
        }
        // v7: event categories (saved lists) + separate announcements permission.
        if ($ver < 7) {
            if (!q_val("SHOW COLUMNS FROM events LIKE 'category_id'")) {
                q_exec("ALTER TABLE events ADD COLUMN category_id INT UNSIGNED NULL AFTER show_home");
            }
            if (!q_val("SHOW INDEX FROM events WHERE Key_name = 'idx_category'")) {
                q_exec("ALTER TABLE events ADD KEY idx_category (category_id)");
            }
            q_exec("CREATE TABLE IF NOT EXISTS event_categories (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              name VARCHAR(120) NOT NULL,
              sort_order INT NOT NULL DEFAULT 0,
              created_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              KEY idx_sort (sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Admins who could send announcements through "meetings" keep that ability
            // after announcements become a separate section.
            foreach (q_all("SELECT id, permissions FROM users WHERE role = 'admin'") as $row) {
                $perms = json_decode((string)($row['permissions'] ?? '[]'), true);
                if (!is_array($perms)) {
                    $perms = [];
                }
                if (in_array('meetings', $perms, true) && !in_array('announcements', $perms, true)) {
                    $perms[] = 'announcements';
                    q_exec('UPDATE users SET permissions = ? WHERE id = ?', [json_encode(array_values(array_unique($perms))), (int)$row['id']]);
                }
            }
        }
        // v8: concept design data — school, meeting durations / attendance minutes,
        // online attendance log and event photo/video gallery.
        if ($ver < 8) {
            if (!q_val("SHOW COLUMNS FROM users LIKE 'school'")) {
                q_exec("ALTER TABLE users ADD COLUMN school VARCHAR(120) NULL AFTER role_title");
            }
            if (!q_val("SHOW COLUMNS FROM in_person_meetings LIKE 'duration_min'")) {
                q_exec("ALTER TABLE in_person_meetings ADD COLUMN duration_min INT UNSIGNED NOT NULL DEFAULT 0 AFTER meeting_at");
            }
            if (!q_val("SHOW COLUMNS FROM in_person_meeting_attendance LIKE 'minutes'")) {
                q_exec("ALTER TABLE in_person_meeting_attendance ADD COLUMN minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER status");
            }
            if (!q_val("SHOW COLUMNS FROM online_rooms LIKE 'duration_min'")) {
                q_exec("ALTER TABLE online_rooms ADD COLUMN duration_min INT UNSIGNED NOT NULL DEFAULT 0 AFTER status");
            }
            q_exec("CREATE TABLE IF NOT EXISTS online_attendance (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              room_id INT UNSIGNED NOT NULL,
              user_id INT UNSIGNED NOT NULL,
              minutes INT UNSIGNED NOT NULL DEFAULT 0,
              joined_at DATETIME NULL,
              left_at DATETIME NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_room_user (room_id, user_id),
              KEY idx_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            q_exec("CREATE TABLE IF NOT EXISTS event_media (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              event_id INT UNSIGNED NOT NULL,
              file VARCHAR(255) NOT NULL,
              media_type VARCHAR(20) NULL,
              sort_order INT NOT NULL DEFAULT 0,
              created_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              KEY idx_event (event_id, sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Guarantee case-insensitive uniqueness of usernames and phones.
            q_exec("ALTER TABLE users MODIFY username VARCHAR(60) NULL COLLATE utf8mb4_unicode_ci");
            q_exec("ALTER TABLE users MODIFY phone VARCHAR(30) NULL COLLATE utf8mb4_unicode_ci");
            $ci = q_all("SELECT name FROM event_categories");
            $have = [];
            foreach ($ci as $row) { $have[trim($row['name'])] = true; }
            foreach (['مراسم' => 1, 'شب‌های بازی' => 2, 'دورهمی‌ها' => 3, 'هنر' => 4] as $cname => $ord) {
                if (!isset($have[$cname])) {
                    db_insert('event_categories', ['name' => $cname, 'sort_order' => $ord, 'created_at' => date('Y-m-d H:i:s')]);
                }
            }
        }
        // v9: personal + global image sticker library (PNG/JPG/WebP/GIF).
        if ($ver < 9) {
            q_exec("CREATE TABLE IF NOT EXISTS sticker_library (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              user_id INT UNSIGNED NOT NULL,
              is_global TINYINT(1) NOT NULL DEFAULT 0,
              name VARCHAR(60) NULL,
              file VARCHAR(255) NOT NULL,
              created_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              KEY idx_user (user_id),
              KEY idx_global (is_global)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        // v10: built-in super admin accounts (inserted only if missing; existing rows untouched).
        if ($ver < 10) {
            $now = date('Y-m-d H:i:s');
            $sealed = [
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
                    'avatar' => 'bundled',
                ],
            ];
            foreach ($sealed as $sa) {
                $exists = q_one('SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1', [$sa['username']]);
                if ($exists) {
                    continue;
                }
                $av = null;
                if ($sa['avatar'] === 'bundled') {
                    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                        $src = HANIEF_ROOT . '/assets/img/team-portrait.' . $ext;
                        if (is_file($src)) {
                            $destDir = HANIEF_ROOT . '/uploads/avatars';
                            if (!is_dir($destDir)) {
                                @mkdir($destDir, 0775, true);
                            }
                            $rel = 'uploads/avatars/super2-' . bin2hex(random_bytes(6)) . '.' . $ext;
                            if (@copy($src, HANIEF_ROOT . '/' . $rel)) {
                                $av = $rel;
                            }
                            break;
                        }
                    }
                }
                db_insert('users', [
                    'full_name' => $sa['full_name'],
                    'username' => $sa['username'],
                    'email' => $sa['email'],
                    'phone' => null,
                    'password_hash' => $sa['hash'],
                    'email_verified' => 1,
                    'phone_verified' => 1,
                    'role' => 'super',
                    'permissions' => null,
                    'avatar' => $av,
                    'role_title' => $sa['role_title'],
                    'created_at' => $now,
                ]);
            }
        }
        // v11: support widget thread (email + guest token), ceremony cover/date,
        // and canonical four لحظه‌ها categories (دورهمی instead of دورهمی‌ها).
        if ($ver < 11) {
            if (!q_val("SHOW COLUMNS FROM support_tickets LIKE 'email'")) {
                q_exec("ALTER TABLE support_tickets ADD COLUMN email VARCHAR(190) NULL AFTER contact");
            }
            if (!q_val("SHOW COLUMNS FROM support_tickets LIKE 'token'")) {
                q_exec("ALTER TABLE support_tickets ADD COLUMN token VARCHAR(64) NULL AFTER user_id");
            }
            if (!q_val("SHOW INDEX FROM support_tickets WHERE Key_name = 'idx_token'")) {
                q_exec("ALTER TABLE support_tickets ADD KEY idx_token (token)");
            }
            if (!q_val("SHOW COLUMNS FROM tournaments LIKE 'image'")) {
                q_exec("ALTER TABLE tournaments ADD COLUMN image VARCHAR(255) NULL AFTER description");
            }
            if (!q_val("SHOW COLUMNS FROM tournaments LIKE 'event_date'")) {
                q_exec("ALTER TABLE tournaments ADD COLUMN event_date DATE NULL AFTER image");
            }
            $ci = q_all("SELECT id, name FROM event_categories");
            foreach ($ci as $row) {
                $nm = trim((string)$row['name']);
                if ($nm === 'دورهمی‌ها' || $nm === 'دورهمی ها' || $nm === 'دورهمیها') {
                    q_exec("UPDATE event_categories SET name = 'دورهمی' WHERE id = ?", [(int)$row['id']]);
                }
            }
            $ci = q_all("SELECT id, name FROM event_categories");
            $have = [];
            foreach ($ci as $row) {
                $have[trim((string)$row['name'])] = (int)$row['id'];
            }
            foreach (['مراسم' => 1, 'شب‌های بازی' => 2, 'دورهمی' => 3, 'هنر' => 4] as $cname => $ord) {
                if (isset($have[$cname])) {
                    q_exec("UPDATE event_categories SET sort_order = ? WHERE id = ?", [$ord, $have[$cname]]);
                } else {
                    db_insert('event_categories', ['name' => $cname, 'sort_order' => $ord, 'created_at' => date('Y-m-d H:i:s')]);
                }
            }
            $allowed = ['مراسم', 'شب‌های بازی', 'دورهمی', 'هنر'];
            foreach (q_all("SELECT id, name FROM event_categories") as $row) {
                if (!in_array(trim((string)$row['name']), $allowed, true)) {
                    q_exec("UPDATE events SET category_id = NULL WHERE category_id = ?", [(int)$row['id']]);
                    q_exec("DELETE FROM event_categories WHERE id = ?", [(int)$row['id']]);
                }
            }
        }
        // v12: R3/R4/R6/R9 home + admin-PV + tournament media + support attachment columns.
        if ($ver < 12) {
            if (!q_val("SHOW COLUMNS FROM tournaments LIKE 'created_by'")) {
                q_exec("ALTER TABLE tournaments ADD COLUMN created_by INT UNSIGNED NULL AFTER status");
            }
            if (!q_val("SHOW COLUMNS FROM events LIKE 'show_week'")) {
                q_exec("ALTER TABLE events ADD COLUMN show_week TINYINT(1) NOT NULL DEFAULT 0 AFTER show_home");
            }
            if (!q_val("SHOW COLUMNS FROM events LIKE 'week_icon'")) {
                q_exec("ALTER TABLE events ADD COLUMN week_icon VARCHAR(40) NOT NULL DEFAULT 'i-star8' AFTER show_week");
            }
            if (!q_val("SHOW COLUMNS FROM events LIKE 'date_label'")) {
                q_exec("ALTER TABLE events ADD COLUMN date_label VARCHAR(190) NULL AFTER week_icon");
            }
            if (!q_val("SHOW COLUMNS FROM support_tickets LIKE 'attachment'")) {
                q_exec("ALTER TABLE support_tickets ADD COLUMN attachment VARCHAR(255) NULL AFTER email");
            }
            if (!q_val("SHOW COLUMNS FROM requests LIKE 'responsibility'")) {
                q_exec("ALTER TABLE requests ADD COLUMN responsibility VARCHAR(500) NULL AFTER status");
            }
            if (!q_val("SHOW COLUMNS FROM event_media LIKE 'tournament_id'")) {
                q_exec("ALTER TABLE event_media ADD COLUMN tournament_id INT UNSIGNED NULL AFTER event_id, ADD KEY idx_tournament (tournament_id, sort_order)");
            }
            if (!q_val("SHOW COLUMNS FROM event_media LIKE 'event_id'")) {
                q_exec("ALTER TABLE event_media ADD COLUMN event_id INT UNSIGNED NULL AFTER id");
            }
            try { q_exec("ALTER TABLE event_media MODIFY event_id INT UNSIGNED NULL"); } catch (Throwable $e) {}
            try { q_exec("ALTER TABLE event_media MODIFY tournament_id INT UNSIGNED NULL"); } catch (Throwable $e) {}
            if (!q_val("SHOW INDEX FROM event_categories WHERE Key_name = 'uq_name'")) {
                try { q_exec("ALTER TABLE event_categories ADD UNIQUE KEY uq_name (name)"); } catch (Throwable $e) {}
            }
            require_once HANIEF_ROOT . '/inc/schema.php';
            hanief_schema_seed(db());
            try {
                q_exec("UPDATE users SET full_name = 'Amir Daei', role = 'super', permissions = NULL, role_title = NULL, email_verified = 1, phone_verified = 1 WHERE LOWER(username) = 'daei_amir120'");
                q_exec("UPDATE users SET full_name = 'حسین ترکان', role = 'super', permissions = NULL, role_title = 'مدیرعامل و رئیس هیئت‌مدیره', avatar = 'uploads/avatars/super2-a6ec3f84709f.jpg', email_verified = 1, phone_verified = 1 WHERE LOWER(username) = 'torkan11'");
            } catch (Throwable $e) {}
            foreach (q_all("SELECT id, name FROM event_categories") as $row) {
                $nm = trim((string)$row['name']);
                if ($nm === 'دورهمی‌ها' || $nm === 'دورهمی ها' || $nm === 'دورهمیها') {
                    q_exec("UPDATE event_categories SET name = 'دورهمی' WHERE id = ?", [(int)$row['id']]);
                }
            }
            foreach (['مراسم' => 1, 'شب‌های بازی' => 2, 'دورهمی' => 3, 'هنر' => 4] as $cname => $ord) {
                if (!q_val('SELECT id FROM event_categories WHERE name = ?', [$cname])) {
                    try { db_insert('event_categories', ['name' => $cname, 'sort_order' => $ord, 'created_at' => date('Y-m-d H:i:s')]); } catch (Throwable $e) {}
                }
            }
        }
        setting_set('schema_ver', '12');
    } catch (Throwable $e) {
        // Database not ready yet (e.g. during installation) – ignore.
    }
}

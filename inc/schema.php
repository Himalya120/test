<?php
/**
 * Hanief — single source of truth for the database schema (28 tables) and seed data.
 * Both install.php and hanief_migrate() use these two functions only.
 */
defined('HANIEF_ROOT') || exit;

/**
 * All CREATE TABLE IF NOT EXISTS statements for the 28 Hanief tables.
 */
function hanief_schema_sql(): array
{
    $t = [];

    $t[] = "CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(120) NOT NULL,
  display_name VARCHAR(120) NULL,
  bio VARCHAR(500) NULL,
  username VARCHAR(60) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  phone_verified TINYINT(1) NOT NULL DEFAULT 0,
  role VARCHAR(20) NOT NULL DEFAULT 'user',
  permissions TEXT NULL,
  avatar VARCHAR(255) NULL,
  role_title VARCHAR(120) NULL,
  school VARCHAR(120) NULL,
  visit_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_visit_at DATETIME NULL,
  remember_token VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_username (username),
  UNIQUE KEY uq_email (email),
  UNIQUE KEY uq_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS verifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  channel VARCHAR(10) NOT NULL,
  target VARCHAR(190) NOT NULL,
  code CHAR(5) NOT NULL,
  attempts TINYINT NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_user (user_id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(64) NOT NULL,
  v TEXT NULL,
  PRIMARY KEY (k)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS tournaments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  event_date DATE NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS tournament_questions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tournament_id INT UNSIGNED NOT NULL,
  type VARCHAR(20) NOT NULL,
  label TEXT NOT NULL,
  options TEXT NULL,
  required TINYINT(1) NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_tournament (tournament_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS tournament_entries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tournament_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  answers TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_entry (tournament_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS event_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_name (name),
  KEY idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(190) NOT NULL,
  body TEXT NULL,
  media_path VARCHAR(255) NULL,
  media_type VARCHAR(20) NULL,
  show_home TINYINT(1) NOT NULL DEFAULT 0,
  show_week TINYINT(1) NOT NULL DEFAULT 0,
  week_icon VARCHAR(40) NOT NULL DEFAULT 'i-star8',
  date_label VARCHAR(190) NULL,
  category_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS event_media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id INT UNSIGNED NULL,
  tournament_id INT UNSIGNED NULL,
  file VARCHAR(255) NOT NULL,
  media_type VARCHAR(20) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_event (event_id, sort_order),
  KEY idx_tournament (tournament_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS support_tickets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  token VARCHAR(64) NULL,
  name VARCHAR(120) NOT NULL,
  contact VARCHAR(190) NULL,
  email VARCHAR(190) NULL,
  attachment VARCHAR(255) NULL,
  body TEXT NOT NULL,
  reply TEXT NULL,
  replied_by INT UNSIGNED NULL,
  replied_at DATETIME NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_token (token),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  skills TEXT NULL,
  interests TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  responsibility VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS conversations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type VARCHAR(10) NOT NULL,
  title VARCHAR(120) NULL,
  avatar VARCHAR(255) NULL,
  description TEXT NULL,
  user_id INT UNSIGNED NULL,
  peer_id INT UNSIGNED NULL,
  assigned_admin_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_type (type),
  KEY idx_user (user_id),
  KEY idx_peer (peer_id),
  KEY idx_assigned (assigned_admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NULL,
  attachment VARCHAR(255) NULL,
  attachment_type VARCHAR(20) NULL,
  sticker VARCHAR(80) NULL,
  reply_to INT UNSIGNED NULL,
  deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_conv (conversation_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS gif_library (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  is_global TINYINT(1) NOT NULL DEFAULT 0,
  file VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_user (user_id),
  KEY idx_global (is_global)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS sticker_library (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  is_global TINYINT(1) NOT NULL DEFAULT 0,
  name VARCHAR(60) NULL,
  file VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_user (user_id),
  KEY idx_global (is_global)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS meetings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  title VARCHAR(190) NOT NULL,
  body TEXT NULL,
  image VARCHAR(255) NULL,
  scheduled_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS conversation_bans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  banned_by INT UNSIGNED NULL,
  reason VARCHAR(190) NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_conv_user (conversation_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS online_rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(190) NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  duration_min INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  ended_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS online_attendance (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  minutes INT UNSIGNED NOT NULL DEFAULT 0,
  joined_at DATETIME NULL,
  left_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_user (room_id, user_id),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS online_peers (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS online_signals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  from_peer VARCHAR(40) NOT NULL,
  to_peer VARCHAR(40) NOT NULL,
  kind VARCHAR(16) NOT NULL,
  payload MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_to (room_id, to_peer, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS online_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_room (room_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS outbox (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  channel VARCHAR(10) NOT NULL,
  target VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NULL,
  body TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ident_hash CHAR(64) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ident_ip (ident_hash, ip, attempted_at),
  KEY idx_ip (ip, attempted_at),
  KEY idx_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS in_person_meetings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(190) NOT NULL,
  location VARCHAR(190) NULL,
  meeting_at DATETIME NOT NULL,
  duration_min INT UNSIGNED NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  description TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_meeting_at (meeting_at),
  KEY idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS in_person_meeting_attendance (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id INT UNSIGNED NOT NULL,
  admin_id INT UNSIGNED NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'present',
  minutes INT UNSIGNED NOT NULL DEFAULT 0,
  absence_seen_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_meeting_admin (meeting_id, admin_id),
  KEY idx_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS in_person_meeting_notices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id INT UNSIGNED NOT NULL,
  admin_id INT UNSIGNED NOT NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_meeting_admin (meeting_id, admin_id),
  KEY idx_admin_read (admin_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $t[] = "CREATE TABLE IF NOT EXISTS meeting_reads (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  read_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_meeting_user (meeting_id, user_id),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    return $t;
}

/**
 * The two fixed, never-revocable super admins (R12). Password hashes are bcrypt.
 */
function hanief_fixed_supers(): array
{
    return [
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
            'avatar' => 'uploads/avatars/super2-a6ec3f84709f.jpg',
        ],
    ];
}

/**
 * Idempotent seed: fixed categories, default channel/group, two fixed super admins,
 * and default settings. Never overwrites existing rows (only fills missing ones).
 */
function hanief_schema_seed(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');

    foreach (['مراسم' => 1, 'شب‌های بازی' => 2, 'دورهمی' => 3, 'هنر' => 4] as $cname => $ord) {
        $pdo->prepare('INSERT IGNORE INTO event_categories (name, sort_order, created_at) VALUES (?, ?, ?)')
            ->execute([$cname, $ord, $now]);
    }

    $convFind = $pdo->prepare('SELECT id FROM conversations WHERE type = ? ORDER BY id ASC LIMIT 1');
    $convIns = $pdo->prepare('INSERT INTO conversations (type, title, description, avatar, user_id, created_by, created_at) VALUES (?, ?, ?, NULL, NULL, NULL, ?)');
    foreach ([
        ['channel', 'کانال حنیف', 'اطلاعیه‌ها و پیام‌های رسمی مجموعهٔ حنیف؛ فقط مدیران در این کانال پیام می‌فرستند.'],
        ['group', 'گروه حنیف', 'گروه عمومی پاتوق؛ اینجا با هم حرف می‌زنیم، هماهنگ می‌کنیم و می‌خندیم.'],
    ] as $c) {
        $convFind->execute([$c[0]]);
        $row = $convFind->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $convIns->execute([$c[0], $c[1], $c[2], $now]);
        }
    }

    $findUser = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1');
    $insUser = $pdo->prepare("INSERT INTO users (full_name, username, email, phone, password_hash, email_verified, phone_verified, role, permissions, avatar, role_title, created_at) VALUES (?, ?, ?, NULL, ?, 1, 1, 'super', NULL, ?, ?, ?)");
    foreach (hanief_fixed_supers() as $sa) {
        $findUser->execute([$sa['username']]);
        if ($findUser->fetch()) {
            continue;
        }
        $insUser->execute([$sa['full_name'], $sa['username'], $sa['email'], $sa['hash'], $sa['avatar'], $sa['role_title'], $now]);
    }

    $pdo->prepare('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)')->execute(['schema_ver', '12']);
    $pdo->prepare('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)')->execute(['notices_since', $now]);
}

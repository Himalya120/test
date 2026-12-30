<?php
/**
 * Admin – manage admins & super admins (super admin only).
 * Contract §28b: native .p-* design, two fixed super cards, add-admin form,
 * «ادمین‌های دیگر» list and conditional #edit-admin card.
 */
defined('HANIEF_ROOT') || exit;
require_admin();
$adm = current_user();
if (!is_super($adm)) {
    render_error_page(403, t('adm_super_only'));
}

$defs = permission_defs();

if (is_post()) {
    require_csrf();
    $username = strtolower(post('username'));
    $name = trim((string)post('full_name'));
    $password = (string)($_POST['password'] ?? '');
    $role = post('role', 'admin');
    if (!in_array($role, ['admin', 'super'], true)) {
        $role = 'admin';
    }
    $permsIn = $_POST['perms'] ?? [];
    $perms = [];
    if ($role === 'admin' && is_array($permsIn)) {
        foreach ($permsIn as $p) {
            if (isset($defs[$p])) {
                $perms[] = $p;
            }
        }
    }
    if (!preg_match('~^[a-zA-Z0-9_.\-]{3,40}$~', $username)) {
        flash_set('error', t('adm_admin_username_ph'));
        redirect(admin_path() . '/admins');
    }
    if (in_array($username, fixed_super_usernames(), true)) {
        flash_set('error', t('adm_username_reserved'));
        redirect(admin_path() . '/admins');
    }
    if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
        flash_set('error', t('err_name'));
        redirect(admin_path() . '/admins');
    }
    if (mb_strlen($password) < 8 || mb_strlen($password) > 64) {
        flash_set('error', t('err_pass_short'));
        redirect(admin_path() . '/admins');
    }
    if (q_one('SELECT id FROM users WHERE LOWER(username) = LOWER(?)', [$username])) {
        flash_set('error', t('adm_admin_exists'));
        redirect(admin_path() . '/admins');
    }
    $roleTitle = trim((string)post('role_title'));
    $avatar = null;
    $up = upload_file('avatar', ['jpg', 'jpeg', 'png', 'webp'], 5);
    if ($up['ok']) {
        $avatar = $up['path'];
    } elseif ($up['error'] !== 'no_file') {
        flash_set('error', upload_error_message($up['error']));
        redirect(admin_path() . '/admins');
    }
    db_insert('users', [
        'full_name' => $name,
        'username' => $username,
        'email' => null,
        'phone' => null,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'email_verified' => 1,
        'phone_verified' => 1,
        'role' => $role,
        'permissions' => $role === 'super' ? null : json_encode(array_values(array_unique($perms))),
        'avatar' => $avatar,
        'role_title' => $roleTitle !== '' ? mb_substr($roleTitle, 0, 120) : null,
        'remember_token' => null,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    support_assign_pending();
    flash_set('success', t('adm_admin_created'));
    redirect(admin_path() . '/admins');
}

/* Two fixed, sealed super admins (always rendered, fallbacks if DB row missing). */
$fixedDefaults = [
    'daei_amir120' => [
        'username' => 'daei_amir120', 'full_name' => 'Amir Daei', 'role_title' => null,
        'avatar' => null, 'lock' => 'adm_super1_lock',
    ],
    'torkan11' => [
        'username' => 'torkan11', 'full_name' => 'حسین ترکان',
        'role_title' => 'مدیرعامل و رئیس هیئت‌مدیره',
        'avatar' => 'uploads/avatars/super2-a6ec3f84709f.jpg', 'lock' => 'adm_super2_lock',
    ],
];
$fixedSupers = [];
foreach ($fixedDefaults as $uname => $def) {
    $row = q_one('SELECT * FROM users WHERE LOWER(username) = ?', [$uname]);
    if ($row) {
        $def['full_name'] = (string)$row['full_name'] !== '' ? (string)$row['full_name'] : $def['full_name'];
        $def['role_title'] = $row['role_title'] ?: $def['role_title'];
        $def['avatar'] = $row['avatar'] ?: $def['avatar'];
    }
    $fixedSupers[] = $def;
}

/* Conditional edit card: only for an existing non-fixed admin/super. */
$editId = (int)get('edit', 0);
$editAdmin = null;
$editBlocked = false;
if ($editId > 0) {
    $cand = find_user($editId);
    if ($cand && is_admin($cand)) {
        if (is_fixed_super($cand)) {
            $editBlocked = true;
        } else {
            $editAdmin = $cand;
        }
    }
}
if ($editAdmin) {
    $editPerms = user_permissions($editAdmin);
    $editIsSelf = (int)$editAdmin['id'] === (int)$adm['id'];
}

$others = q_all(
    "SELECT * FROM users WHERE role IN ('admin', 'super') AND LOWER(username) NOT IN (?, ?) ORDER BY (role = 'super') DESC, id ASC",
    fixed_super_usernames()
);

$adminTitle = t('adm_admins');
$adminSub = t('adm_super_only');
$activeNav = '';
$pageTitle = t('admin_panel') . ' – ' . t('adm_admins');
require HANIEF_ROOT . '/inc/layout_header.php';

$adminActive = 'admins';
require HANIEF_ROOT . '/pages/admin/_header.php';
?>

<div class="p-card" style="margin-bottom:18px">
  <div class="p-card-head">
    <h2><svg class="ico"><use href="#i-shield"/></svg><?= e(t('adm_supers_title')) ?></h2>
    <small><?= e(t('adm_supers_note')) ?></small>
  </div>
  <div class="adm-grid">
    <?php foreach ($fixedSupers as $fs): ?>
      <?php
      $fsName = (string)$fs['full_name'];
      $fsTitle = trim((string)($fs['role_title'] ?? ''));
      if ($fsTitle === '') {
          $fsTitle = t('adm_super_primary');
      }
      ?>
      <div class="adm-card">
        <div class="adm-ava">
          <?php if (!empty($fs['avatar'])): ?>
            <img src="<?= e(upload_url($fs['avatar'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;display:block">
          <?php else: ?>
            <?= e(initials($fsName)) ?>
          <?php endif; ?>
        </div>
        <div class="adm-info">
          <b><?= e($fsName) ?></b>
          <span class="adm-title"><?= e($fsTitle) ?></span>
          <div class="adm-user" dir="ltr">@<?= e($fs['username']) ?></div>
          <span class="adm-lock"><?= icon('lock') ?><?= e(t($fs['lock'])) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="p-card" style="margin-bottom:18px">
  <div class="p-card-head">
    <h2><svg class="ico"><use href="#i-plus"/></svg><?= e(t('adm_admins_new')) ?></h2>
  </div>
  <form class="p-form" method="post" action="<?= e(url(admin_path() . '/admins')) ?>" enctype="multipart/form-data" autocomplete="off">
    <?= csrf_field() ?>
    <div class="p-form-grid">
      <div class="field">
        <label for="a-username"><?= e(t('adm_admin_username')) ?> <span class="req">*</span></label>
        <input class="input ltr" id="a-username" name="username" required pattern="[a-zA-Z0-9_.\-]{3,40}" maxlength="40" placeholder="<?= e(t('adm_admin_username_ph')) ?>">
      </div>
      <div class="field">
        <label for="a-name"><?= e(t('adm_admin_name')) ?> <span class="req">*</span></label>
        <input class="input" id="a-name" name="full_name" required minlength="3" maxlength="120">
      </div>
      <div class="field">
        <label for="a-role-title"><?= e(t('adm_admin_role_title')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="input" id="a-role-title" name="role_title" maxlength="120" placeholder="<?= e(t('adm_admin_role_ph')) ?>">
      </div>
      <div class="field">
        <label for="a-avatar"><?= e(t('adm_admin_avatar')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
        <input class="file-input" id="a-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
        <div class="hint"><?= e(t('adm_admin_avatar_hint')) ?></div>
      </div>
      <div class="field">
        <label for="a-pass"><?= e(t('adm_admin_pass')) ?> <span class="req">*</span></label>
        <input class="input ltr" id="a-pass" type="password" name="password" required minlength="8" maxlength="64" autocomplete="new-password">
      </div>
      <div class="field">
        <label for="a-role"><?= e(t('adm_admin_role')) ?></label>
        <select class="select" id="a-role" name="role">
          <option value="admin"><?= e(t('adm_admin_role_admin')) ?></option>
          <option value="super"><?= e(t('adm_admin_role_super')) ?></option>
        </select>
      </div>
      <div class="field span2" id="a-perms-wrap">
        <label><?= e(t('adm_admin_perms')) ?></label>
        <div class="flex wrap" style="gap:8px 18px">
          <?php foreach ($defs as $key => $labelKey): ?>
            <label class="check-row">
              <input type="checkbox" name="perms[]" value="<?= e($key) ?>">
              <span><?= e(t($labelKey)) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
        <div class="hint"><?= e(t('adm_admin_super_perm_hint')) ?></div>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn btn--primary" type="submit"><?= icon('shield') ?><?= e(t('adm_create_btn')) ?></button>
    </div>
  </form>
</div>

<div class="p-card" style="margin-bottom:18px">
  <div class="p-card-head">
    <h2><svg class="ico"><use href="#i-users"/></svg><?= e(t('adm_others_title')) ?></h2>
    <small><?= e(n(count($others))) ?> نفر</small>
  </div>
  <?php if ($others): ?>
    <div class="p-list">
      <?php foreach ($others as $a): ?>
        <?php
        $aName = trim((string)$a['full_name']) ?: (string)$a['username'];
        $aIsSuper = $a['role'] === 'super';
        $aTitle = trim((string)($a['role_title'] ?? ''));
        $canRevoke = !$aIsSuper && (int)$a['id'] !== (int)$adm['id'];
        ?>
        <div class="p-item">
          <span class="p-user-ava p-user-ava--42">
            <?php if (!empty($a['avatar'])): ?><img src="<?= e(upload_url($a['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($aName)) ?><?php endif; ?>
          </span>
          <div class="p-item-main">
            <b><?= e($aName) ?>
              <?php if ($aIsSuper): ?><span class="p-tag p-tag--blue"><?= e(t('adm_admin_role_super')) ?></span><?php else: ?><span class="p-tag"><?= e(t('adm_admin_role_admin')) ?></span><?php endif; ?>
            </b>
            <small dir="ltr" style="display:block;text-align:right">@<?= e($a['username']) ?></small>
            <small><?php if ($aTitle !== ''): ?><?= e($aTitle) ?> · <?php endif; ?><?= e(admin_permission_summary($a)) ?></small>
          </div>
          <div class="p-item-actions">
            <a class="p-ibtn" href="<?= e(url(admin_path() . '/admins')) ?>?edit=<?= (int)$a['id'] ?>#edit-admin" title="<?= e(t('adm_admin_edit')) ?>"><?= icon('edit') ?></a>
            <?php if ($canRevoke): ?>
              <form method="post" action="<?= e(url(admin_path() . '/admins/' . (int)$a['id'] . '/revoke')) ?>" style="display:inline-flex;margin:0" onsubmit="return confirm('<?= e(t('adm_revoke_confirm')) ?>')">
                <?= csrf_field() ?>
                <button type="submit" class="p-ibtn p-ibtn--danger" title="<?= e(t('adm_revoke_title')) ?>"><?= icon('trash') ?></button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="p-empty"><span class="ico3d ico3d--indigo"><svg><use href="#i-users"/></svg></span><b><?= e(t('adm_others_empty')) ?></b></div>
  <?php endif; ?>
</div>

<?php if ($editBlocked): ?>
  <div class="p-card" style="margin-bottom:18px">
    <div class="p-note"><?= e(t('adm_fixed_no_edit')) ?></div>
  </div>
<?php endif; ?>

<?php if ($editAdmin): ?>
  <div class="p-card" id="edit-admin">
    <div class="p-card-head">
      <h2><svg class="ico"><use href="#i-edit"/></svg><?= e(t('adm_edit_heading')) ?> <?= e($editAdmin['full_name']) ?></h2>
      <a class="btn btn--outline btn--sm" href="<?= e(url(admin_path() . '/admins')) ?>"><?= e(t('adm_edit_cancel')) ?></a>
    </div>
    <form class="p-form" method="post" action="<?= e(url(admin_path() . '/admins/' . (int)$editAdmin['id'] . '/update')) ?>" enctype="multipart/form-data" autocomplete="off">
      <?= csrf_field() ?>
      <div class="profile-avatar-row">
        <?= avatar_html($editAdmin, 'lg') ?>
        <div class="profile-avatar-fields">
          <label for="ae-avatar" class="profile-label"><?= e(t('adm_admin_avatar')) ?></label>
          <input class="file-input" id="ae-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($editAdmin['avatar'])): ?>
            <label class="profile-remove"><input type="checkbox" name="remove_avatar" value="1"> <?= e(t('profile_avatar_remove')) ?></label>
          <?php endif; ?>
        </div>
      </div>
      <div class="p-form-grid">
        <div class="field">
          <label for="ae-username"><?= e(t('adm_admin_username')) ?></label>
          <input class="input ltr" id="ae-username" type="text" value="@<?= e($editAdmin['username'] ?? '') ?>" disabled>
        </div>
        <div class="field">
          <label for="ae-name"><?= e(t('adm_admin_name')) ?> <span class="req">*</span></label>
          <input class="input" id="ae-name" type="text" name="full_name" required minlength="3" maxlength="120" value="<?= e($editAdmin['full_name']) ?>">
        </div>
        <div class="field">
          <label for="ae-role-title"><?= e(t('adm_admin_role_title')) ?> <span class="opt">(<?= e(t('optional')) ?>)</span></label>
          <input class="input" id="ae-role-title" type="text" name="role_title" maxlength="120" value="<?= e((string)($editAdmin['role_title'] ?? '')) ?>" placeholder="<?= e(t('adm_admin_role_ph')) ?>">
        </div>
        <div class="field">
          <label for="ae-pass"><?= e(t('adm_admin_pass_new')) ?></label>
          <input class="input ltr" id="ae-pass" type="password" name="password" minlength="8" maxlength="64" autocomplete="new-password" placeholder="<?= e(t('adm_admin_pass_keep')) ?>">
        </div>
        <div class="field">
          <label for="ae-role"><?= e(t('adm_admin_role')) ?></label>
          <?php if ($editIsSelf): ?>
            <input class="input" id="ae-role" type="text" value="<?= e(t('adm_admin_role_super')) ?>" disabled>
            <input type="hidden" name="role" value="super">
          <?php else: ?>
            <select class="select" id="ae-role" name="role">
              <option value="admin" <?= $editAdmin['role'] === 'admin' ? 'selected' : '' ?>><?= e(t('adm_admin_role_admin')) ?></option>
              <option value="super" <?= $editAdmin['role'] === 'super' ? 'selected' : '' ?>><?= e(t('adm_admin_role_super')) ?></option>
            </select>
          <?php endif; ?>
        </div>
        <div class="field span2" id="ae-perms-wrap">
          <label><?= e(t('adm_admin_perms')) ?></label>
          <div class="flex wrap" style="gap:8px 18px">
            <?php foreach ($defs as $key => $labelKey): ?>
              <label class="check-row">
                <input type="checkbox" name="perms[]" value="<?= e($key) ?>" <?= in_array($key, $editPerms, true) ? 'checked' : '' ?>>
                <span><?= e(t($labelKey)) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <div class="hint"><?= e(t('adm_admin_super_perm_hint')) ?></div>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn--primary" type="submit"><?= icon('check') ?><?= e(t('save')) ?></button>
        <a class="btn btn--outline" href="<?= e(url(admin_path() . '/admins')) ?>"><?= e(t('cancel')) ?></a>
      </div>
    </form>
  </div>
<?php endif; ?>

<script>
(function () {
  function syncPerms(sel, wrap) {
    if (!sel || !wrap) return;
    var off = sel.value === 'super';
    wrap.style.opacity = off ? '.45' : '1';
    wrap.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.disabled = off; });
  }
  var aRole = document.getElementById('a-role');
  if (aRole) {
    var aWrap = document.getElementById('a-perms-wrap');
    aRole.addEventListener('change', function () { syncPerms(aRole, aWrap); });
    syncPerms(aRole, aWrap);
  }
  var eRole = document.getElementById('ae-role');
  if (eRole && eRole.tagName === 'SELECT') {
    var eWrap = document.getElementById('ae-perms-wrap');
    eRole.addEventListener('change', function () { syncPerms(eRole, eWrap); });
    syncPerms(eRole, eWrap);
  }
})();
</script>

<?php require HANIEF_ROOT . '/pages/admin/_footer.php'; ?>
<?php require HANIEF_ROOT . '/inc/layout_footer.php'; ?>

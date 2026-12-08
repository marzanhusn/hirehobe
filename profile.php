<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Auth.php';

$sessionUser = require_login();
$db          = Database::getConnection();
$userRepo    = new User($db);
$authRepo    = new Auth($db);
$profile     = $userRepo->findById((int)$sessionUser['id']) ?? $sessionUser;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $area     = trim($_POST['area'] ?? 'Sylhet');

        if (mb_strlen($fullName) < 2) {
            set_flash('Full name must be at least 2 characters.', 'danger');
        } else {
            $newAvatar = null;
            if (!empty($_FILES['avatar']['name'])) {
                $upload = store_uploaded_file(
                    $_FILES['avatar'],
                    ['image/jpeg' => 'jpg', 'image/png' => 'png'],
                    UPLOAD_AVATAR_DIR,
                    UPLOAD_AVATAR_URL,
                    'avatar_' . (int)$sessionUser['id']
                );
                if (!$upload['ok']) {
                    set_flash($upload['error'] ?? 'Avatar upload failed.', 'danger');
                    header('Location: profile.php');
                    exit;
                }
                $newAvatar = $upload['path'];
            }

            $userRepo->updateProfile((int)$sessionUser['id'], $fullName, $phone, $area, $newAvatar);
            $_SESSION['user']['full_name'] = $fullName;
            $_SESSION['user']['phone']     = $phone;
            $_SESSION['user']['area']      = $area;
            if ($newAvatar !== null) $_SESSION['user']['avatar_path'] = $newAvatar;

            set_flash('Profile updated.', 'success');
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $res = $authRepo->changePassword((int)$sessionUser['id'], $_POST['current_password'] ?? '', $_POST['new_password'] ?? '');
        set_flash($res['ok'] ? 'Password changed successfully.' : ($res['error'] ?? 'Unable to change password.'), $res['ok'] ? 'success' : 'danger');
        header('Location: profile.php');
        exit;
    }
}

$pageTitle = 'Profile - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <div class="card form-card">
    <div class="row" style="margin-bottom:20px">
      <div class="av" style="width:58px;height:58px;background:var(--primary);font-size:22px">
        <?php if (!empty($profile['avatar_path'])): ?>
          <img src="<?= e($profile['avatar_path']) ?>" alt="<?= e($profile['full_name']) ?>">
        <?php else: ?>
          <?= e(strtoupper(mb_substr($profile['full_name'], 0, 1))) ?>
        <?php endif; ?>
      </div>
      <div>
        <h1 style="font-size:26px">Your profile</h1>
        <p class="muted sm">
          Email: <strong><?= e($profile['email']) ?></strong> &middot;
          Role: <span style="text-transform:capitalize"><?= e($profile['role']) ?></span>
          <?php if (!empty($profile['is_verified'])): ?>&middot; <span class="verified-chip">✓ Verified</span><?php endif; ?>
        </p>
      </div>
    </div>

    <form method="post" enctype="multipart/form-data" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">
      <div class="field">
        <label for="fn">Full name</label>
        <input id="fn" name="full_name" type="text" minlength="2" value="<?= e($profile['full_name']) ?>" required>
        <div class="err" role="alert"></div>
      </div>

      <div class="form-grid">
        <div class="field">
          <label for="ph">Phone number</label>
          <input id="ph" name="phone" type="tel" value="<?= e($profile['phone'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="ar">Neighbourhood / Area</label>
          <input id="ar" name="area" type="text" value="<?= e($profile['area'] ?? 'Sylhet') ?>" required>
          <div class="err" role="alert"></div>
        </div>
      </div>

      <div class="field">
        <label for="avatar">Profile photo (JPG or PNG &mdash; max 2 MB)</label>
        <input id="avatar" name="avatar" type="file" accept=".jpg,.jpeg,.png">
      </div>
      <button class="btn block" type="submit">Update profile</button>
    </form>

    <hr style="border:0;border-top:1px solid var(--line);margin:26px 0 18px">
    <h2 style="font-size:20px;margin-bottom:14px">Change password</h2>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="field">
        <label for="cpw">Current password</label>
        <div class="pass">
          <input id="cpw" name="current_password" type="password" autocomplete="current-password" required>
          <button type="button" data-toggle-pass="cpw" aria-pressed="false">Show</button>
        </div>
        <div class="err" role="alert"></div>
      </div>
      <div class="field">
        <label for="npw">New password</label>
        <div class="pass">
          <input id="npw" name="new_password" type="password" minlength="6" autocomplete="new-password" required>
          <button type="button" data-toggle-pass="npw" aria-pressed="false">Show</button>
        </div>
        <div class="err" role="alert"></div>
      </div>
      <button class="btn ghost block" type="submit">Save new password</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/Auth.php';

if (current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $role  = $_POST['role'] ?? 'seeker';
    $phone = trim($_POST['phone'] ?? '');
    $area  = trim($_POST['area'] ?? 'Sylhet');

    if (mb_strlen($name) < 2) {
        $error = 'Enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $auth = new Auth(Database::getConnection());
        $res  = $auth->register($name, $email, $pass, $role, $phone, $area);
        if ($res['ok']) {
            session_regenerate_id(true);
            $_SESSION['user'] = $res['user'];
            set_flash('Account created. Welcome, ' . $name . '.', 'success');
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'];
    }
}

$selectedRole = $_POST['role'] ?? 'seeker';
$pageTitle    = 'Create your account - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <div class="card auth">
    <h1 style="font-size:26px;text-align:center;margin-bottom:4px">Create your account</h1>
    <p class="muted" style="text-align:center;margin-bottom:22px">Join to book help, post urgent hires, or offer services.</p>

    <?php if ($error !== ''): ?>
      <div class="alert-box alert-danger" style="margin-bottom:16px" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <div id="google-err" class="alert-box alert-danger" style="display:none;margin-bottom:16px" role="alert"></div>

    <form method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="nm">Full name</label>
        <input id="nm" name="full_name" type="text" minlength="2" autocomplete="name" value="<?= e($_POST['full_name'] ?? '') ?>" required>
        <div class="err" role="alert"></div>
      </div>
      <div class="field">
        <label for="em">Email</label>
        <input id="em" name="email" type="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        <div class="err" role="alert"></div>
      </div>
      <div class="field">
        <label for="role">Account role</label>
        <select id="role" name="role">
          <option value="seeker" <?php if ($selectedRole === 'seeker') echo 'selected'; ?>>Seeker (Book help &amp; post urgent hires)</option>
          <option value="helper" <?php if ($selectedRole === 'helper') echo 'selected'; ?>>Helper (Offer services &amp; send urgent offers)</option>
        </select>
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="ph">Phone (optional)</label>
          <input id="ph" name="phone" type="tel" value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="ar">Area</label>
          <input id="ar" name="area" type="text" value="<?= e($_POST['area'] ?? 'Sylhet') ?>" required>
          <div class="err" role="alert"></div>
        </div>
      </div>
      <div class="field">
        <label for="pw">Password</label>
        <div class="pass">
          <input id="pw" name="password" type="password" minlength="6" autocomplete="new-password" required>
          <button type="button" data-toggle-pass="pw" aria-pressed="false">Show</button>
        </div>
        <div class="err" role="alert"></div>
      </div>
      <button class="btn block" type="submit">Sign up</button>
    </form>

    <?php if (defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== ''): ?>
      <div style="text-align:center;margin:16px 0 10px" class="muted sm">or sign up with</div>
      <div style="display:flex;justify-content:center">
        <div id="g_id_onload"
             data-client_id="<?= e(GOOGLE_CLIENT_ID) ?>"
             data-context="signup"
             data-ux_mode="popup"
             data-callback="handleGoogleAuth"
             data-auto_prompt="false">
        </div>
        <div class="g_id_signin"
             data-type="standard"
             data-shape="rectangular"
             data-theme="outline"
             data-text="signup_with"
             data-size="large"
             data-logo_alignment="left">
        </div>
      </div>
      <script src="https://accounts.google.com/gsi/client" async defer></script>
      <script>
        async function handleGoogleAuth(response) {
          const errBox = document.getElementById('google-err');
          errBox.style.display = 'none';

          const body = new URLSearchParams();
          body.append('csrf_token', <?= json_encode(csrf_token()) ?>);
          body.append('credential', response.credential || '');

          const roleEl = document.getElementById('role');
          if (roleEl) body.append('role', roleEl.value);

          try {
            const res = await fetch('google_auth.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
              body: body.toString()
            });
            const data = await res.json();
            if (data.ok) {
              window.location.href = data.redirect || 'dashboard.php';
            } else {
              errBox.textContent = data.error || 'Google sign-up failed.';
              errBox.style.display = 'block';
            }
          } catch (e) {
            errBox.textContent = 'Network error during Google sign-up.';
            errBox.style.display = 'block';
          }
        }
      </script>
    <?php endif; ?>

    <p class="sm" style="text-align:center;margin-top:16px">Already registered? <a href="login.php">Log in</a></p>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

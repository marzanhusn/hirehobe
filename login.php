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
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($pass === '') {
        $error = 'Password is required.';
    } else {
        $auth = new Auth(Database::getConnection());
        $res  = $auth->login($email, $pass, $ip);
        if ($res['ok']) {
            session_regenerate_id(true);
            $_SESSION['user'] = $res['user'];
            set_flash('Welcome, ' . $res['user']['full_name'] . '.', 'success');
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'];
    }
}

$pageTitle = 'Log in - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <div class="card auth">
    <h1 style="font-size:26px;text-align:center;margin-bottom:4px">Welcome back</h1>
    <p class="muted" style="text-align:center;margin-bottom:22px">Log in to book help or send urgent hire offers.</p>

    <?php if ($error !== ''): ?>
      <div class="alert-box alert-danger" style="margin-bottom:16px" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <div id="google-err" class="alert-box alert-danger" style="display:none;margin-bottom:16px" role="alert"></div>

    <form method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="em">Email</label>
        <input id="em" name="email" type="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" required>
        <div class="err" role="alert"></div>
      </div>
      <div class="field">
        <label for="pw">Password</label>
        <div class="pass">
          <input id="pw" name="password" type="password" autocomplete="current-password" required>
          <button type="button" data-toggle-pass="pw" aria-pressed="false">Show</button>
        </div>
        <div class="err" role="alert"></div>
      </div>
      <button class="btn block" type="submit">Log in</button>
    </form>

    <?php if (defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== ''): ?>
      <div style="text-align:center;margin:16px 0 10px" class="muted sm">or continue with</div>
      <div style="display:flex;justify-content:center">
        <div id="g_id_onload"
             data-client_id="<?= e(GOOGLE_CLIENT_ID) ?>"
             data-context="signin"
             data-ux_mode="popup"
             data-callback="handleGoogleAuth"
             data-auto_prompt="false">
        </div>
        <div class="g_id_signin"
             data-type="standard"
             data-shape="rectangular"
             data-theme="outline"
             data-text="signin_with"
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
              errBox.textContent = data.error || 'Google sign-in failed.';
              errBox.style.display = 'block';
            }
          } catch (e) {
            errBox.textContent = 'Network error during Google sign-in.';
            errBox.style.display = 'block';
          }
        }
      </script>
    <?php endif; ?>

    <p class="sm" style="text-align:center;margin-top:16px">New here? <a href="register.php">Create an account</a></p>
    <p class="muted sm" style="text-align:center;margin-top:8px">
      Demo accounts (password: <code>password</code>):<br>
      <code>admin@hirehobe.test</code> &middot; <code>rafiq@hirehobe.test</code> &middot; <code>sara@hirehobe.test</code>
    </p>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

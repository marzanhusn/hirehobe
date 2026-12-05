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

    <p class="sm" style="text-align:center;margin-top:16px">New here? <a href="register.php">Create an account</a></p>
    <p class="muted sm" style="text-align:center;margin-top:8px">
      Demo accounts (password: <code>Password123!</code>):<br>
      <code>marzan@hirehobe.local</code> &middot; <code>rafiq@hirehobe.local</code> &middot; <code>admin@hirehobe.local</code>
    </p>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

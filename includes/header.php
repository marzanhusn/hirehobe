<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';

$user        = current_user();
$currentPage = basename($_SERVER['PHP_SELF']);
$flash       = get_flash();
$pageTitle   = $pageTitle ?? 'HireHobe: Community Help Platform';

if (!function_exists('nav_current')) {
    function nav_current(string $page, string $currentPage): string
    {
        return $page === $currentPage ? ' aria-current="page"' : '';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%A4%9D%3C/text%3E%3C/svg%3E">
  <script>
    (function () {
      try {
        var t = localStorage.getItem('hh-theme');
        if (t === 'light' || t === 'dark') document.documentElement.setAttribute('data-theme', t);
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <a class="skip" href="#main-content">Skip to content</a>

  <header class="nav">
    <div class="wrap nav-inner">
      <a class="logo" href="index.php">HireHobe</a>

      <nav class="links" id="links" aria-label="Main">
        <a href="index.php"<?= nav_current('index.php', $currentPage) ?>>Services</a>
        <a href="urgent_hire.php"<?= nav_current('urgent_hire.php', $currentPage) ?>>Urgent hire</a>
        <?php if ($user !== null): ?>
          <a href="dashboard.php"<?= nav_current('dashboard.php', $currentPage) ?>>Dashboard</a>
          <a href="profile.php"<?= nav_current('profile.php', $currentPage) ?>>Profile</a>
          <a href="logout.php">Log out</a>
        <?php else: ?>
          <a href="login.php"<?= ($currentPage === 'login.php') ? ' aria-current="page"' : '' ?>>Log in</a>
          <a class="nav-cta" href="register.php"<?= ($currentPage === 'register.php') ? ' aria-current="page"' : '' ?>>Sign up</a>
        <?php endif; ?>
      </nav>

      <button class="themebtn" id="theme" type="button" aria-label="Toggle light or dark theme">Theme</button>
    </div>
  </header>

  <main id="main-content" tabindex="-1">
    <?php if ($flash !== null): ?>
      <div class="wrap flash-wrap">
        <div class="alert-box alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
      </div>
    <?php endif; ?>

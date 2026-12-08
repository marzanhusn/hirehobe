<?php
declare(strict_types=1);

http_response_code(404);
$pageTitle = 'Page not found - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <div class="card empty" style="margin-top:40px">
    <span aria-hidden="true">🧭</span>
    <h1 style="font-size:24px;margin-bottom:8px">Page not found</h1>
    <p style="margin-bottom:16px">The page you requested does not exist.</p>
    <a class="btn" href="index.php">Back to services</a>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/service_grid.php';
require_once __DIR__ . '/classes/Service.php';

$serviceRepo = new Service(Database::getConnection());
$keyword     = trim($_GET['q'] ?? '');
$category    = trim($_GET['category'] ?? '');
$status      = trim($_GET['status'] ?? '');
$page        = max(1, (int)($_GET['page'] ?? 1));

$searchResult = $serviceRepo->search($keyword, $category, $status, $page, 6);
$categories   = $serviceRepo->categories();

$pageTitle = 'HireHobe: Community Help Platform';
require_once __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="wrap">
    <h1>Find trusted help in your community</h1>
    <p>Book a nearby helper for everyday jobs, or post an urgent hire request when every minute counts.</p>

    <form class="search" id="sf" method="get" action="index.php" role="search">
      <label class="sm" for="q" style="position:absolute;left:-999px">Search services</label>
      <input id="q" name="q" type="search" placeholder="Try plumber, tutor, laptop" value="<?= e($keyword) ?>">
      <select name="category" aria-label="Service category">
        <option value="">All categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat) ?>" <?php if ($category === $cat) echo 'selected'; ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn" type="submit">Search</button>
    </form>

    <label class="hero-check">
      <input type="checkbox" id="avail-only" <?php if ($status === 'available') echo 'checked'; ?>>
      Available only
    </label>
  </div>
</section>

<div class="wrap">
  <section class="sec">
    <h2>How it works</h2>
    <div class="steps-grid">
      <div class="card step"><div class="num">1</div><h3>Search</h3><p class="muted">Find a helper by skill or service.</p></div>
      <div class="card step"><div class="num">2</div><h3>Book</h3><p class="muted">Pick a service and send your request.</p></div>
      <div class="card step"><div class="num">3</div><h3>Get it done</h3><p class="muted">Meet your helper and track the job.</p></div>
    </div>
  </section>

  <section class="sec">
    <div class="row between wrapf" style="margin-bottom:18px">
      <h2>Available services</h2>
      <div class="row wrapf" role="group" aria-label="Availability filter">
        <a class="pill status-pill <?php if ($status !== 'available') echo 'active'; ?>" data-status="" href="index.php">All</a>
        <a class="pill status-pill <?php if ($status === 'available') echo 'active'; ?>" data-status="available" href="index.php?status=available">Available only</a>
      </div>
    </div>
    <div id="services-container">
      <?php render_service_grid($searchResult, $keyword, $category, $status); ?>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/UrgentHire.php';

$urgentRepo = new UrgentHire(Database::getConnection());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $user    = require_login();
    $action  = $_POST['action'] ?? '';
    $isAdmin = ($user['role'] === 'admin');

    if ($action === 'create_urgent') {
        $category    = trim($_POST['category'] ?? '');
        $title       = trim($_POST['title'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $budget      = (float)($_POST['budget'] ?? 0);
        $neededBy    = trim($_POST['needed_by'] ?? 'Today');
        $phone       = trim($_POST['contact_phone'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $urgency     = $_POST['urgency'] ?? 'high';

        if (!in_array($urgency, ['normal', 'high', 'critical'], true)) {
            $urgency = 'high';
        }

        if (in_array($category, SERVICE_CATEGORIES, true) && mb_strlen($title) >= 4 && mb_strlen($location) >= 3 && mb_strlen($description) >= 6 && $budget > 0) {
            $urgentRepo->create((int)$user['id'], $category, $title, $location, $budget, $neededBy, $phone, $description, $urgency);
            set_flash('Urgent hire request posted.', 'success');
            header('Location: urgent_hire.php');
            exit;
        }
        set_flash('Please fill in all urgent hire fields properly (budget > 0).', 'danger');
    } elseif ($action === 'mark_hired') {
        $requestId = (int)($_POST['request_id'] ?? 0);
        if ($urgentRepo->markHired($requestId, (int)$user['id'], $isAdmin)) {
            set_flash('Urgent hire request marked as hired.', 'success');
        }
        header('Location: urgent_hire.php');
        exit;
    } elseif ($action === 'delete_urgent') {
        $requestId = (int)($_POST['request_id'] ?? 0);
        if ($urgentRepo->delete($requestId, (int)$user['id'], $isAdmin)) {
            set_flash('Urgent hire request removed.', 'success');
        }
        header('Location: urgent_hire.php');
        exit;
    }
}

$filterCat     = trim($_GET['category'] ?? '');
$filterUrgency = trim($_GET['urgency'] ?? '');
$filterStatus  = $_GET['status'] ?? 'open';
if (!in_array($filterStatus, ['open', 'hired', 'all'], true)) {
    $filterStatus = 'open';
}

$requests = $urgentRepo->listAll($filterCat, $filterUrgency, $filterStatus === 'all' ? '' : $filterStatus);
$me       = current_user();

$pageTitle = 'Urgent Hire Board - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <section class="sec">
    <div class="row between wrapf" style="margin-bottom:8px">
      <h2>Urgent hire board</h2>
      <form method="get" class="row wrapf" style="gap:8px">
        <select name="category" onchange="this.form.submit()" aria-label="Filter by category">
          <option value="">All categories</option>
          <?php foreach (SERVICE_CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>" <?php if ($filterCat === $cat) echo 'selected'; ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="urgency" onchange="this.form.submit()" aria-label="Filter by urgency">
          <option value="">All urgency</option>
          <option value="critical" <?php if ($filterUrgency === 'critical') echo 'selected'; ?>>Critical</option>
          <option value="high" <?php if ($filterUrgency === 'high') echo 'selected'; ?>>High</option>
          <option value="normal" <?php if ($filterUrgency === 'normal') echo 'selected'; ?>>Normal</option>
        </select>
        <select name="status" onchange="this.form.submit()" aria-label="Filter by status">
          <option value="open" <?php if ($filterStatus === 'open') echo 'selected'; ?>>Open only</option>
          <option value="hired" <?php if ($filterStatus === 'hired') echo 'selected'; ?>>Hired</option>
          <option value="all" <?php if ($filterStatus === 'all') echo 'selected'; ?>>All requests</option>
        </select>
      </form>
    </div>
    <p class="muted" style="margin-bottom:20px">Need immediate help? Post an urgent job with your budget and get fast offers from nearby helpers.</p>

    <?php if ($me !== null): ?>
      <details class="card" style="padding:18px;margin-bottom:20px">
        <summary style="font-weight:700;cursor:pointer;color:var(--danger)">+ Post an urgent hire request</summary>
        <form method="post" style="margin-top:16px" data-validate novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_urgent">

          <div class="form-grid">
            <div class="field">
              <label for="ucat">Category</label>
              <select id="ucat" name="category" required>
                <?php foreach (SERVICE_CATEGORIES as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="uurg">Urgency level</label>
              <select id="uurg" name="urgency">
                <option value="critical">Critical (ASAP)</option>
                <option value="high" selected>High (Today)</option>
                <option value="normal">Normal (Within 24h)</option>
              </select>
            </div>
          </div>

          <div class="form-grid">
            <div class="field">
              <label for="utitle">Job title</label>
              <input id="utitle" name="title" type="text" minlength="4" maxlength="150" placeholder="e.g., Burst pipe leaking fast" required>
              <div class="err" role="alert"></div>
            </div>
            <div class="field">
              <label for="ubudget">Urgent budget (৳)</label>
              <input id="ubudget" name="budget" type="number" min="100" step="50" value="500" required>
              <div class="err" role="alert"></div>
            </div>
          </div>

          <div class="form-grid">
            <div class="field">
              <label for="uneed">Needed by</label>
              <input id="uneed" name="needed_by" type="text" maxlength="60" placeholder="e.g., Within 2 hours" value="Within 2 hours" required>
              <div class="err" role="alert"></div>
            </div>
            <div class="field">
              <label for="uphone">Contact phone</label>
              <input id="uphone" name="contact_phone" type="tel" maxlength="30" placeholder="01711000008" value="<?= e($me['phone'] ?? '') ?>">
            </div>
          </div>

          <div class="field">
            <label for="uloc">Area / Address</label>
            <input id="uloc" name="location" type="text" minlength="3" maxlength="180" placeholder="e.g., Tilagarh Point, House 12, Sylhet" required>
            <div class="err" role="alert"></div>
          </div>

          <div class="field">
            <label for="udesc">Job details</label>
            <textarea id="udesc" name="description" minlength="6" required></textarea>
            <div class="err" role="alert"></div>
          </div>

          <button class="btn red" type="submit">Post urgent hire</button>
        </form>
      </details>
    <?php endif; ?>

    <?php if (empty($requests)): ?>
      <div class="card empty"><span aria-hidden="true">⚡</span>No matching urgent hire requests right now.</div>
    <?php else: ?>
      <?php foreach ($requests as $item): ?>
        <?php
        $isCritical = ($item['urgency'] === 'critical' && $item['status'] === 'open');
        $canManage  = ($me !== null) && ($me['role'] === 'admin' || (int)$me['id'] === (int)$item['user_id']);
        $offerCount = count($item['replies']);
        ?>
        <article class="card urgent-card <?php if ($isCritical) echo 'crit'; ?>">
          <div class="urgent-badge" aria-label="Budget ৳<?= number_format((float)$item['budget'], 0) ?>">
            <small><?= e($item['urgency']) ?></small>
            <span>৳<?= number_format((float)$item['budget'], 0) ?></span>
          </div>

          <div style="flex:1;min-width:0">
            <div class="row between wrapf" style="margin-bottom:6px">
              <div class="row wrapf" style="gap:8px">
                <h3><?= e($item['title']) ?></h3>
                <?php if ($isCritical): ?><span class="tag">URGENT</span><?php endif; ?>
                <span class="pill"><?= e($item['category']) ?></span>
                <span class="badge b-<?= e($item['status']) ?>"><?= e($item['status']) ?></span>
                <span class="pill reply-count"><?= $offerCount ?> <?= $offerCount === 1 ? 'offer' : 'offers' ?></span>
              </div>

              <?php if ($canManage): ?>
                <div class="row wrapf" style="gap:6px">
                  <?php if ($item['status'] === 'open'): ?>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_hired">
                      <input type="hidden" name="request_id" value="<?= (int)$item['id'] ?>">
                      <button class="btn tiny" type="submit">Mark Hired</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" onsubmit="return confirm('Delete this urgent hire request?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_urgent">
                    <input type="hidden" name="request_id" value="<?= (int)$item['id'] ?>">
                    <button class="btn ghost tiny" type="submit">Delete</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>

            <p class="muted sm">
              <?= e($item['location']) ?>
              &middot; Needed: <strong><?= e($item['needed_by']) ?></strong>
              <?php if (!empty($item['contact_phone'])): ?>
                &middot; Phone: <strong><?= e($item['contact_phone']) ?></strong>
              <?php endif; ?>
              &middot; By <?= e($item['author_name']) ?>
            </p>
            <p style="margin:8px 0"><?= e($item['description']) ?></p>

            <div class="reply-list">
              <?php foreach ($item['replies'] as $reply): ?>
                <div class="reply">
                  <b><?= e($reply['author_name']) ?></b>
                  <?php if (!empty($reply['offer_price'])): ?>
                    <span class="price">৳<?= number_format((float)$reply['offer_price'], 0) ?></span>
                  <?php endif; ?>
                  &mdash; <?= e($reply['message']) ?>
                </div>
              <?php endforeach; ?>
            </div>

            <?php if ($item['status'] === 'open'): ?>
              <form class="rform ajax-urgent-reply-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int)$item['id'] ?>">
                <div class="field field-quote">
                  <label for="q<?= (int)$item['id'] ?>" class="sm">Quote (৳)</label>
                  <input type="number" id="q<?= (int)$item['id'] ?>" name="offer_price" min="50" step="50" placeholder="<?= number_format((float)$item['budget'], 0) ?>">
                </div>
                <div class="field field-msg">
                  <label for="r<?= (int)$item['id'] ?>" class="sm">Your offer / ETA</label>
                  <input type="text" id="r<?= (int)$item['id'] ?>" name="message" maxlength="200" placeholder="I can arrive in 30 mins..." autocomplete="off">
                  <div class="err" role="alert"></div>
                </div>
                <button class="btn red" type="submit">Send Offer</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

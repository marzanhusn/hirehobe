<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/classes/Booking.php';
require_once __DIR__ . '/classes/Review.php';
require_once __DIR__ . '/classes/UrgentHire.php';

$user        = require_login();
$db          = Database::getConnection();
$userRepo    = new User($db);
$serviceRepo = new Service($db);
$bookingRepo = new Booking($db);
$reviewRepo  = new Review($db);
$urgentRepo  = new UrgentHire($db);

$userId  = (int)$user['id'];
$role    = $user['role'];
$isAdmin = ($role === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'booking_status') {
        $ok = $bookingRepo->updateStatus((int)($_POST['booking_id'] ?? 0), $_POST['status'] ?? '', $userId, $role);
        set_flash($ok ? 'Booking status updated.' : 'Unable to update booking status.', $ok ? 'success' : 'danger');
    } elseif ($action === 'submit_review' && $role === 'seeker') {
        $res = $reviewRepo->create((int)($_POST['booking_id'] ?? 0), $userId, (int)($_POST['rating'] ?? 0), trim($_POST['comment'] ?? ''));
        set_flash($res['ok'] ? 'Review published.' : ($res['error'] ?? 'Could not submit review.'), $res['ok'] ? 'success' : 'danger');
    } elseif ($action === 'delete_service') {
        if ($serviceRepo->delete((int)($_POST['service_id'] ?? 0), $userId, $isAdmin)) set_flash('Service removed.', 'success');
    } elseif ($action === 'hire_urgent') {
        if ($urgentRepo->markHired((int)($_POST['request_id'] ?? 0), $userId, $isAdmin)) set_flash('Urgent hire marked as hired.', 'success');
    } elseif ($action === 'delete_urgent') {
        if ($urgentRepo->delete((int)($_POST['request_id'] ?? 0), $userId, $isAdmin)) set_flash('Urgent hire request deleted.', 'success');
    }

    header('Location: dashboard.php');
    exit;
}

$bookings     = [];
$servicesList = [];
$urgentList   = [];
$reviewedIds  = [];
$earnings     = ['total_earned' => 0.0, 'completed_jobs' => 0];

if ($role === 'seeker') {
    $bookings    = $bookingRepo->forSeeker($userId);
    $reviewedIds = $reviewRepo->reviewedBookingIds($userId);
    $urgentList  = $urgentRepo->forUser($userId);
} elseif ($role === 'helper') {
    $bookings     = $bookingRepo->forHelper($userId);
    $servicesList = $serviceRepo->byHelper($userId);
    $earnings     = $bookingRepo->helperEarnings($userId);
} else {
    $bookings     = $bookingRepo->allBookings();
    $servicesList = $serviceRepo->search('', '', '', 1, 50)['items'];
    $urgentList   = $urgentRepo->listAll('', '', '');
}

$openUrgent   = $urgentRepo->countOpen();
$totalOffers  = $urgentRepo->countReplies();
$pageTitle    = 'Dashboard - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <section class="sec">
    <div class="row between wrapf" style="margin-bottom:18px">
      <div>
        <h2>Hello, <?= e($user['full_name']) ?></h2>
        <span class="muted sm">Role: <strong style="text-transform:capitalize"><?= e($role) ?></strong></span>
      </div>
      <div class="row wrapf">
        <?php if ($role === 'helper' || $role === 'admin'): ?>
          <a class="btn tiny" href="service_form.php">+ Post service</a>
        <?php endif; ?>
        <a class="btn ghost tiny" href="urgent_hire.php">Urgent hire board</a>
        <a class="btn ghost tiny" href="profile.php">Profile</a>
      </div>
    </div>

    <div class="stats">
      <?php if ($role === 'admin'): ?>
        <div class="card stat"><div class="ico">👥</div><div><div class="big"><?= $userRepo->countAll() ?></div><span class="muted sm">Total Users</span></div></div>
        <div class="card stat"><div class="ico">🛠️</div><div><div class="big"><?= $serviceRepo->countAll() ?></div><span class="muted sm">Services</span></div></div>
        <div class="card stat"><div class="ico r">⚡</div><div><div class="big"><?= $openUrgent ?></div><span class="muted sm">Open Urgent Hires</span></div></div>
        <div class="card stat"><div class="ico">💬</div><div><div class="big"><?= $totalOffers ?></div><span class="muted sm">Helper Offers</span></div></div>
      <?php elseif ($role === 'helper'): ?>
        <div class="card stat"><div class="ico">💰</div><div><div class="big">৳<?= number_format($earnings['total_earned'], 0) ?></div><span class="muted sm">Earned (<?= $earnings['completed_jobs'] ?> done)</span></div></div>
        <div class="card stat"><div class="ico">📅</div><div><div class="big"><?= count($bookings) ?></div><span class="muted sm">Bookings</span></div></div>
        <div class="card stat"><div class="ico">🛠️</div><div><div class="big"><?= count($servicesList) ?></div><span class="muted sm">My Services</span></div></div>
        <div class="card stat"><div class="ico r">⚡</div><div><div class="big"><?= $openUrgent ?></div><span class="muted sm">Open Urgent Hires</span></div></div>
      <?php else: ?>
        <div class="card stat"><div class="ico">📅</div><div><div class="big"><?= count($bookings) ?></div><span class="muted sm">My Bookings</span></div></div>
        <div class="card stat"><div class="ico">🛠️</div><div><div class="big"><?= $serviceRepo->countAll() ?></div><span class="muted sm">Catalog Services</span></div></div>
        <div class="card stat"><div class="ico r">⚡</div><div><div class="big"><?= count($urgentList) ?></div><span class="muted sm">My Urgent Hires</span></div></div>
        <div class="card stat"><div class="ico">💬</div><div><div class="big"><?= $totalOffers ?></div><span class="muted sm">Helper Offers</span></div></div>
      <?php endif; ?>
    </div>

    <?php if ($role === 'admin'): ?>
      <?php
      $bkLabels = []; $bkCounts = [];
      foreach ($bookingRepo->statusBreakdown() as $r) { $bkLabels[] = $r['status']; $bkCounts[] = (int)$r['total']; }
      $catLabels = []; $catCounts = [];
      foreach ($serviceRepo->categoryBreakdown() as $r) { $catLabels[] = $r['category']; $catCounts[] = (int)$r['total']; }
      $roleLabels = []; $roleCounts = [];
      foreach ($userRepo->roleBreakdown() as $r) { $roleLabels[] = $r['role']; $roleCounts[] = (int)$r['total']; }
      ?>
      <div class="grid" style="margin-bottom:24px">
        <div class="card" style="padding:20px"><h3 style="margin-bottom:12px">Bookings by status</h3><canvas id="bookingChart" height="180"></canvas></div>
        <div class="card" style="padding:20px"><h3 style="margin-bottom:12px">Services by category</h3><canvas id="categoryChart" height="180"></canvas></div>
        <div class="card" style="padding:20px"><h3 style="margin-bottom:12px">Users by role</h3><canvas id="userChart" height="180"></canvas></div>
      </div>
      <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
      <script>
        new Chart(document.getElementById('bookingChart'), {
          type: 'doughnut',
          data: { labels: <?= json_encode($bkLabels) ?>, datasets: [{ data: <?= json_encode($bkCounts) ?>, backgroundColor: ['#94a3b8', '#0f766e', '#10b981', '#f59e0b'] }] },
          options: { plugins: { legend: { position: 'bottom' } } }
        });
        new Chart(document.getElementById('categoryChart'), {
          type: 'bar',
          data: { labels: <?= json_encode($catLabels) ?>, datasets: [{ data: <?= json_encode($catCounts) ?>, backgroundColor: '#0f766e', borderRadius: 6 }] },
          options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
        new Chart(document.getElementById('userChart'), {
          type: 'bar',
          data: { labels: <?= json_encode($roleLabels) ?>, datasets: [{ data: <?= json_encode($roleCounts) ?>, backgroundColor: ['#0f766e', '#2dd4bf', '#115e59'], borderRadius: 6 }] },
          options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
      </script>
    <?php endif; ?>

    <h2 style="font-size:20px;margin-bottom:12px"><?php echo $isAdmin ? 'All bookings' : 'Your bookings'; ?></h2>
    <div class="card" style="margin-bottom:24px">
      <?php if (empty($bookings)): ?>
        <div class="empty"><span aria-hidden="true">📭</span><p style="margin-bottom:14px">No bookings yet.</p><a class="btn" href="index.php">Browse services</a></div>
      <?php else: ?>
        <div class="tbl">
          <table>
            <thead>
              <tr>
                <th>Service</th>
                <th><?php echo ($role === 'helper') ? 'Seeker' : ($isAdmin ? 'Seeker / Helper' : 'Helper'); ?></th>
                <th>Date &amp; Slot</th>
                <th>Price</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
                <?php $canManage = ($role === 'helper' || $isAdmin); $reviewed = !empty($reviewedIds[(int)$b['id']]); ?>
                <tr>
                  <td><?= e($b['service_title']) ?></td>
                  <td>
                    <?php if ($isAdmin): ?><?= e($b['seeker_name']) ?> &rarr; <?= e($b['helper_name']) ?>
                    <?php elseif ($role === 'helper'): ?><?= e($b['seeker_name']) ?>
                    <?php else: ?><?= e($b['helper_name']) ?><?php endif; ?>
                  </td>
                  <td><?= e($b['booking_date']) ?> &middot; <span class="muted sm"><?= e($b['time_slot']) ?></span></td>
                  <td>৳<?= number_format((float)$b['price'], 0) ?></td>
                  <td><span class="badge b-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                  <td>
                    <?php if ($canManage && $b['status'] === 'pending'): ?>
                      <form method="post" class="row" style="gap:6px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="booking_status">
                        <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <button class="btn tiny" name="status" value="confirmed" type="submit">Confirm</button>
                        <button class="btn red tiny" name="status" value="cancelled" type="submit">Decline</button>
                      </form>
                    <?php elseif ($canManage && $b['status'] === 'confirmed'): ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="booking_status">
                        <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <button class="btn tiny" name="status" value="completed" type="submit">Complete</button>
                      </form>
                    <?php elseif ($role === 'seeker' && $b['status'] === 'pending'): ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="booking_status">
                        <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <button class="btn ghost tiny" name="status" value="cancelled" type="submit">Cancel</button>
                      </form>
                    <?php elseif ($role === 'seeker' && $b['status'] === 'completed' && !$reviewed): ?>
                      <details>
                        <summary class="btn tiny" style="list-style:none">Rate helper</summary>
                        <form method="post" style="margin-top:8px;min-width:210px">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="submit_review">
                          <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                          <div class="field" style="margin-bottom:8px">
                            <select name="rating" aria-label="Star rating" required>
                              <option value="5">5 ★ — Excellent</option>
                              <option value="4">4 ★ — Good</option>
                              <option value="3">3 ★ — Fair</option>
                              <option value="2">2 ★ — Poor</option>
                              <option value="1">1 ★ — Very poor</option>
                            </select>
                          </div>
                          <div class="field" style="margin-bottom:8px"><input type="text" name="comment" maxlength="300" placeholder="Short comment"></div>
                          <button class="btn tiny" type="submit">Submit</button>
                        </form>
                      </details>
                    <?php elseif ($role === 'seeker' && $b['status'] === 'completed' && $reviewed): ?>
                      <span class="verified-chip">★ Reviewed</span>
                    <?php else: ?>
                      <span class="muted sm">&mdash;</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($role === 'helper' || $isAdmin): ?>
      <h2 style="font-size:20px;margin-bottom:12px"><?php echo $isAdmin ? 'Moderate services' : 'My services'; ?></h2>
      <div class="card" style="margin-bottom:24px">
        <?php if (empty($servicesList)): ?>
          <div class="empty"><span aria-hidden="true">🛠️</span><p style="margin-bottom:14px">No services listed yet.</p><a class="btn" href="service_form.php">Post a service</a></div>
        <?php else: ?>
          <div class="tbl">
            <table>
              <thead>
                <tr>
                  <th>Service</th>
                  <?php if ($isAdmin): ?><th>Helper</th><?php endif; ?>
                  <th>Category</th><th>Price</th><th>Status</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($servicesList as $s): ?>
                  <tr>
                    <td><a href="service_detail.php?id=<?= (int)$s['id'] ?>"><?= e($s['title']) ?></a></td>
                    <?php if ($isAdmin): ?><td><?= e($s['helper_name']) ?></td><?php endif; ?>
                    <td><?= e($s['category']) ?></td>
                    <td>৳<?= number_format((float)$s['price'], 0) ?></td>
                    <td><span class="badge status-badge b-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
                    <td class="row wrapf" style="gap:6px">
                      <button class="btn ghost tiny ajax-toggle-status" type="button" data-service-id="<?= (int)$s['id'] ?>">
                        <?php echo ($s['status'] === 'available') ? 'Set Busy' : 'Set Available'; ?>
                      </button>
                      <a class="btn ghost tiny" href="service_form.php?id=<?= (int)$s['id'] ?>">Edit</a>
                      <form method="post" onsubmit="return confirm('Delete this service?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_service">
                        <input type="hidden" name="service_id" value="<?= (int)$s['id'] ?>">
                        <button class="btn red tiny" type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($role === 'seeker'): ?>
      <details class="card" style="padding:18px;margin-bottom:20px">
        <summary style="font-weight:700;cursor:pointer;color:var(--danger)">+ Post an urgent hire request</summary>
        <form method="post" action="urgent_hire.php" style="margin-top:16px">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_urgent">

          <div class="form-grid">
            <div class="field">
              <label for="dashboard-urgent-category">Category</label>
              <select id="dashboard-urgent-category" name="category" required>
                <?php foreach (SERVICE_CATEGORIES as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="dashboard-urgent-urgency">Urgency level</label>
              <select id="dashboard-urgent-urgency" name="urgency">
                <option value="critical">Critical (ASAP)</option>
                <option value="high" selected>High (Today)</option>
                <option value="normal">Normal (Within 24h)</option>
              </select>
            </div>
          </div>

          <div class="form-grid">
            <div class="field">
              <label for="dashboard-urgent-title">Job title</label>
              <input id="dashboard-urgent-title" name="title" type="text" minlength="4" maxlength="150" required>
            </div>
            <div class="field">
              <label for="dashboard-urgent-budget">Budget (৳)</label>
              <input id="dashboard-urgent-budget" name="budget" type="number" min="100" step="50" value="500" required>
            </div>
          </div>

          <div class="form-grid">
            <div class="field">
              <label for="dashboard-urgent-needed-by">Needed by</label>
              <input id="dashboard-urgent-needed-by" name="needed_by" type="text" maxlength="60" value="Within 2 hours" required>
            </div>
            <div class="field">
              <label for="dashboard-urgent-phone">Contact phone</label>
              <input id="dashboard-urgent-phone" name="contact_phone" type="tel" maxlength="30" value="<?= e($user['phone'] ?? '') ?>">
            </div>
          </div>

          <div class="field">
            <label for="dashboard-urgent-location">Area / Address</label>
            <input id="dashboard-urgent-location" name="location" type="text" minlength="3" maxlength="180" required>
          </div>
          <div class="field">
            <label for="dashboard-urgent-description">Job details</label>
            <textarea id="dashboard-urgent-description" name="description" minlength="6" required></textarea>
          </div>

          <button class="btn red" type="submit">Post urgent hire</button>
        </form>
      </details>
    <?php endif; ?>

    <?php if ($role === 'seeker' || $isAdmin): ?>
      <h2 style="font-size:20px;margin-bottom:12px"><?php echo $isAdmin ? 'Moderate urgent hires' : 'My urgent hire requests'; ?></h2>
      <div class="card">
        <?php if (empty($urgentList)): ?>
          <div class="empty"><span aria-hidden="true">⚡</span><p style="margin-bottom:14px">No urgent hire requests posted yet.</p><a class="btn red" href="urgent_hire.php">Open urgent hire board</a></div>
        <?php else: ?>
          <div class="tbl">
            <table>
              <thead><tr><th>Category</th><th>Title</th><th>Budget</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($urgentList as $u): ?>
                  <tr>
                    <td><?= e($u['category']) ?></td>
                    <td><?= e($u['title']) ?></td>
                    <td>৳<?= number_format((float)$u['budget'], 0) ?></td>
                    <td><span class="badge b-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
                    <td class="row wrapf" style="gap:6px">
                      <?php if ($u['status'] === 'open'): ?>
                        <form method="post">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="hire_urgent">
                          <input type="hidden" name="request_id" value="<?= (int)$u['id'] ?>">
                          <button class="btn tiny" type="submit">Mark Hired</button>
                        </form>
                      <?php endif; ?>
                      <form method="post" onsubmit="return confirm('Delete this urgent hire request?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_urgent">
                        <input type="hidden" name="request_id" value="<?= (int)$u['id'] ?>">
                        <button class="btn red tiny" type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

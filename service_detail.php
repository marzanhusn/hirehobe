<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/classes/Booking.php';
require_once __DIR__ . '/classes/Review.php';

$db          = Database::getConnection();
$serviceRepo = new Service($db);
$bookingRepo = new Booking($db);
$reviewRepo  = new Review($db);

$serviceId = (int)($_GET['id'] ?? 0);
$service   = $serviceRepo->find($serviceId);
if ($service === null) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $user  = require_login();
    $date  = trim($_POST['booking_date'] ?? '');
    $slot  = trim($_POST['time_slot'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
        $error = 'Please choose today or a future date.';
    } elseif (!in_array($slot, BOOKING_SLOTS, true)) {
        $error = 'Please choose a valid time slot.';
    } else {
        $res = $bookingRepo->create($serviceId, (int)$user['id'], $date, $slot, $notes);
        if ($res['ok']) {
            set_flash('Booking request sent to ' . $service['helper_name'] . '.', 'success');
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'];
    }
}

$reviews      = $reviewRepo->forService($serviceId);
$hasCert      = !empty($service['certification_path']);
$isVerified   = !empty($service['helper_verified']) || $hasCert;
$selectedDate = $_POST['booking_date'] ?? date('Y-m-d');
$bookedToday  = $bookingRepo->getBookedSlots($serviceId, $selectedDate);
$me           = current_user();

$pageTitle = $service['title'] . ' - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <div class="card form-card">
    <div class="row between wrapf" style="margin-bottom:12px">
      <div class="row wrapf" style="gap:8px">
        <span class="pill"><?= e($service['category']) ?></span>
        <?php if ($hasCert): ?>
          <span class="verified-chip">✓ Verified Certificate</span>
        <?php elseif ($isVerified): ?>
          <span class="verified-chip">✓ Verified Helper</span>
        <?php endif; ?>
      </div>
      <span class="badge b-<?= e($service['status']) ?>"><?= e($service['status']) ?></span>
    </div>

    <h1 style="font-size:28px;margin-bottom:6px"><?= e($service['title']) ?></h1>
    <p class="muted sm" style="margin-bottom:12px">
      Helper: <strong><?= e($service['helper_name']) ?></strong> &middot; Area: <?= e($service['helper_area']) ?>
      <?php if ((int)$service['review_count'] > 0): ?>
        &middot; <span class="star" aria-hidden="true">★</span> <?= number_format((float)$service['avg_rating'], 1) ?> (<?= (int)$service['review_count'] ?> reviews)
      <?php endif; ?>
    </p>
    <p style="margin-bottom:18px"><?= e($service['description']) ?></p>

    <div class="row between" style="padding:14px;background:var(--bg);border-radius:12px;margin-bottom:20px">
      <span>Service fee</span>
      <span class="price" style="font-size:16px">৳<?= number_format((float)$service['price'], 0) ?></span>
    </div>

    <?php if ($hasCert): ?>
      <p class="sm" style="margin-bottom:18px">
        Skill Certification: <a href="<?= e($service['certification_path']) ?>" target="_blank" rel="noopener">View uploaded certificate</a>
      </p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert-box alert-danger" style="margin-bottom:16px" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($service['status'] === 'busy'): ?>
      <div class="alert-box" role="status">This helper is currently busy and cannot accept new bookings right now.</div>
    <?php elseif ($me === null): ?>
      <a class="btn block" href="login.php">Log in to book this service</a>
    <?php elseif ((int)$service['helper_id'] === (int)$me['id']): ?>
      <div class="alert-box" role="status">This is your own listing. <a href="service_form.php?id=<?= (int)$service['id'] ?>">Edit service</a>.</div>
    <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" id="booking_service_id" value="<?= (int)$service['id'] ?>">

        <div class="form-grid">
          <div class="field">
            <label for="booking_date">Booking date</label>
            <input type="date" id="booking_date" name="booking_date" min="<?= date('Y-m-d') ?>" value="<?= e($selectedDate) ?>" required>
          </div>
          <div class="field">
            <label for="time_slot">Time slot</label>
            <select id="time_slot" name="time_slot" required>
              <?php foreach (BOOKING_SLOTS as $slot): ?>
                <?php $taken = in_array($slot, $bookedToday, true); ?>
                <option value="<?= e($slot) ?>" <?php if ($taken) echo 'disabled'; ?>>
                  <?= e($slot) ?><?php if ($taken) echo ' (Booked)'; ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="slot-hint" id="slot-status" aria-live="polite"></div>
          </div>
        </div>

        <div class="field">
          <label for="notes">Address or job note (optional)</label>
          <input type="text" id="notes" name="notes" maxlength="200" placeholder="e.g., Flat 2A, Road 4, Tilagarh" value="<?= e($_POST['notes'] ?? '') ?>">
        </div>

        <button class="btn block" type="submit">Book now</button>
      </form>
    <?php endif; ?>

    <hr style="border:0;border-top:1px solid var(--line);margin:28px 0 20px">
    <h2 style="font-size:20px;margin-bottom:12px">Community reviews (<?= count($reviews) ?>)</h2>
    <?php if (empty($reviews)): ?>
      <p class="muted sm">No reviews yet. Reviews appear once a completed booking is rated.</p>
    <?php else: ?>
      <?php foreach ($reviews as $rv): ?>
        <?php $stars = (int)$rv['rating']; ?>
        <div class="review-item">
          <div class="row between" style="margin-bottom:4px">
            <strong><?= e($rv['seeker_name']) ?> <span class="muted sm" style="font-weight:400">&middot; <?= e($rv['seeker_area']) ?></span></strong>
            <span class="star" aria-label="<?= $stars ?> out of 5 stars"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?></span>
          </div>
          <?php if (!empty($rv['comment'])): ?>
            <p class="sm"><?= e($rv['comment']) ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

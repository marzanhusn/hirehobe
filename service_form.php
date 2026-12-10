<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/Service.php';

$user = require_login();
if (!in_array($user['role'], ['helper', 'admin'], true)) {
    set_flash('Only helpers can post services.', 'danger');
    header('Location: dashboard.php');
    exit;
}

$isAdmin     = ($user['role'] === 'admin');
$serviceRepo = new Service(Database::getConnection());
$serviceId   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$service     = null;

if ($serviceId > 0) {
    $service = $serviceRepo->find($serviceId);
    if ($service === null || (!$isAdmin && (int) $service['helper_id'] !== (int) $user['id'])) {
        http_response_code(404);
        require_once __DIR__ . '/404.php';
        exit;
    }
}

$form = [
    'title'       => (string) ($service['title'] ?? ''),
    'category'    => (string) ($service['category'] ?? SERVICE_CATEGORIES[0]),
    'description' => (string) ($service['description'] ?? ''),
    'price'       => (string) ($service['price'] ?? ''),
    'status'      => (string) ($service['status'] ?? 'available'),
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $key => $_) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (mb_strlen($form['title']) < 4 || mb_strlen($form['title']) > 150) {
        $error = 'Title must be 4 to 150 characters.';
    } elseif (!in_array($form['category'], SERVICE_CATEGORIES, true)) {
        $error = 'Please choose a valid category.';
    } elseif (mb_strlen($form['description']) < 10 || mb_strlen($form['description']) > 1000) {
        $error = 'Description must be 10 to 1000 characters.';
    } elseif (!is_numeric($form['price']) || (float) $form['price'] <= 0 || (float) $form['price'] > 1000000) {
        $error = 'Enter a price greater than 0.';
    } elseif (!in_array($form['status'], ['available', 'busy'], true)) {
        $error = 'Invalid status.';
    }

    $certPath = null;
    if ($error === '' && !empty($_FILES['certification']['name'])) {
        $upload = store_uploaded_file(
            $_FILES['certification'],
            ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
            UPLOAD_CERT_DIR,
            UPLOAD_CERT_URL,
            'cert_' . (int) $user['id']
        );
        if ($upload['ok']) {
            $certPath = $upload['path'];
        } else {
            $error = $upload['error'] ?? 'Certificate upload failed.';
        }
    }

    if ($error === '') {
        $price = round((float) $form['price'], 2);
        if ($service !== null) {
            $serviceRepo->update(
                $serviceId,
                (int) $service['helper_id'],
                $form['title'],
                $form['category'],
                $form['description'],
                $price,
                $form['status'],
                $certPath
            );
            set_flash('Service updated.', 'success');
        } else {
            $serviceRepo->create(
                (int) $user['id'],
                $form['title'],
                $form['category'],
                $form['description'],
                $price,
                $form['status'],
                $certPath
            );
            set_flash('Service posted.', 'success');
        }
        header('Location: dashboard.php');
        exit;
    }
}

$pageTitle = ($service ? 'Edit service' : 'Post a service') . ' - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap">
  <div class="card form-card">
    <h1 style="font-size:26px;margin-bottom:16px"><?= $service ? 'Edit service' : 'Post a service' ?></h1>

    <?php if ($error !== ''): ?>
      <div class="alert-box alert-danger" style="margin-bottom:16px" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" data-validate novalidate>
      <?= csrf_field() ?>
      <?php if ($service): ?>
        <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
      <?php endif; ?>

      <div class="field">
        <label for="title">Service title</label>
        <input id="title" name="title" type="text" minlength="4" maxlength="150" value="<?= e($form['title']) ?>" required>
        <div class="err" role="alert"></div>
      </div>

      <div class="form-grid">
        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category" required>
            <?php foreach (SERVICE_CATEGORIES as $cat): ?>
              <option value="<?= e($cat) ?>" <?php if ($form['category'] === $cat) echo 'selected'; ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="price">Price (৳)</label>
          <input id="price" name="price" type="number" min="1" step="1" value="<?= e($form['price']) ?>" required>
          <div class="err" role="alert"></div>
        </div>
      </div>

      <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" minlength="10" maxlength="1000" required><?= e($form['description']) ?></textarea>
        <div class="err" role="alert"></div>
      </div>

      <div class="form-grid">
        <div class="field">
          <label for="status">Availability</label>
          <select id="status" name="status">
            <option value="available" <?php if ($form['status'] === 'available') echo 'selected'; ?>>Available</option>
            <option value="busy" <?php if ($form['status'] === 'busy') echo 'selected'; ?>>Busy</option>
          </select>
        </div>
        <div class="field">
          <label for="certification">Skill certificate (optional, JPG/PNG/PDF, max 2 MB)</label>
          <input id="certification" name="certification" type="file" accept=".jpg,.jpeg,.png,.pdf">
        </div>
      </div>

      <button class="btn block" type="submit"><?= $service ? 'Save changes' : 'Post service' ?></button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

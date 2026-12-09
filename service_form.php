<?php
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/classes/Service.php';

$user = require_login();
if (!in_array($user['role'], ['helper', 'admin'])) { header('Location: dashboard.php'); exit; }

$db = Database::getConnection(); $serviceRepo = new Service($db);
$id = (int)($_GET['id'] ?? 0);
$service = $id ? $serviceRepo->find($id) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title']); $desc = trim($_POST['description']);
    $price = (float)$_POST['price']; $cat = $_POST['category']; $status = $_POST['status'] ?? 'available';
    
    if ($id) {
        $serviceRepo->update($id, $title, $desc, $price, $cat, $status);
        set_flash('Service updated.', 'success');
    } else {
        $serviceRepo->create((int)$user['id'], $title, $desc, $price, $cat);
        set_flash('Service created.', 'success');
    }
    header('Location: dashboard.php'); exit;
}
$pageTitle = ($id ? 'Edit' : 'New') . ' Service - HireHobe';
require_once __DIR__ . '/includes/header.php';
?>
<div class="wrap"><div class="card form-card">
    <h1 style="font-size:26px;margin-bottom:20px"><?= $id ? 'Edit' : 'Post a' ?> Service</h1>
    <form method="post" data-validate>
        <?= csrf_field() ?>
        <div class="field"><label>Title</label><input name="title" value="<?= e($service['title'] ?? '') ?>" required><div class="err"></div></div>
        <div class="field"><label>Description</label><textarea name="description" required><?= e($service['description'] ?? '') ?></textarea><div class="err"></div></div>
        <div class="form-grid">
            <div class="field"><label>Price (৳)</label><input name="price" type="number" step="0.01" value="<?= e($service['price'] ?? '') ?>" required><div class="err"></div></div>
            <div class="field"><label>Category</label>
                <select name="category"><?php foreach (SERVICE_CATEGORIES as $c): ?><option value="<?= $c ?>" <?= ($service['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select>
            </div>
        </div>
        <?php if ($id): ?>
            <div class="field"><label>Status</label><select name="status"><option value="available" <?= $service['status'] === 'available' ? 'selected' : '' ?>>Available</option><option value="busy" <?= $service['status'] === 'busy' ? 'selected' : '' ?>>Busy</option></select></div>
        <?php endif; ?>
        <button class="btn block"><?= $id ? 'Update' : 'Create' ?> Service</button>
    </form>
</div></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

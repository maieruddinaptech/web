<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Manage Orders | Croulex Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    requireCsrf();
    $oid = (int)$_POST['order_id'];
    $status = clean($_POST['status'] ?? '');
    $allowed = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        $tracking = clean($_POST['tracking_number'] ?? '');
        db()->prepare("UPDATE orders SET status = ?, tracking_number = ? WHERE id = ?")->execute([$status, $tracking ?: null, $oid]);
        setFlash('success', 'Order status updated.');
        logActivity('order_status_updated', "Order #$oid → $status", currentUserId());
    }
    redirect(APP_URL . '/admin/orders.php');
}

$orders = db()->query("
    SELECT o.*, u.first_name, u.last_name, u.email
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 100
")->fetchAll();

require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="section-title text-start mb-0">Orders</h1>
            <a href="<?= APP_URL ?>/admin/index.php" class="btn btn-outline-gold">Dashboard</a>
        </div>
        <div class="glass-card">
            <div class="table-responsive">
                <table class="table table-luxury">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong class="text-gold"><?= e($o['order_number']) ?></strong></td>
                            <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?><br><small class="text-secondary"><?= e($o['email']) ?></small></td>
                            <td><?= formatMoney((float)$o['total_amount']) ?></td>
                            <td><span class="badge-status badge-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                            <td>
                                <form method="POST" class="d-flex gap-1 align-items-center">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:auto;">
                                        <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $s): ?>
                                            <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="tracking_number" class="form-control form-control-sm" placeholder="Tracking" value="<?= e($o['tracking_number'] ?? '') ?>" style="width:120px;">
                                    <button type="submit" name="update_status" class="btn btn-gold btn-sm">Save</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php require_once INCLUDES_PATH . '/footer.php'; ?>

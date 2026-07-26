<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$pageTitle = 'Manage Products | Croulex Admin';

// Delete
if (isset($_GET['delete']) && verifyCsrf($_GET['csrf'] ?? '')) {
    $id = (int)$_GET['delete'];
    db()->prepare("UPDATE products SET is_active = 0 WHERE id = ?")->execute([$id]);
    setFlash('success', 'Product deactivated.');
    redirect(APP_URL . '/admin/products.php');
}

$products = db()->query("
    SELECT p.*, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.created_at DESC
")->fetchAll();

require_once INCLUDES_PATH . '/header.php';
?>
<section class="section-padding">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="section-title text-start mb-0">Products</h1>
            <a href="<?= APP_URL ?>/admin/index.php" class="btn btn-outline-gold">Dashboard</a>
        </div>
        <div class="glass-card">
            <div class="table-responsive">
                <table class="table table-luxury">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>SKU</th>
                            <th>Collection</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?= (int)$p['id'] ?></td>
                            <td><?= e($p['name']) ?></td>
                            <td><?= e($p['sku']) ?></td>
                            <td><?= e($p['collection']) ?></td>
                            <td class="text-gold"><?= formatMoney((float)$p['price']) ?></td>
                            <td><?= (int)$p['stock_quantity'] ?></td>
                            <td><?= $p['is_active'] ? '<span class="text-success">Active</span>' : '<span class="text-danger">Inactive</span>' ?></td>
                            <td>
                                <a href="?delete=<?= (int)$p['id'] ?>&csrf=<?= e($_SESSION[CSRF_TOKEN_NAME]) ?>" 
                                   class="text-danger" onclick="return confirm('Deactivate this product?')">Deactivate</a>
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

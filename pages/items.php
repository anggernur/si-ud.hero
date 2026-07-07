<?php
require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'kasir', 'owner']); // Admin, kasir, and owner
$conn = get_db_connection();

$action = $_GET['action'] ?? 'list';
$item_id = $_GET['id'] ?? null;

// Handle delete
if ($action == 'delete' && $item_id) {
    $item_id = (int) $item_id;

    $usage = $conn->query("
        SELECT
            (SELECT COUNT(*) FROM purchase_details WHERE item_id = $item_id) AS purchase_count,
            (SELECT COUNT(*) FROM sale_details WHERE item_id = $item_id) AS sale_count
    ")->fetch_assoc();

    if (($usage['purchase_count'] ?? 0) > 0 || ($usage['sale_count'] ?? 0) > 0) {
        redirect(APP_URL . '/pages/items.php', 'Item tidak bisa dihapus karena masih dipakai pada transaksi', 'danger');
    }

    $conn->query("DELETE FROM items WHERE id = $item_id");
    redirect(APP_URL . '/pages/items.php', 'Item berhasil dihapus');
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';
    $name = $_POST['name'] ?? '';
    $category_id = $_POST['category_id'] ?? null;
    $purchase_price = $_POST['purchase_price'] ?? 0;
    $selling_price = $_POST['selling_price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;

    if ($action == 'edit' && $item_id) {
        $conn->query("UPDATE items SET code='$code', name='$name', category_id=$category_id, 
                      purchase_price=$purchase_price, selling_price=$selling_price, stock=$stock 
                      WHERE id=$item_id");
        $msg = 'Item berhasil diperbarui';
    } else {
        $conn->query("INSERT INTO items (code, name, category_id, purchase_price, selling_price, stock) 
                      VALUES ('$code', '$name', $category_id, $purchase_price, $selling_price, $stock)");
        $msg = 'Item berhasil ditambahkan';
    }
    redirect(APP_URL . '/pages/items.php', $msg);
}

// Get categories
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

if ($action == 'edit' && $item_id) {
    $item = $conn->query("SELECT * FROM items WHERE id=$item_id")->fetch_assoc();
?>

<div class="card">
    <div class="card-header">
        <h5>Edit Item</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Kode Item</label>
                        <input type="text" name="code" class="form-control" value="<?php echo htmlspecialchars($item['code']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Item</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($item['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="category_id" class="form-control">
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            $categories = $conn->query("SELECT * FROM categories ORDER BY name");
                            while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($item['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Harga Beli</label>
                        <input type="number" name="purchase_price" class="form-control" step="0.01" value="<?php echo $item['purchase_price']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga Jual</label>
                        <input type="number" name="selling_price" class="form-control" step="0.01" value="<?php echo $item['selling_price']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stock" class="form-control" value="<?php echo $item['stock']; ?>" required>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="<?php echo APP_URL; ?>/pages/items.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } elseif ($action == 'create') { ?>

<div class="card">
    <div class="card-header">
        <h5>Tambah Item Baru</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Kode Item</label>
                        <input type="text" name="code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Item</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="category_id" class="form-control">
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            $categories = $conn->query("SELECT * FROM categories ORDER BY name");
                            while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Harga Beli</label>
                        <input type="number" name="purchase_price" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga Jual</label>
                        <input type="number" name="selling_price" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" name="stock" class="form-control" value="0" required>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Item</button>
                <a href="<?php echo APP_URL; ?>/pages/items.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } else { ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Data Barang</h5>
        <a href="<?php echo APP_URL; ?>/pages/items.php?action=create" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Item
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Item</th>
                        <th>Kategori</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $items = $conn->query("
                        SELECT i.*, c.name as category_name 
                        FROM items i 
                        LEFT JOIN categories c ON i.category_id = c.id 
                        ORDER BY i.name
                    ");
                    
                    if ($items->num_rows > 0):
                        while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['code']); ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['category_name'] ?? '-'); ?></td>
                            <td>Rp <?php echo number_format($item['purchase_price'], 0); ?></td>
                            <td>Rp <?php echo number_format($item['selling_price'], 0); ?></td>
                            <td>
                                <span class="badge <?php echo ($item['stock'] > 0) ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $item['stock']; ?> unit
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo APP_URL; ?>/pages/items.php?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="<?php echo APP_URL; ?>/pages/items.php?action=delete&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Tidak ada data item</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php } ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

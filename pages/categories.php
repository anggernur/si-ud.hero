<?php
require_once __DIR__ . '/../includes/header.php';
require_role('admin'); // Admin only
$conn = get_db_connection();

$action = $_GET['action'] ?? 'list';
$category_id = $_GET['id'] ?? null;

// Handle delete
if ($action == 'delete' && $category_id) {
    // Check if category has items
    $count = $conn->query("SELECT COUNT(*) as count FROM items WHERE category_id = $category_id")->fetch_assoc()['count'];
    if ($count > 0) {
        redirect(APP_URL . '/pages/categories.php', 'Kategori tidak dapat dihapus karena masih digunakan', 'danger');
    }
    $conn->query("DELETE FROM categories WHERE id = $category_id");
    redirect(APP_URL . '/pages/categories.php', 'Kategori berhasil dihapus');
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';

    if (empty($name)) {
        redirect(APP_URL . '/pages/categories.php?action=' . $action . ($action == 'edit' ? "&id=$category_id" : ''), 'Nama kategori tidak boleh kosong', 'danger');
    }

    if ($action == 'edit' && $category_id) {
        $conn->query("UPDATE categories SET name='$name' WHERE id=$category_id");
        $msg = 'Kategori berhasil diperbarui';
    } else {
        $conn->query("INSERT INTO categories (name) VALUES ('$name')");
        $msg = 'Kategori berhasil ditambahkan';
    }
    redirect(APP_URL . '/pages/categories.php', $msg);
}

if ($action == 'edit' && $category_id) {
    $category = $conn->query("SELECT * FROM categories WHERE id=$category_id")->fetch_assoc();
?>

<div class="card">
    <div class="card-header">
        <h5>Edit Kategori</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Kategori</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($category['name']); ?>" required>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="<?php echo APP_URL; ?>/pages/categories.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } elseif ($action == 'create') { ?>

<div class="card">
    <div class="card-header">
        <h5>Tambah Kategori Baru</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Kategori</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Kategori</button>
                <a href="<?php echo APP_URL; ?>/pages/categories.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } else { ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Data Kategori</h5>
        <a href="<?php echo APP_URL; ?>/pages/categories.php?action=create" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Kategori
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Jumlah Item</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $categories = $conn->query("
                        SELECT c.*, COUNT(i.id) as item_count 
                        FROM categories c 
                        LEFT JOIN items i ON c.id = i.category_id 
                        GROUP BY c.id, c.name 
                        ORDER BY c.name
                    ");
                    
                    if ($categories->num_rows > 0):
                        while ($category = $categories->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo $category['item_count']; ?> item</span>
                            </td>
                            <td>
                                <a href="<?php echo APP_URL; ?>/pages/categories.php?action=edit&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="<?php echo APP_URL; ?>/pages/categories.php?action=delete&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin?')" <?php echo ($category['item_count'] > 0) ? 'disabled' : ''; ?>>Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">Tidak ada data kategori</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php } ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

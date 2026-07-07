<?php
require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'kasir']); // Admin & Kasir only
$conn = get_db_connection();

$action = $_GET['action'] ?? 'list';
$customer_id = $_GET['id'] ?? null;

// Handle delete
if ($action == 'delete' && $customer_id) {
    $conn->query("DELETE FROM customers WHERE id = $customer_id");
    redirect(APP_URL . '/pages/customers.php', 'Customer berhasil dihapus');
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $address = $_POST['address'] ?? '';

    if (empty($name)) {
        redirect(APP_URL . '/pages/customers.php?action=' . $action . ($action == 'edit' ? "&id=$customer_id" : ''), 'Nama customer tidak boleh kosong', 'danger');
    }

    if ($action == 'edit' && $customer_id) {
        $conn->query("UPDATE customers SET name='$name', contact='$contact', address='$address' WHERE id=$customer_id");
        $msg = 'Customer berhasil diperbarui';
    } else {
        $conn->query("INSERT INTO customers (name, contact, address) VALUES ('$name', '$contact', '$address')");
        $msg = 'Customer berhasil ditambahkan';
    }
    redirect(APP_URL . '/pages/customers.php', $msg);
}

if ($action == 'edit' && $customer_id) {
    $customer = $conn->query("SELECT * FROM customers WHERE id=$customer_id")->fetch_assoc();
?>

<div class="card">
    <div class="card-header">
        <h5>Edit Customer</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Customer</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor Kontak</label>
                <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($customer['contact'] ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="<?php echo APP_URL; ?>/pages/customers.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } elseif ($action == 'create') { ?>

<div class="card">
    <div class="card-header">
        <h5>Tambah Customer Baru</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Customer</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor Kontak</label>
                <input type="text" name="contact" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="address" class="form-control" rows="3"></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Customer</button>
                <a href="<?php echo APP_URL; ?>/pages/customers.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } else { ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Data Customer</h5>
        <a href="<?php echo APP_URL; ?>/pages/customers.php?action=create" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Customer
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $customers = $conn->query("SELECT * FROM customers ORDER BY name");
                    
                    if ($customers->num_rows > 0):
                        $no = 1;
                        while ($customer = $customers->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td><?php echo htmlspecialchars($customer['contact'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($customer['address'] ?? '-'); ?></td>
                            <td>
                                <a href="<?php echo APP_URL; ?>/pages/customers.php?action=edit&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="<?php echo APP_URL; ?>/pages/customers.php?action=delete&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Tidak ada data customer</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php } ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

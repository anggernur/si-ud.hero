<?php
require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'owner']); // Admin & Owner only
$conn = get_db_connection();

$action = $_GET['action'] ?? 'list';
$employee_id = $_GET['id'] ?? null;

// Handle delete
if ($action == 'delete' && $employee_id) {
    $conn->query("DELETE FROM employees WHERE id = $employee_id");
    redirect(APP_URL . '/pages/employees.php', 'Karyawan berhasil dihapus');
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $address = $_POST['address'] ?? '';

    if (empty($name)) {
        redirect(APP_URL . '/pages/employees.php?action=' . $action . ($action == 'edit' ? "&id=$employee_id" : ''), 'Nama karyawan tidak boleh kosong', 'danger');
    }

    if ($action == 'edit' && $employee_id) {
        $conn->query("UPDATE employees SET name='$name', contact='$contact', address='$address' WHERE id=$employee_id");
        $msg = 'Karyawan berhasil diperbarui';
    } else {
        $conn->query("INSERT INTO employees (name, contact, address) VALUES ('$name', '$contact', '$address')");
        $msg = 'Karyawan berhasil ditambahkan';
    }
    redirect(APP_URL . '/pages/employees.php', $msg);
}

if ($action == 'edit' && $employee_id) {
    $employee = $conn->query("SELECT * FROM employees WHERE id=$employee_id")->fetch_assoc();
?>

<div class="card">
    <div class="card-header">
        <h5>Edit Karyawan</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Karyawan</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($employee['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor Kontak</label>
                <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($employee['contact'] ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($employee['address'] ?? ''); ?></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="<?php echo APP_URL; ?>/pages/employees.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } elseif ($action == 'create') { ?>

<div class="card">
    <div class="card-header">
        <h5>Tambah Karyawan Baru</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Karyawan</label>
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
                <button type="submit" class="btn btn-primary">Simpan Karyawan</button>
                <a href="<?php echo APP_URL; ?>/pages/employees.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } else { ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Data Karyawan</h5>
        <a href="<?php echo APP_URL; ?>/pages/employees.php?action=create" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Karyawan
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kontak</th>
                        <th>Alamat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $employees = $conn->query("SELECT * FROM employees ORDER BY name");
                    
                    if ($employees->num_rows > 0):
                        while ($employee = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($employee['name']); ?></td>
                            <td><?php echo htmlspecialchars($employee['contact'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($employee['address'] ?? '-'); ?></td>
                            <td>
                                <a href="<?php echo APP_URL; ?>/pages/employees.php?action=edit&id=<?php echo $employee['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="<?php echo APP_URL; ?>/pages/employees.php?action=delete&id=<?php echo $employee['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">Tidak ada data karyawan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php } ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

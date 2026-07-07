<?php
require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'owner']); // Admin & Owner only
$conn = get_db_connection();

$action = $_GET['action'] ?? 'list';
$purchase_id = $_GET['id'] ?? null;

// Handle delete
if ($action == 'delete' && $purchase_id) {
    // Rollback stock changes
    $details = $conn->query("SELECT * FROM purchase_details WHERE purchase_id = $purchase_id");
    while ($detail = $details->fetch_assoc()) {
        $conn->query("UPDATE items SET stock = stock - {$detail['quantity']} WHERE id = {$detail['item_id']}");
    }
    
    $conn->query("DELETE FROM purchase_details WHERE purchase_id = $purchase_id");
    $conn->query("DELETE FROM purchases WHERE id = $purchase_id");
    redirect(APP_URL . '/pages/purchases.php', 'Pembelian berhasil dihapus');
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');
    $supplier_id = $_POST['supplier_id'] ?? null;
    $items = $_POST['items'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    $prices = $_POST['prices'] ?? [];
    
    if (empty($items) || empty($items[0])) {
        redirect(APP_URL . '/pages/purchases.php?action=' . $action . ($action == 'edit' ? "&id=$purchase_id" : ''), 'Tambahkan minimal satu item', 'danger');
    }

    // Calculate total
    $total = 0;
    for ($i = 0; $i < count($items); $i++) {
        if (!empty($items[$i])) {
            $total += $quantities[$i] * $prices[$i];
        }
    }

    if ($action == 'edit' && $purchase_id) {
        // Rollback old stock
        $old_details = $conn->query("SELECT * FROM purchase_details WHERE purchase_id = $purchase_id");
        while ($detail = $old_details->fetch_assoc()) {
            $conn->query("UPDATE items SET stock = stock - {$detail['quantity']} WHERE id = {$detail['item_id']}");
        }
        $conn->query("DELETE FROM purchase_details WHERE purchase_id = $purchase_id");
        
        $conn->query("UPDATE purchases SET purchase_date='$purchase_date', supplier_id=$supplier_id, total_amount=$total WHERE id=$purchase_id");
    } else {
        $conn->query("INSERT INTO purchases (purchase_date, supplier_id, total_amount) VALUES ('$purchase_date', $supplier_id, $total)");
        $purchase_id = $conn->insert_id;
    }

    // Add/update details and stock
    for ($i = 0; $i < count($items); $i++) {
        if (!empty($items[$i])) {
            $item_id = $items[$i];
            $qty = $quantities[$i];
            $price = $prices[$i];
            $subtotal = $qty * $price;
            
            $conn->query("INSERT INTO purchase_details (purchase_id, item_id, quantity, price, subtotal) 
                          VALUES ($purchase_id, $item_id, $qty, $price, $subtotal)");
            $conn->query("UPDATE items SET stock = stock + $qty WHERE id = $item_id");
        }
    }

    redirect(APP_URL . '/pages/purchases.php', 'Pembelian berhasil disimpan');
}

// Get suppliers
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY name");

if ($action == 'detail' && $purchase_id) {
    $purchase = $conn->query("SELECT p.*, s.name as supplier_name, s.address as supplier_address FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id WHERE p.id=$purchase_id")->fetch_assoc();
    $purchase_details = $conn->query("SELECT pd.*, i.name as item_name, i.code FROM purchase_details pd JOIN items i ON pd.item_id = i.id WHERE pd.purchase_id=$purchase_id ORDER BY pd.id");
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Detail Pembelian #<?php echo $purchase['id']; ?></h5>
        <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="btn btn-sm btn-secondary">Kembali</a>
    </div>
    <div class="card-body">
        <div class="row mb-4 g-3 align-items-stretch">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 bg-light">
                    <p class="mb-1 fw-bold">Tanggal</p>
                    <p class="mb-0"><?php echo date('d/m/Y', strtotime($purchase['purchase_date'])); ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 bg-light">
                    <p class="mb-1 fw-bold">Supplier</p>
                    <p class="mb-0"><?php echo htmlspecialchars($purchase['supplier_name'] ?? '-'); ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 bg-light">
                    <p class="mb-1 fw-bold">Alamat</p>
                    <p class="mb-0"><?php echo htmlspecialchars($purchase['supplier_address'] ?? '-'); ?></p>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Item</th>
                        <th>Nama Item</th>
                        <th>Qty</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($purchase_details->num_rows > 0): $no = 1; while ($detail = $purchase_details->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($detail['code'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($detail['item_name'] ?? '-'); ?></td>
                        <td><?php echo $detail['quantity']; ?></td>
                        <td>Rp <?php echo number_format($detail['price'], 0); ?></td>
                        <td>Rp <?php echo number_format($detail['subtotal'], 0); ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">Tidak ada detail item</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end mt-3">
            <div class="border rounded px-4 py-3 bg-light">
                <h5 class="mb-0">Total: Rp <?php echo number_format($purchase['total_amount'], 0); ?></h5>
            </div>
        </div>
    </div>
</div>

<?php } elseif ($action == 'edit' && $purchase_id) {
    $purchase = $conn->query("SELECT * FROM purchases WHERE id=$purchase_id")->fetch_assoc();
    $purchase_details = $conn->query("SELECT pd.*, i.name, i.code FROM purchase_details pd JOIN items i ON pd.item_id = i.id WHERE pd.purchase_id=$purchase_id");
?>

<div class="card">
    <div class="card-header">
        <h5>Edit Pembelian</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Tanggal Pembelian</label>
                    <input type="date" name="purchase_date" class="form-control" value="<?php echo $purchase['purchase_date']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-control" required>
                        <option value="">-- Pilih Supplier --</option>
                        <?php 
                        $suppliers = $conn->query("SELECT * FROM suppliers ORDER BY name");
                        while ($sup = $suppliers->fetch_assoc()): ?>
                        <option value="<?php echo $sup['id']; ?>" <?php echo ($purchase['supplier_id'] == $sup['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sup['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <h6>Detail Barang</h6>
            <div id="items-container">
                <?php 
                $detail_index = 0;
                while ($detail = $purchase_details->fetch_assoc()):
                    $detail_index++;
                ?>
                <div class="row mb-3 item-row">
                    <div class="col-md-3">
                        <select name="items[]" class="form-control item-select" required>
                            <option value="">-- Pilih Item --</option>
                            <?php 
                            $items_list = $conn->query("SELECT id, code, name, purchase_price FROM items ORDER BY name");
                            while ($item = $items_list->fetch_assoc()): ?>
                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['purchase_price']; ?>" <?php echo ($detail['item_id'] == $item['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($item['code'] . ' - ' . $item['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="quantities[]" class="form-control qty" placeholder="Qty" value="<?php echo $detail['quantity']; ?>" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="prices[]" class="form-control price" placeholder="Harga" step="0.01" value="<?php echo $detail['price']; ?>" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control subtotal" placeholder="Nominal" readonly style="background-color: #f0f0f0;">
                        <input type="hidden" name="subtotals[]" class="subtotal-raw">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-sm remove-item">Hapus</button>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <button type="button" class="btn btn-sm btn-secondary mb-3" id="add-item">+ Tambah Item</button>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Pembelian</button>
                <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } elseif ($action == 'create') { ?>

<div class="card">
    <div class="card-header">
        <h5>Tambah Pembelian Baru</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Tanggal Pembelian</label>
                    <input type="date" name="purchase_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-control" required>
                        <option value="">-- Pilih Supplier --</option>
                        <?php 
                        $suppliers = $conn->query("SELECT * FROM suppliers ORDER BY name");
                        while ($sup = $suppliers->fetch_assoc()): ?>
                        <option value="<?php echo $sup['id']; ?>">
                            <?php echo htmlspecialchars($sup['name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <h6>Detail Barang</h6>
            <div id="items-container">
                <div class="row mb-3 item-row">
                    <div class="col-md-3">
                        <select name="items[]" class="form-control item-select" required>
                            <option value="">-- Pilih Item --</option>
                            <?php 
                            $items = $conn->query("SELECT id, code, name, purchase_price FROM items ORDER BY name");
                            while ($item = $items->fetch_assoc()): ?>
                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['purchase_price']; ?>">
                                <?php echo htmlspecialchars($item['code'] . ' - ' . $item['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="quantities[]" class="form-control qty" placeholder="Qty" required>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="prices[]" class="form-control price" placeholder="Harga" step="0.01" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control subtotal" placeholder="Nominal" readonly style="background-color: #f0f0f0;">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-sm remove-item">Hapus</button>
                    </div>
                </div>
            </div>

            <button type="button" class="btn btn-sm btn-secondary mb-3" id="add-item">+ Tambah Item</button>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan Pembelian</button>
                <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } else { ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Pembelian</h5>
        <a href="<?php echo APP_URL; ?>/pages/purchases.php?action=create" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Pembelian
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Nama Item</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $purchases = $conn->query("
                        SELECT 
                            p.*, 
                            s.name as supplier_name,
                            GROUP_CONCAT(i.name SEPARATOR ', ') as items_list
                        FROM purchases p 
                        LEFT JOIN suppliers s ON p.supplier_id = s.id 
                        LEFT JOIN purchase_details pd ON p.id = pd.purchase_id
                        LEFT JOIN items i ON pd.item_id = i.id
                        GROUP BY p.id
                        ORDER BY p.purchase_date DESC
                    ");
                    
                    if ($purchases->num_rows > 0):
                        $counter = 1;
                        while ($purchase = $purchases->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $counter++; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($purchase['purchase_date'])); ?></td>
                            <td><?php echo htmlspecialchars($purchase['supplier_name'] ?? '-'); ?></td>
                            <td>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($purchase['items_list'] ?? 'Tidak ada item'); ?>
                                </small>
                            </td>
                            <td>Rp <?php echo number_format($purchase['total_amount'], 0); ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <a href="<?php echo APP_URL; ?>/pages/purchases.php?action=detail&id=<?php echo $purchase['id']; ?>" class="btn btn-sm btn-info">Detail</a>
                                    <a href="<?php echo APP_URL; ?>/pages/purchases.php?action=edit&id=<?php echo $purchase['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="<?php echo APP_URL; ?>/pages/purchases.php?action=delete&id=<?php echo $purchase['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin?')">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Tidak ada data pembelian</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php } ?>

<script>
function formatCurrencyID(value) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(value || 0);
}

function attachRowListeners(row) {
    const qtyInput = row.querySelector('.qty');
    const priceInput = row.querySelector('.price');
    const subtotalInput = row.querySelector('.subtotal');
    const itemSelect = row.querySelector('.item-select');
    
    function calculateSubtotal() {
        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        const subtotal = qty * price;
        subtotalInput.value = formatCurrencyID(subtotal);
    }
    // update raw hidden subtotal for form submission
    const subtotalRaw = row.querySelector('.subtotal-raw');
    if (subtotalRaw) subtotalRaw.value = (parseFloat(qtyInput.value) || 0) * (parseFloat(priceInput.value) || 0);
    
    qtyInput.addEventListener('input', calculateSubtotal);
    priceInput.addEventListener('input', calculateSubtotal);
    
    // Calculate on page load
    calculateSubtotal();

    // When item changes, autofill price from data-price attribute
    if (itemSelect) {
        itemSelect.addEventListener('change', function () {
            const price = this.selectedOptions[0]?.dataset?.price || '';
            if (price !== '') {
                priceInput.value = price;
                priceInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        const initialPrice = itemSelect.selectedOptions[0]?.dataset?.price;
        if (initialPrice && (!priceInput.value || priceInput.value === '')) {
            priceInput.value = initialPrice;
        }
    }
}

document.getElementById('add-item')?.addEventListener('click', function() {
    const container = document.getElementById('items-container');
    const newRow = container.querySelector('.item-row').cloneNode(true);
    newRow.querySelectorAll('input, select').forEach(el => el.value = '');
    container.appendChild(newRow);
    attachRemoveListener();
    attachRowListeners(newRow);
});

function attachRemoveListener() {
    document.querySelectorAll('.remove-item').forEach(btn => {
        btn.removeEventListener('click', removeItemHandler);
        btn.addEventListener('click', removeItemHandler);
    });
}

function removeItemHandler(e) {
    e.preventDefault();
    this.closest('.item-row').remove();
}

attachRemoveListener();

// Attach listeners to existing rows
document.querySelectorAll('.item-row').forEach(row => {
    attachRowListeners(row);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

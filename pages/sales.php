<?php
require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'kasir']); // Admin & Kasir only
$conn = get_db_connection();

$action = $_GET['action'] ?? 'list';
$sale_id = $_GET['id'] ?? null;

// Handle delete
if ($action == 'delete' && $sale_id) {
    // Rollback stock changes
    $details = $conn->query("SELECT * FROM sale_details WHERE sale_id = $sale_id");
    while ($detail = $details->fetch_assoc()) {
        $conn->query("UPDATE items SET stock = stock + {$detail['quantity']} WHERE id = {$detail['item_id']}");
    }
    
    $conn->query("DELETE FROM sale_details WHERE sale_id = $sale_id");
    $conn->query("DELETE FROM sales WHERE id = $sale_id");
    redirect(APP_URL . '/pages/sales.php', 'Penjualan berhasil dihapus');
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sale_date = $_POST['sale_date'] ?? date('Y-m-d');
    $customer_id = $_POST['customer_id'] ?? null;
    $items = $_POST['items'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    $prices = $_POST['prices'] ?? [];

    if (empty($customer_id)) {
        redirect(APP_URL . '/pages/sales.php?action=' . $action . ($action == 'edit' ? "&id=$sale_id" : ''), 'Pilih customer dari data customer yang tersedia', 'danger');
    }

    $prepared_rows = [];
    $requested_item_quantities = [];

    foreach ($items as $index => $item_id) {
        if (empty($item_id)) {
            continue;
        }

        $qty = (int)($quantities[$index] ?? 0);
        $price = (float)($prices[$index] ?? 0);

        if ($qty <= 0) {
            redirect(APP_URL . '/pages/sales.php?action=' . $action . ($action == 'edit' ? "&id=$sale_id" : ''), 'Jumlah item harus lebih dari 0', 'danger');
        }

        $prepared_rows[] = [
            'item_id' => (int)$item_id,
            'qty' => $qty,
            'price' => $price,
            'subtotal' => $qty * $price,
        ];

        $requested_item_quantities[(int)$item_id] = ($requested_item_quantities[(int)$item_id] ?? 0) + $qty;
    }

    if (empty($prepared_rows)) {
        redirect(APP_URL . '/pages/sales.php?action=' . $action . ($action == 'edit' ? "&id=$sale_id" : ''), 'Tambahkan minimal satu item', 'danger');
    }

    $old_item_quantities = [];
    if ($action == 'edit' && $sale_id) {
        $old_details = $conn->query("SELECT item_id, quantity FROM sale_details WHERE sale_id = $sale_id");
        while ($detail = $old_details->fetch_assoc()) {
            $item_id = (int)$detail['item_id'];
            $old_item_quantities[$item_id] = ($old_item_quantities[$item_id] ?? 0) + (int)$detail['quantity'];
        }
    }

    foreach ($requested_item_quantities as $item_id => $requested_qty) {
        $item = $conn->query("SELECT stock FROM items WHERE id = " . (int)$item_id)->fetch_assoc();
        if (!$item) {
            redirect(APP_URL . '/pages/sales.php?action=' . $action . ($action == 'edit' ? "&id=$sale_id" : ''), 'Item tidak ditemukan', 'danger');
        }

        $old_qty = $old_item_quantities[$item_id] ?? 0;
        $need = $requested_qty - $old_qty;

        if ($need > (int)$item['stock']) {
            redirect(APP_URL . '/pages/sales.php?action=' . $action . ($action == 'edit' ? "&id=$sale_id" : ''), 'Stok tidak cukup untuk item tersebut', 'danger');
        }
    }

    // Calculate total
    $total = 0;
    foreach ($prepared_rows as $row) {
        $total += $row['qty'] * $row['price'];
    }

    $conn->begin_transaction();

    try {
        if ($action == 'edit' && $sale_id) {
            // Rollback old stock
            $old_details = $conn->query("SELECT * FROM sale_details WHERE sale_id = $sale_id");
            while ($detail = $old_details->fetch_assoc()) {
                $conn->query("UPDATE items SET stock = stock + {$detail['quantity']} WHERE id = {$detail['item_id']}");
            }
            $conn->query("DELETE FROM sale_details WHERE sale_id = $sale_id");

            $conn->query("UPDATE sales SET sale_date='$sale_date', customer_id=$customer_id, total_amount=$total WHERE id=$sale_id");
        } else {
            $conn->query("INSERT INTO sales (sale_date, customer_id, total_amount) VALUES ('$sale_date', $customer_id, $total)");
            $sale_id = $conn->insert_id;
        }

        // Add/update details and stock
        foreach ($prepared_rows as $row) {
            $item_id = $row['item_id'];
            $qty = $row['qty'];
            $price = $row['price'];
            $subtotal = $row['subtotal'];

            $conn->query("INSERT INTO sale_details (sale_id, item_id, quantity, price, subtotal) 
                          VALUES ($sale_id, $item_id, $qty, $price, $subtotal)");
            $conn->query("UPDATE items SET stock = stock - $qty WHERE id = $item_id");
        }

        // Create auto-report for Kasir after sale details are saved
        if ($action != 'edit' && is_kasir()) {
            create_auto_sales_report($conn, $sale_id, $_SESSION['user_id']);
        }

        $conn->commit();
        redirect(APP_URL . '/pages/sales.php', 'Penjualan berhasil disimpan');
    } catch (Exception $e) {
        $conn->rollback();
        redirect(APP_URL . '/pages/sales.php?action=' . $action . ($action == 'edit' ? "&id=$sale_id" : ''), 'Gagal menyimpan penjualan', 'danger');
    }
}

if ($action == 'detail' && $sale_id) {
    $sale = $conn->query("SELECT s.*, c.name as customer_name, c.address as customer_address FROM sales s LEFT JOIN customers c ON s.customer_id = c.id WHERE s.id=$sale_id")->fetch_assoc();
    $sale_details = $conn->query("SELECT sd.*, i.name as item_name, i.code FROM sale_details sd JOIN items i ON sd.item_id = i.id WHERE sd.sale_id=$sale_id ORDER BY sd.id");
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Detail Penjualan #<?php echo $sale['id']; ?></h5>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">Cetak Nota</button>
            <a href="<?php echo APP_URL; ?>/pages/sales.php" class="btn btn-sm btn-secondary">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <div class="receipt-wrapper border rounded p-4 shadow-sm bg-white">
            <div class="text-center border-bottom pb-3 mb-4">
                <h3 class="mb-1">UD HERO</h3>
                <p class="mb-1">Nota Penjualan</p>
                <p class="mb-0 text-muted">No. Transaksi #<?php echo $sale['id']; ?></p>
            </div>

            <div class="row mb-4">
                <div class="col-6">
                    <p class="mb-1"><strong>Tanggal</strong></p>
                    <p class="mb-2"><?php echo date('d/m/Y', strtotime($sale['sale_date'])); ?></p>
                </div>
                <div class="col-6 text-end">
                    <p class="mb-1"><strong>Customer</strong></p>
                    <p class="mb-0"><?php echo htmlspecialchars($sale['customer_name'] ?? '-'); ?></p>
                </div>
            </div>

            <div class="mb-4">
                <p class="mb-1"><strong>Alamat</strong></p>
                <p class="mb-0"><?php echo htmlspecialchars($sale['customer_address'] ?? '-'); ?></p>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 20%;">Kode</th>
                            <th style="width: 45%;">Nama Item</th>
                            <th style="width: 10%;">Qty</th>
                            <th style="width: 20%;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($sale_details->num_rows > 0): $no = 1; while ($detail = $sale_details->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($detail['code'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($detail['item_name'] ?? '-'); ?></td>
                            <td><?php echo $detail['quantity']; ?></td>
                            <td>Rp <?php echo number_format($detail['subtotal'], 0); ?></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Tidak ada detail item</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <div class="text-end border-top pt-3" style="min-width: 260px;">
                    <div class="d-flex justify-content-between">
                        <span><strong>Total</strong></span>
                        <strong>Rp <?php echo number_format($sale['total_amount'], 0); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php } elseif ($action == 'edit' && $sale_id) {
    $sale = $conn->query("SELECT * FROM sales WHERE id=$sale_id")->fetch_assoc();
    $sale_details = $conn->query("SELECT sd.*, i.name, i.code FROM sale_details sd JOIN items i ON sd.item_id = i.id WHERE sd.sale_id=$sale_id");
?>

<div class="card">
    <div class="card-header">
        <h5>Edit Penjualan</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Tanggal Penjualan</label>
                    <input type="date" name="sale_date" class="form-control" value="<?php echo $sale['sale_date']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Customer</label>
                    <?php
                    $selected_customer_name = '';
                    $selected_customer_address = '';
                    if (!empty($sale['customer_id'])) {
                        $selected_customer = $conn->query("SELECT name, address FROM customers WHERE id = " . (int)$sale['customer_id'])->fetch_assoc();
                        $selected_customer_name = $selected_customer['name'] ?? '';
                        $selected_customer_address = $selected_customer['address'] ?? '';
                    }
                    ?>
                    <input type="text" name="customer_name" class="form-control" list="customer-options" placeholder="Pilih customer dari data pelanggan" value="<?php echo htmlspecialchars($selected_customer_name); ?>" required>
                    <datalist id="customer-options">
                        <?php 
                        $customers = $conn->query("SELECT id, name, address FROM customers ORDER BY name");
                        while ($cust = $customers->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($cust['name']); ?>" data-id="<?php echo (int)$cust['id']; ?>" data-address="<?php echo htmlspecialchars($cust['address'] ?? '', ENT_QUOTES); ?>"></option>
                        <?php endwhile; ?>
                    </datalist>
                    <input type="hidden" name="customer_id" id="customer_id" value="<?php echo htmlspecialchars((string)($sale['customer_id'] ?? '')); ?>">
                    <input type="text" name="customer_address" class="form-control mt-2" placeholder="Alamat customer" value="<?php echo htmlspecialchars($selected_customer_address); ?>" readonly>
                    <small class="text-muted">Pilih nama customer dari daftar yang sudah ada.</small>
                </div>
            </div>

            <h6>Detail Barang</h6>
            <div id="items-container">
                <?php 
                while ($detail = $sale_details->fetch_assoc()):
                ?>
                <div class="row mb-3 item-row">
                    <div class="col-md-3">
                        <select name="items[]" class="form-control item-select" required>
                            <option value="">-- Pilih Item --</option>
                            <?php 
                            $items_list = $conn->query("SELECT id, code, name, selling_price FROM items ORDER BY name");
                            while ($item = $items_list->fetch_assoc()): ?>
                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['selling_price']; ?>" <?php echo ($detail['item_id'] == $item['id']) ? 'selected' : ''; ?>>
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
                <button type="submit" class="btn btn-primary">Simpan Penjualan</button>
                <a href="<?php echo APP_URL; ?>/pages/sales.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } elseif ($action == 'create') { ?>

<div class="card">
    <div class="card-header">
        <h5>Tambah Penjualan Baru</h5>
    </div>
    <div class="card-body">
        <form method="post">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Tanggal Penjualan</label>
                    <input type="date" name="sale_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Customer</label>
                    <input type="text" name="customer_name" class="form-control" list="customer-options" placeholder="Pilih customer dari data pelanggan" required>
                    <datalist id="customer-options">
                        <?php 
                        $customers = $conn->query("SELECT id, name, address FROM customers ORDER BY name");
                        while ($cust = $customers->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($cust['name']); ?>" data-id="<?php echo (int)$cust['id']; ?>" data-address="<?php echo htmlspecialchars($cust['address'] ?? '', ENT_QUOTES); ?>"></option>
                        <?php endwhile; ?>
                    </datalist>
                    <input type="hidden" name="customer_id" id="customer_id" value="">
                    <input type="text" name="customer_address" class="form-control mt-2" placeholder="Alamat customer" readonly>
                </div>
            </div>

            <h6>Detail Barang</h6>
            <div id="items-container">
                <div class="row mb-3 item-row">
                    <div class="col-md-3">
                        <select name="items[]" class="form-control item-select" required>
                            <option value="">-- Pilih Item --</option>
                            <?php 
                            $items = $conn->query("SELECT id, code, name, selling_price FROM items ORDER BY name");
                            while ($item = $items->fetch_assoc()): ?>
                            <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['selling_price']; ?>">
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
                <button type="submit" class="btn btn-primary">Simpan Penjualan</button>
                <a href="<?php echo APP_URL; ?>/pages/sales.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php } else { ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5>Penjualan</h5>
        <a href="<?php echo APP_URL; ?>/pages/sales.php?action=create" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> Tambah Penjualan
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Customer</th>
                        <th>Alamat</th>
                        <th>Nama Item</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $sales = $conn->query("
                        SELECT 
                            s.*, 
                            c.name as customer_name,
                            c.address as customer_address,
                            GROUP_CONCAT(i.name SEPARATOR ', ') as items_list
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        LEFT JOIN sale_details sd ON s.id = sd.sale_id
                        LEFT JOIN items i ON sd.item_id = i.id
                        GROUP BY s.id
                        ORDER BY s.sale_date DESC
                    ");
                    
                    if ($sales->num_rows > 0):
                        $counter = 1;
                        while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $counter++; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sale['customer_name'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($sale['customer_address'] ?? '-'); ?></td>
                            <td>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($sale['items_list'] ?? 'Tidak ada item'); ?>
                                </small>
                            </td>
                            <td>Rp <?php echo number_format($sale['total_amount'], 0); ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <a href="<?php echo APP_URL; ?>/pages/sales.php?action=detail&id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-info">Detail</a>
                                    <a href="<?php echo APP_URL; ?>/pages/sales.php?action=edit&id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="<?php echo APP_URL; ?>/pages/sales.php?action=delete&id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin?')">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Tidak ada data penjualan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php } ?>

<style>
@media print {
    body * { visibility: hidden; }
    .card, .card * { visibility: visible; }
    .card {
        border: none !important;
        box-shadow: none !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: white !important;
    }
    .btn, .card-header .d-flex.gap-2, .sidebar, .topbar, .footer, .navbar, .breadcrumb {
        display: none !important;
    }
    .receipt-wrapper {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
}
</style>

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
        // update raw hidden subtotal for form submission
        const subtotalRaw = row.querySelector('.subtotal-raw');
        if (subtotalRaw) subtotalRaw.value = subtotal;
    }

    // When item changes, autofill price from data-price attribute
    if (itemSelect) {
        itemSelect.addEventListener('change', function () {
            const price = this.selectedOptions[0]?.dataset?.price || '';
            if (price !== '') {
                priceInput.value = price;
                priceInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        // If it's an edit row, try to set price from selected option on load
        const initialPrice = itemSelect.selectedOptions[0]?.dataset?.price;
        if (initialPrice && (!priceInput.value || priceInput.value === '')) {
            priceInput.value = initialPrice;
        }
    }
    
    qtyInput.addEventListener('input', calculateSubtotal);
    priceInput.addEventListener('input', calculateSubtotal);
    
    // Calculate on page load
    calculateSubtotal();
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

function attachCustomerSelector(form) {
    const customerInput = form?.querySelector('input[name="customer_name"]');
    const customerHiddenInput = form?.querySelector('input[name="customer_id"]');
    const customerAddressInput = form?.querySelector('input[name="customer_address"]');
    if (!customerInput || !customerHiddenInput) return;

    const options = Array.from(form.querySelectorAll('datalist option'));

    const syncCustomerSelection = () => {
        const selectedOption = options.find(option => option.value === customerInput.value);
        customerHiddenInput.value = selectedOption ? selectedOption.dataset.id : '';
        if (customerAddressInput) {
            customerAddressInput.value = selectedOption ? (selectedOption.dataset.address || '') : '';
        }
    };

    customerInput.addEventListener('input', syncCustomerSelection);
    customerInput.addEventListener('change', syncCustomerSelection);
    syncCustomerSelection();
}

// Attach listeners to existing rows
document.querySelectorAll('.item-row').forEach(row => {
    attachRowListeners(row);
});

document.querySelectorAll('form').forEach(form => attachCustomerSelector(form));
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

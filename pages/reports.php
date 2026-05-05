<?php
require_once __DIR__ . '/../includes/header.php';
$conn = get_db_connection();

$report_type = $_GET['type'] ?? 'sales';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

$where_clause = "WHERE DATE(s.sale_date) BETWEEN '$date_from' AND '$date_to'";
if ($report_type == 'purchases') {
    $where_clause = "WHERE DATE(p.purchase_date) BETWEEN '$date_from' AND '$date_to'";
}
?>

<div class="card mb-4">
    <div class="card-header">
        <h5>Filter Laporan</h5>
    </div>
    <div class="card-body">
        <form method="get" class="row">
            <div class="col-md-2">
                <label class="form-label">Jenis Laporan</label>
                <select name="type" class="form-control" onchange="this.form.submit()">
                    <option value="sales" <?php echo ($report_type == 'sales') ? 'selected' : ''; ?>>Penjualan</option>
                    <option value="purchases" <?php echo ($report_type == 'purchases') ? 'selected' : ''; ?>>Pembelian</option>
                    <option value="inventory" <?php echo ($report_type == 'inventory') ? 'selected' : ''; ?>>Inventaris</option>
                    <?php if (is_kasir() || is_admin()): ?>
                    <option value="kasir_reports" <?php echo ($report_type == 'kasir_reports') ? 'selected' : ''; ?>>Laporan Kasir</option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($report_type != 'inventory'): ?>
            <div class="col-md-3">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-primary w-100" type="submit">Tampilkan</button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($report_type == 'sales'): ?>

<div class="card">
    <div class="card-header">
        <h5>Laporan Penjualan (<?php echo date('d/m/Y', strtotime($date_from)); ?> - <?php echo date('d/m/Y', strtotime($date_to)); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <?php 
            $summary = $conn->query("
                SELECT 
                    COUNT(DISTINCT s.id) as total_transactions,
                    SUM(s.total_amount) as total_amount,
                    COUNT(DISTINCT s.customer_id) as unique_customers
                FROM sales s
                $where_clause
            ")->fetch_assoc();
            ?>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Total Transaksi</h6>
                        <h4><?php echo number_format($summary['total_transactions']); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Total Penjualan</h6>
                        <h4>Rp <?php echo number_format($summary['total_amount'], 0); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Unik Customer</h6>
                        <h4><?php echo number_format($summary['unique_customers']); ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="mt-4">Detail Penjualan per Item</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Kode Item</th>
                        <th>Nama Item</th>
                        <th>Qty Terjual</th>
                        <th>Harga Rata-rata</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $items_report = $conn->query("
                        SELECT 
                            i.code,
                            i.name,
                            SUM(sd.quantity) as qty_sold,
                            AVG(sd.price) as avg_price,
                            SUM(sd.subtotal) as total
                        FROM sale_details sd
                        JOIN items i ON sd.item_id = i.id
                        JOIN sales s ON sd.sale_id = s.id
                        $where_clause
                        GROUP BY i.id, i.code, i.name
                        ORDER BY SUM(sd.subtotal) DESC
                    ");
                    
                    if ($items_report->num_rows > 0):
                        while ($item = $items_report->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['code']); ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo number_format($item['qty_sold']); ?> unit</td>
                            <td>Rp <?php echo number_format($item['avg_price'], 0); ?></td>
                            <td>Rp <?php echo number_format($item['total'], 0); ?></td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Tidak ada data penjualan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($report_type == 'purchases'): ?>

<div class="card">
    <div class="card-header">
        <h5>Laporan Pembelian (<?php echo date('d/m/Y', strtotime($date_from)); ?> - <?php echo date('d/m/Y', strtotime($date_to)); ?>)</h5>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <?php 
            $summary = $conn->query("
                SELECT 
                    COUNT(DISTINCT p.id) as total_transactions,
                    SUM(p.total_amount) as total_amount,
                    COUNT(DISTINCT p.supplier_id) as unique_suppliers
                FROM purchases p
                $where_clause
            ")->fetch_assoc();
            ?>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Total Transaksi</h6>
                        <h4><?php echo number_format($summary['total_transactions']); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Total Pembelian</h6>
                        <h4>Rp <?php echo number_format($summary['total_amount'], 0); ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>Unik Supplier</h6>
                        <h4><?php echo number_format($summary['unique_suppliers']); ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="mt-4">Detail Pembelian per Item</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Kode Item</th>
                        <th>Nama Item</th>
                        <th>Qty Dibeli</th>
                        <th>Harga Rata-rata</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $items_report = $conn->query("
                        SELECT 
                            i.code,
                            i.name,
                            SUM(pd.quantity) as qty_purchased,
                            AVG(pd.price) as avg_price,
                            SUM(pd.subtotal) as total
                        FROM purchase_details pd
                        JOIN items i ON pd.item_id = i.id
                        JOIN purchases p ON pd.purchase_id = p.id
                        $where_clause
                        GROUP BY i.id, i.code, i.name
                        ORDER BY SUM(pd.subtotal) DESC
                    ");
                    
                    if ($items_report->num_rows > 0):
                        while ($item = $items_report->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['code']); ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo number_format($item['qty_purchased']); ?> unit</td>
                            <td>Rp <?php echo number_format($item['avg_price'], 0); ?></td>
                            <td>Rp <?php echo number_format($item['total'], 0); ?></td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Tidak ada data pembelian</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>

<div class="card">
    <div class="card-header">
        <h5>Status Inventaris Saat Ini</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Item</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Harga Jual</th>
                        <th>Nilai Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $inventory = $conn->query("
                        SELECT 
                            i.code,
                            i.name,
                            c.name as category_name,
                            i.stock,
                            i.selling_price,
                            (i.stock * i.selling_price) as stock_value
                        FROM items i
                        LEFT JOIN categories c ON i.category_id = c.id
                        ORDER BY i.name
                    ");
                    
                    $total_value = 0;
                    if ($inventory->num_rows > 0):
                        while ($item = $inventory->fetch_assoc()): 
                            $total_value += $item['stock_value'];
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['code']); ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['category_name'] ?? '-'); ?></td>
                            <td>
                                <span class="badge <?php echo ($item['stock'] > 0) ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $item['stock']; ?> unit
                                </span>
                            </td>
                            <td>Rp <?php echo number_format($item['selling_price'], 0); ?></td>
                            <td>Rp <?php echo number_format($item['stock_value'], 0); ?></td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Tidak ada data item</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-info">
                        <th colspan="5">Total Nilai Stok</th>
                        <th>Rp <?php echo number_format($total_value, 0); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php elseif ($report_type == 'kasir_reports'): ?>

<div class="card">
    <div class="card-header">
        <h5>Laporan Kasir (Auto-Generated)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal Laporan</th>
                        <th>Kasir</th>
                        <th>Customer</th>
                        <th>Total Barang</th>
                        <th>Total Penjualan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $filter = is_kasir() ? "WHERE sr.kasir_id = " . $_SESSION['user_id'] : "";
                    $kasir_reports = $conn->query("
                        SELECT sr.*, u.username as kasir_name
                        FROM sales_reports sr
                        LEFT JOIN users u ON sr.kasir_id = u.id
                        $filter
                        ORDER BY sr.report_date DESC
                        LIMIT 100
                    ");
                    
                    $no = 1;
                    if ($kasir_reports->num_rows > 0):
                        while ($report = $kasir_reports->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($report['report_date'])); ?></td>
                            <td><?php echo htmlspecialchars($report['kasir_name'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($report['customer_name'] ?? '-'); ?></td>
                            <td><?php echo number_format($report['item_count']); ?> item</td>
                            <td>Rp <?php echo number_format($report['total_amount'], 0); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($report['report_status'] == 'archived') ? 'secondary' : (($report['report_status'] == 'reviewed') ? 'info' : 'warning'); ?>">
                                    <?php echo ucfirst($report['report_status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile;
                    else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Belum ada laporan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

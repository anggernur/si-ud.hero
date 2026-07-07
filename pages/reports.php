<?php
$page_title = 'Laporan';
require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'kasir', 'owner']);
$conn = get_db_connection();

$report_type = $_GET['type'] ?? 'sales';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

$report_titles = [
    'sales' => 'Laporan Penjualan',
    'purchases' => 'Laporan Pembelian',
    'kasir_reports' => 'Laporan Kasir',
];
$report_title = $report_titles[$report_type] ?? 'Laporan';

$where_clause = "WHERE DATE(s.sale_date) BETWEEN '$date_from' AND '$date_to'";
if ($report_type == 'purchases') {
    $where_clause = "WHERE DATE(p.purchase_date) BETWEEN '$date_from' AND '$date_to'";
}
?>

<div class="card mb-4 no-print">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Filter Laporan</h5>
    </div>
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Jenis Laporan</label>
                <select name="type" class="form-control" onchange="this.form.submit()">
                    <option value="sales" <?php echo ($report_type == 'sales') ? 'selected' : ''; ?>>Penjualan</option>
                    <option value="purchases" <?php echo ($report_type == 'purchases') ? 'selected' : ''; ?>>Pembelian</option>
                    <?php if (is_kasir()): ?>
                    <option value="kasir_reports" <?php echo ($report_type == 'kasir_reports') ? 'selected' : ''; ?>>Laporan Kasir</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-primary w-100" type="submit" name="print" value="1">
                    <?php echo (is_owner()) ? 'Tampilkan Laporan' : 'Cetak Laporan'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (isset($_GET['print']) && $_GET['print'] == '1'): ?>
<script>
window.addEventListener('load', function () {
    window.print();
});
</script>
<?php endif; ?>

<div class="report-simple-header no-print">
    <h5 class="mb-1"><?php echo htmlspecialchars($report_title); ?></h5>
    <div class="text-muted small">Periode: <?php echo date('d/m/Y', strtotime($date_from)); ?> s.d. <?php echo date('d/m/Y', strtotime($date_to)); ?></div>
</div>

<div class="print-only report-simple-header">
    <h5 class="mb-1"><?php echo htmlspecialchars($report_title); ?></h5>
    <div class="text-muted small">Periode: <?php echo date('d/m/Y', strtotime($date_from)); ?> s.d. <?php echo date('d/m/Y', strtotime($date_to)); ?></div>
</div>

<?php if ($report_type == 'sales'): ?>
<div class="table-responsive">
    <table class="table table-bordered table-sm table-hover report-table">
        <?php
        $sales_total = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM sales s $where_clause")->fetch_assoc();
        ?>
        <thead>
            <tr>
                <th>No.</th>
                <th>Kode Item</th>
                <th>Nama Item</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-end">Total</th>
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
            $no = 1;
            if ($items_report->num_rows > 0):
                while ($item = $items_report->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($item['code']); ?></td>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td class="text-center"><?php echo number_format($item['qty_sold']); ?></td>
                <td class="text-end">Rp <?php echo number_format($item['avg_price'], 0); ?></td>
                <td class="text-end">Rp <?php echo number_format($item['total'], 0); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="6" class="text-center text-muted">Tidak ada data penjualan</td>
            </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="text-end">Jumlah Pendapatan</th>
                <th class="text-end">Rp <?php echo number_format($sales_total['total_revenue'], 0); ?></th>
            </tr>
        </tfoot>
    </table>
</div>
<?php elseif ($report_type == 'purchases'): ?>
<div class="table-responsive">
    <table class="table table-bordered table-sm table-hover report-table">
        <?php
        $purchase_total = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total_purchase FROM purchases p $where_clause")->fetch_assoc();
        ?>
        <thead>
            <tr>
                <th>No.</th>
                <th>Kode Item</th>
                <th>Nama Item</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-end">Total</th>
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
            $no = 1;
            if ($items_report->num_rows > 0):
                while ($item = $items_report->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($item['code']); ?></td>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td class="text-center"><?php echo number_format($item['qty_purchased']); ?></td>
                <td class="text-end">Rp <?php echo number_format($item['avg_price'], 0); ?></td>
                <td class="text-end">Rp <?php echo number_format($item['total'], 0); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="6" class="text-center text-muted">Tidak ada data pembelian</td>
            </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="text-end">Total Pembelian</th>
                <th class="text-end">Rp <?php echo number_format($purchase_total['total_purchase'], 0); ?></th>
            </tr>
        </tfoot>
    </table>
</div>
<?php elseif ($report_type == 'kasir_reports'): ?>
<div class="table-responsive">
    <table class="table table-bordered table-sm table-hover report-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Tanggal Laporan</th>
                <th>Kasir</th>
                <th>Customer</th>
                <th class="text-center">Total Barang</th>
                <th class="text-end">Total Penjualan</th>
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
                while ($report = $kasir_reports->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($report['report_date'])); ?></td>
                <td><?php echo htmlspecialchars($report['kasir_name'] ?? '-'); ?></td>
                <td><?php echo htmlspecialchars($report['customer_name'] ?? '-'); ?></td>
                <td class="text-center"><?php echo number_format($report['item_count']); ?></td>
                <td class="text-end">Rp <?php echo number_format($report['total_amount'], 0); ?></td>
                <td><?php echo htmlspecialchars(ucfirst($report['report_status'])); ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="7" class="text-center text-muted">Belum ada laporan</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

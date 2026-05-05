<?php
require_once __DIR__ . '/../includes/header.php';
$conn = get_db_connection();

// Get statistics
$total_items = $conn->query("SELECT COUNT(*) as count FROM items")->fetch_assoc()['count'];
$total_stock_value = $conn->query("SELECT SUM(stock * selling_price) as total FROM items")->fetch_assoc()['total'] ?? 0;
$total_sales = $conn->query("SELECT SUM(total_amount) as total FROM sales")->fetch_assoc()['total'] ?? 0;
$total_purchases = $conn->query("SELECT SUM(total_amount) as total FROM purchases")->fetch_assoc()['total'] ?? 0;

// Get recent transactions
$recent_sales = $conn->query("
    SELECT s.id, s.sale_date, c.name as customer, s.total_amount 
    FROM sales s 
    LEFT JOIN customers c ON s.customer_id = c.id 
    ORDER BY s.sale_date DESC 
    LIMIT 5
");

$recent_purchases = $conn->query("
    SELECT p.id, p.purchase_date, s.name as supplier, p.total_amount 
    FROM purchases p 
    LEFT JOIN suppliers s ON p.supplier_id = s.id 
    ORDER BY p.purchase_date DESC 
    LIMIT 5
");
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6 class="card-title">Total Items</h6>
                <h3><?php echo number_format($total_items); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-title">Stock Value</h6>
                <h3>Rp <?php echo number_format($total_stock_value, 0); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-title">Total Sales</h6>
                <h3>Rp <?php echo number_format($total_sales, 0); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-title">Total Purchases</h6>
                <h3>Rp <?php echo number_format($total_purchases, 0); ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>Penjualan Terbaru</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Customer</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $recent_sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($row['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($row['customer'] ?? '-'); ?></td>
                            <td>Rp <?php echo number_format($row['total_amount'], 0); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5>Pembelian Terbaru</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $recent_purchases->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($row['purchase_date'])); ?></td>
                            <td><?php echo htmlspecialchars($row['supplier'] ?? '-'); ?></td>
                            <td>Rp <?php echo number_format($row['total_amount'], 0); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/header.php';
$conn = get_db_connection();
$role = get_user_role();
$username = $_SESSION['username'] ?? 'User';

// Get statistics - Admin sees all
if (is_admin()) {
    $total_items = $conn->query("SELECT COUNT(*) as count FROM items")->fetch_assoc()['count'];
    $total_stock_value = $conn->query("SELECT SUM(stock * selling_price) as total FROM items")->fetch_assoc()['total'] ?? 0;
    $total_sales = $conn->query("SELECT SUM(total_amount) as total FROM sales")->fetch_assoc()['total'] ?? 0;
    $total_purchases = $conn->query("SELECT SUM(total_amount) as total FROM purchases")->fetch_assoc()['total'] ?? 0;
    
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
}
// Kasir sees only sales
elseif (is_kasir()) {
    $total_sales = $conn->query("SELECT SUM(total_amount) as total FROM sales")->fetch_assoc()['total'] ?? 0;
    $total_transactions = $conn->query("SELECT COUNT(*) as count FROM sales")->fetch_assoc()['count'];
    
    $recent_sales = $conn->query("
        SELECT s.id, s.sale_date, c.name as customer, s.total_amount 
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        ORDER BY s.sale_date DESC 
        LIMIT 10
    ");
}
// Owner sees only purchases
elseif (is_owner()) {
    $total_purchases = $conn->query("SELECT SUM(total_amount) as total FROM purchases")->fetch_assoc()['total'] ?? 0;
    $total_transactions = $conn->query("SELECT COUNT(*) as count FROM purchases")->fetch_assoc()['count'];
    
    $recent_purchases = $conn->query("
        SELECT p.id, p.purchase_date, s.name as supplier, p.total_amount 
        FROM purchases p 
        LEFT JOIN suppliers s ON p.supplier_id = s.id 
        ORDER BY p.purchase_date DESC 
        LIMIT 10
    ");
}
?>

<!-- Welcome Section -->
<div class="welcome-banner mb-5">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="welcome-title mb-2">Selamat datang, <span><?php echo htmlspecialchars($username); ?></span>!</h1>
            <p class="welcome-subtitle">kelola bisnis Anda dengan efisien dan profesional</p>
        </div>
        <div class="col-md-4 text-end">
            <p class="date-today"><?php echo date('d M Y'); ?></p>
        </div>
    </div>
</div>

<!-- ADMIN DASHBOARD -->
<?php if (is_admin()): ?>
<div class="row mb-5">
    <div class="col-lg-3 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/items.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-blue" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-box"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Barang</p>
                    <h2 class="stat-value"><?php echo number_format($total_items); ?></h2>
                    <small class="stat-info">Stok aktif</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/items.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-green" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Nilai Stok</p>
                    <h2 class="stat-value">Rp <?php echo number_format($total_stock_value, 0); ?></h2>
                    <small class="stat-info">Total nilai inventory</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/sales.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-purple" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Penjualan</p>
                    <h2 class="stat-value">Rp <?php echo number_format($total_sales, 0); ?></h2>
                    <small class="stat-info">Semua waktu</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-3 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-orange" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Pembelian</p>
                    <h2 class="stat-value">Rp <?php echo number_format($total_purchases, 0); ?></h2>
                    <small class="stat-info">Semua waktu</small>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card modern-card">
            <div class="card-header modern-header">
                <div class="header-title">
                    <h5><i class="fas fa-credit-card me-2"></i>Penjualan Terbaru</h5>
                </div>
                <a href="<?php echo APP_URL; ?>/pages/sales.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if ($recent_sales->num_rows > 0): ?>
                <div class="transaction-list">
                    <?php while ($row = $recent_sales->fetch_assoc()): ?>
                    <div class="transaction-item">
                        <div class="transaction-icon sale"><i class="fas fa-arrow-up"></i></div>
                        <div class="transaction-details flex-grow-1">
                            <p class="transaction-customer"><?php echo htmlspecialchars($row['customer'] ?? 'Tanpa Customer'); ?></p>
                            <small class="transaction-date"><?php echo date('d M Y', strtotime($row['sale_date'])); ?></small>
                        </div>
                        <div class="transaction-amount">
                            <p class="amount-positive">+Rp <?php echo number_format($row['total_amount'], 0); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-4">Belum ada data penjualan</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card modern-card">
            <div class="card-header modern-header">
                <div class="header-title">
                    <h5><i class="fas fa-truck me-2"></i>Pembelian Terbaru</h5>
                </div>
                <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if ($recent_purchases->num_rows > 0): ?>
                <div class="transaction-list">
                    <?php while ($row = $recent_purchases->fetch_assoc()): ?>
                    <div class="transaction-item">
                        <div class="transaction-icon purchase"><i class="fas fa-arrow-down"></i></div>
                        <div class="transaction-details flex-grow-1">
                            <p class="transaction-customer"><?php echo htmlspecialchars($row['supplier'] ?? 'Tanpa Supplier'); ?></p>
                            <small class="transaction-date"><?php echo date('d M Y', strtotime($row['purchase_date'])); ?></small>
                        </div>
                        <div class="transaction-amount">
                            <p class="amount-negative">-Rp <?php echo number_format($row['total_amount'], 0); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-4">Belum ada data pembelian</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- KASIR DASHBOARD -->
<?php elseif (is_kasir()): ?>
<div class="row mb-5">
    <div class="col-lg-4 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/sales.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-cyan" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-cash-register"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Penjualan</p>
                    <h2 class="stat-value">Rp <?php echo number_format($total_sales, 0); ?></h2>
                    <small class="stat-info">Pencapaian hari ini</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/sales.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-blue" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Transaksi</p>
                    <h2 class="stat-value"><?php echo number_format($total_transactions); ?></h2>
                    <small class="stat-info">Transaksi selesai</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="stat-card stat-card-green">
            <div class="stat-icon"><i class="fas fa-chart-bar"></i></div>
            <div class="stat-content">
                <p class="stat-label">Rata-Rata per Transaksi</p>
                <h2 class="stat-value">Rp <?php echo number_format($total_transactions > 0 ? $total_sales / $total_transactions : 0, 0); ?></h2>
                <small class="stat-info">Nilai rata-rata</small>
            </div>
        </div>
    </div>
</div>

<div class="card modern-card">
    <div class="card-header modern-header">
        <div class="header-title">
            <h5><i class="fas fa-list-check me-2"></i>Daftar Penjualan</h5>
        </div>
        <a href="<?php echo APP_URL; ?>/pages/sales.php?action=create" class="btn btn-sm btn-primary">+ Tambah Penjualan</a>
    </div>
    <div class="card-body">
        <?php if ($recent_sales->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Customer</th>
                        <th class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recent_sales->fetch_assoc()): ?>
                    <tr>
                        <td><small><?php echo date('d/m/Y', strtotime($row['sale_date'])); ?></small></td>
                        <td><?php echo htmlspecialchars($row['customer'] ?? '-'); ?></td>
                        <td class="text-end fw-bold">Rp <?php echo number_format($row['total_amount'], 0); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted text-center py-4">Belum ada data penjualan hari ini</p>
        <?php endif; ?>
    </div>
</div>

<!-- OWNER DASHBOARD -->
<?php elseif (is_owner()): ?>
<div class="row mb-5">
    <div class="col-lg-4 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-orange" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Pembelian</p>
                    <h2 class="stat-value">Rp <?php echo number_format($total_purchases, 0); ?></h2>
                    <small class="stat-info">Pengeluaran total</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-blue" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-boxes"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Total Transaksi</p>
                    <h2 class="stat-value"><?php echo number_format($total_transactions); ?></h2>
                    <small class="stat-info">Transaksi pembelian</small>
                </div>
            </div>
        </a>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="text-decoration-none text-reset d-block">
            <div class="stat-card stat-card-purple" style="cursor: pointer;">
                <div class="stat-icon"><i class="fas fa-calculator"></i></div>
                <div class="stat-content">
                    <p class="stat-label">Rata-Rata per Pembelian</p>
                    <h2 class="stat-value">Rp <?php echo number_format($total_transactions > 0 ? $total_purchases / $total_transactions : 0, 0); ?></h2>
                    <small class="stat-info">Nilai rata-rata</small>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="card modern-card">
    <div class="card-header modern-header">
        <div class="header-title">
            <h5><i class="fas fa-truck me-2"></i>Pembelian Terbaru</h5>
        </div>
        <a href="<?php echo APP_URL; ?>/pages/purchases.php?action=create" class="btn btn-sm btn-primary">+ Tambah Pembelian</a>
    </div>
    <div class="card-body">
        <?php if ($recent_purchases->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recent_purchases->fetch_assoc()): ?>
                    <tr>
                        <td><small><?php echo date('d/m/Y', strtotime($row['purchase_date'])); ?></small></td>
                        <td><?php echo htmlspecialchars($row['supplier'] ?? '-'); ?></td>
                        <td class="text-end fw-bold">Rp <?php echo number_format($row['total_amount'], 0); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted text-center py-4">Belum ada data pembelian</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

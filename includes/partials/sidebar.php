<div class="p-3 text-center border-bottom border-secondary">
    <h4 class="mb-0">UD HERO</h4>
</div>
<ul class="nav flex-column mt-3">
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/dashboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/items.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'items.php') ? 'active' : ''; ?>">
            <i class="fas fa-boxes me-2"></i> Data Barang
        </a>
    </li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/purchases.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'purchases.php') ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart me-2"></i> Pembelian
        </a>
    </li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/sales.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'sales.php') ? 'active' : ''; ?>">
            <i class="fas fa-cash-register me-2"></i> Penjualan
        </a>
    </li>
    <li class="nav-divider border-bottom border-secondary my-2"></li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/reports.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'active' : ''; ?>">
            <i class="fas fa-file-invoice me-2"></i> Laporan
        </a>
    </li>
</ul>

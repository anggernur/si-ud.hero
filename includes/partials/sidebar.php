<div class="p-3 text-center border-bottom border-secondary">
    <h4 class="mb-0">UD HERO</h4>
    <small class="text-muted"><?php echo ucfirst(get_user_role()); ?></small>
</div>
<ul class="nav flex-column mt-3">
    <!-- Dashboard (All roles) -->
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/dashboard.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt fa-fw me-2"></i> Dashboard
        </a>
    </li>

    <?php if (is_owner()): ?>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/employees.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'employees.php') ? 'active' : ''; ?>">
            <i class="fas fa-users fa-fw me-2"></i> Data Karyawan
        </a>
    </li>
    <?php endif; ?>

    <!-- Data Master -->
    <?php if (is_admin() || is_kasir() || is_owner()): ?>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/items.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'items.php') ? 'active' : ''; ?>">
            <i class="fas fa-boxes fa-fw me-2"></i> Data Barang
        </a>
    </li>
    <?php endif; ?>

    <?php if (is_admin()): ?>
    <li class="nav-divider border-bottom border-secondary my-2"></li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/categories.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'categories.php') ? 'active' : ''; ?>">
            <i class="fas fa-list fa-fw me-2"></i> Data Kategori
        </a>
    </li>
    <?php endif; ?>

    <!-- Purchases (Admin & Owner) -->
    <?php if (is_admin() || is_owner()): ?>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/purchases.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'purchases.php') ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart fa-fw me-2"></i> Pembelian
        </a>
    </li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/suppliers.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'suppliers.php') ? 'active' : ''; ?>">
            <i class="fas fa-truck fa-fw me-2"></i> Data Supplier
        </a>
    </li>
    <?php endif; ?>

    <!-- Sales (Admin & Kasir) -->
    <?php if (is_admin() || is_kasir()): ?>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/sales.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'sales.php') ? 'active' : ''; ?>">
            <i class="fas fa-cash-register fa-fw me-2"></i> Penjualan
        </a>
    </li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/customers.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'customers.php') ? 'active' : ''; ?>">
            <i class="fas fa-users fa-fw me-2"></i> Data Customer
        </a>
    </li>
    <?php endif; ?>

    <!-- Reports -->
    <?php if (is_admin() || is_kasir() || is_owner()): ?>
    <li class="nav-divider border-bottom border-secondary my-2"></li>
    <li class="nav-item">
        <a href="<?php echo APP_URL; ?>/pages/reports.php" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'reports.php') ? 'active' : ''; ?>">
            <i class="fas fa-file-invoice fa-fw me-2"></i> Laporan
        </a>
    </li>
    <?php endif; ?>
</ul>

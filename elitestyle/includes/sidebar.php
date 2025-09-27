<nav>
    <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
        <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <a href="orders.php" class="<?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
        <i class="fas fa-shopping-bag"></i> Orders
    </a>
    <a href="users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
        <i class="fas fa-users"></i> Users
    </a>
    <a href="returns.php" class="<?= basename($_SERVER['PHP_SELF']) == 'returns.php' ? 'active' : '' ?>">
        <i class="fas fa-exchange-alt"></i> Returns
    </a>
    <a href="logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</nav>
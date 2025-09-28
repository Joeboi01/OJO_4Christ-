<?php
// Get the current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="bottom-navbar">
    <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <i class='bx bxs-dashboard'></i>
        <span>Dashboard</span>
    </a>
    <a href="measurements.php" class="<?php echo ($current_page == 'measurements.php') ? 'active' : ''; ?>">
        <i class='bx bx-ruler'></i>
        <span>Measurements</span>
    </a>
    <a href="styles.php" class="<?php echo ($current_page == 'styles.php') ? 'active' : ''; ?>">
        <i class='bx bxs-t-shirt'></i>
        <span>Styles</span>
    </a>
    <a href="finance.php" class="<?php echo ($current_page == 'finance.php') ? 'active' : ''; ?>">
        <i class='bx bx-money-withdraw'></i>
        <span>Finance</span>
    </a>
    <a href="receipts.php" class="<?php echo ($current_page == 'receipts.php') ? 'active' : ''; ?>">
        <i class='bx bx-receipt'></i>
        <span>Receipts</span>
    </a>
    <a href="logout.php">
        <i class='bx bx-log-out'></i>
        <span>Logout</span>
    </a>
</nav>
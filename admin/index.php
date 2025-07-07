<?php
// admin/index.php - Admin Dashboard
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/functions.php';
require_admin_login(); // Ensure user is logged in

require_once 'includes/admin_header.php'; // Consistent header for admin panel
?>

<div class="admin-main-content">
    <header>
        <h1>Admin Dashboard</h1>
        <div class="admin-user-info">
            <span class="username">Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</span>
            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </header>

    <section class="dashboard-overview">
        <div class="card">
            <div class="card-header">
                <h5>Site Overview</h5>
            </div>
            <div class="card-body">
                <p>Welcome to the admin panel. From here you can manage properties, users, and site settings.</p>

                <div class="dashboard-stats">
                    <div class="stat-item">
                        <h4>Total Properties</h4>
                        <p id="total-properties">Loading...</p> <?php // Placeholder for dynamic count ?>
                    </div>
                    <div class="stat-item">
                        <h4>Properties for Sale</h4>
                        <p id="properties-for-sale">Loading...</p> <?php // Placeholder for dynamic count ?>
                    </div>
                    <div class="stat-item">
                        <h4>Properties for Rent</h4>
                        <p id="properties-for-rent">Loading...</p> <?php // Placeholder for dynamic count ?>
                    </div>
                </div>
                <p class="mt-3">
                    <a href="properties/" class="btn btn-primary">Manage Properties</a>
                    <a href="property_types/" class="btn btn-info">Manage Property Types</a> <?php // Future link ?>
                    <a href="locations/" class="btn btn-info">Manage Locations</a> <?php // Future link ?>
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5>Quick Actions</h5>
            </div>
            <div class="card-body">
                <a href="properties/create.php" class="btn btn-success">Add New Property</a>
                <a href="users/create.php" class="btn btn-secondary">Add New Admin User</a> <?php // Future link ?>
            </div>
        </div>

    </section>
</div>

<style>
/* Specific styles for dashboard items if not in admin_style.css */
.dashboard-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 20px;
}
.stat-item {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    border: 1px solid #e3e6f0;
    flex-basis: calc(33.333% - 20px); /* Adjust for gap */
    box-shadow: 0 .1rem .5rem rgba(0,0,0,.075);
}
.stat-item h4 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 1.1em;
    color: #007bff;
}
.stat-item p {
    font-size: 1.5em;
    font-weight: bold;
    margin-bottom: 0;
}

@media (max-width: 992px) {
    .stat-item {
        flex-basis: calc(50% - 10px); /* Two items per row */
    }
}
@media (max-width: 576px) {
    .stat-item {
        flex-basis: 100%; /* One item per row */
    }
}
</style>

<?php
// Placeholder for fetching stats - this would typically be done via PHP queries
// For example:
// require_once '../includes/db_connect.php';
// $totalPropsQuery = $mysqli->query("SELECT COUNT(*) as count FROM properties");
// $totalProps = $totalPropsQuery->fetch_assoc()['count'];
// echo "<script>document.getElementById('total-properties').textContent = '{$totalProps}';</script>";
// Similar for 'for_sale' and 'for_rent'
?>

<?php
require_once 'includes/admin_footer.php'; // Consistent footer
?>

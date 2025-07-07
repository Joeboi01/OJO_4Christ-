<?php
// templates/header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start(); // Start session for potential messages or user-specific content later
}
require_once __DIR__ . '/../includes/config.php'; // Site-wide configurations
require_once __DIR__ . '/../includes/db_connect.php'; // Database connection
require_once __DIR__ . '/../includes/functions.php'; // Helper functions

// Fetch site settings (e.g., site title)
$site_title = "Real Estate Pro"; // Default
$stmt_settings = $mysqli->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key = 'site_title'");
if ($stmt_settings && $row = $stmt_settings->fetch_assoc()) {
    $site_title = htmlspecialchars($row['setting_value']);
}

// Determine active page for navigation highlighting
$current_public_page = basename($_SERVER['PHP_SELF']);

function is_public_active($page) {
    global $current_public_page;
    return $current_public_page == $page;
}

// Base URL for cleaner links - adjust if your site is in a subdirectory
$base_url = rtrim(dirname($_SERVER_SCRIPT_NAME), '/\\') . '/';
if ($base_url === '//' || $base_url === '/./') $base_url = '/'; // Handle root directory case

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $site_title; ?><?php if (isset($page_title)) echo " - " . htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/style.css"> <!-- Main public stylesheet -->
    <!-- You might add other global CSS like Bootstrap or a CSS framework here -->
    <!-- Example: <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"> -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/responsive.css"> <!-- Custom responsive styles -->

    <!-- Add any other common head elements: favicons, meta tags, etc. -->
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="logo">
                <a href="<?php echo $base_url; ?>index.php"><?php echo $site_title; ?></a>
            </div>
            <nav class="main-navigation">
                <ul>
                    <li><a href="<?php echo $base_url; ?>index.php" class="<?php if(is_public_active('index.php')) echo 'active'; ?>">Home</a></li>
                    <li><a href="<?php echo $base_url; ?>properties.php" class="<?php if(is_public_active('properties.php')) echo 'active'; ?>">Properties</a></li>
                    <li><a href="<?php echo $base_url; ?>about.php" class="<?php if(is_public_active('about.php')) echo 'active'; ?>">About Us</a></li>
                    <li><a href="<?php echo $base_url; ?>contact.php" class="<?php if(is_public_active('contact.php')) echo 'active'; ?>">Contact</a></li>
                    <!-- Potential future links: Blog, Services, etc. -->
                    <!-- Example Admin Link (only show if admin is logged in, or remove for public) -->
                    <?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                        <li><a href="<?php echo $base_url; ?>admin/index.php">Admin Panel</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="header-actions">
                <!-- Example: Login/Register button or user profile link -->
                <!-- <a href="#" class="btn btn-primary">Post Property</a> -->
            </div>
             <button class="mobile-nav-toggle" aria-label="Toggle navigation">&#9776;</button>
        </div>
    </header>

    <main class="site-main">
        <!-- Page specific content will be injected here -->

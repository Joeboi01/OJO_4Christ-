<?php
// admin/includes/admin_header.php
// This header is included at the top of all admin pages (except login).
// It assumes session is already started and user is authenticated if required by the page.

if (session_status() == PHP_SESSION_NONE && !defined('LOGIN_PAGE')) {
    // If not on login page and session not started, start it.
    // login.php handles its own session start.
    session_start();
}

// Determine the current page for active link highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

function is_active($page_name, $dir_name = null) {
    global $current_page, $current_dir;
    if ($dir_name) {
        return ($current_page == $page_name && $current_dir == $dir_name);
    }
    // If dir_name is not provided, check only page_name (useful for top-level admin files like index.php)
    // and ensure we are not in a subdirectory unless explicitly stated
    return ($current_page == $page_name && ($current_dir == 'admin' || $current_dir == ''));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Real Estate Pro</title>
    <link rel="stylesheet" href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>css/admin_style.css">
    <!-- Add any other common admin head elements here (e.g., FontAwesome) -->
    <!-- Example for FontAwesome if you decide to use it: -->
    <!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"> -->
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <h3>Real Estate Admin</h3>
            <ul>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>index.php"
                       class="<?php if(is_active('index.php')) echo 'active'; ?>">
                       Dashboard
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>properties/"
                       class="<?php if(is_active('index.php', 'properties') || is_active('create.php', 'properties') || is_active('edit.php', 'properties')) echo 'active'; ?>">
                       Properties
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>property_types/"
                       class="<?php if(is_active('index.php', 'property_types')) echo 'active'; ?>">
                       Property Types
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>locations/"
                       class="<?php if(is_active('index.php', 'locations')) echo 'active'; ?>">
                       Locations
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>amenities/"
                       class="<?php if(is_active('index.php', 'amenities')) echo 'active'; ?>">
                       Amenities
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>users/"
                       class="<?php if(is_active('index.php', 'users') || is_active('create.php', 'users') || is_active('edit.php', 'users')) echo 'active'; ?>">
                       Admin Users
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>settings/"
                       class="<?php if(is_active('index.php', 'settings')) echo 'active'; ?>">
                       Site Settings
                    </a>
                </li>
                <li>
                    <a href="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>logout.php">Logout</a>
                </li>
            </ul>
        </aside>
        <main class="admin-main-content-wrapper"> <!-- Wrapper for main content -->
        <?php // Main content of each page will go here ?>

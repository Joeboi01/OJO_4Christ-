<?php
// Database Connection Script - includes/db_connect.php

// Define database connection parameters
// In a production environment, consider using environment variables
// or a configuration file outside the web root for security.
define('DB_SERVER', 'localhost'); // or your database server IP/hostname
define('DB_USERNAME', 'your_db_user');    // Replace with your database username
define('DB_PASSWORD', 'your_db_password');  // Replace with your database password
define('DB_NAME', 'real_estate_db'); // The database name we defined in database_schema.sql

// Attempt to connect to MySQL database
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($mysqli === false || $mysqli->connect_error) {
    // If connection fails, display an error message and terminate the script.
    // In a production environment, you might want to log this error instead of displaying it directly.
    error_log("Database connection failed: " . $mysqli->connect_error);
    die("ERROR: Could not connect to the database. Please try again later.");
}

// Set the character set to utf8mb4 (recommended for modern applications)
if (!$mysqli->set_charset("utf8mb4")) {
    error_log("Error loading character set utf8mb4: " . $mysqli->error);
    // You might want to handle this more gracefully depending on your application's needs
}

// Optional: You can include a global function here to easily close the connection if needed,
// though MySQLi connections are often automatically closed when the script ends.
/*
function db_close() {
    global $mysqli;
    if ($mysqli) {
        $mysqli->close();
    }
}
*/

// The $mysqli object is now available for use in other scripts that include this file.
// Example usage in another file:
// require_once 'includes/db_connect.php';
// $result = $mysqli->query("SELECT * FROM properties");
// ...
?>

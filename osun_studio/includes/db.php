<?php
/*
* --------------------------------------------------------------------------
* DATABASE CONFIGURATION
* --------------------------------------------------------------------------
*
* This file contains the configuration for the database connection.
* Please fill in your database credentials below.
*
*/

// Database credentials
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Your DB username
define('DB_PASSWORD', ''); // Your DB password
define('DB_NAME', 'osun_studio');

// Attempt to connect to MySQL database
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($mysqli === false) {
    die("ERROR: Could not connect. " . $mysqli->connect_error);
}

// Set character set to utf8
$mysqli->set_charset("utf8");
?>
<?php
// General helper functions - includes/functions.php

/**
 * Sanitize user input to prevent XSS and other attacks.
 *
 * @param string $data The input data to sanitize.
 * @return string The sanitized data.
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generates a URL-friendly slug from a string.
 *
 * @param string $text The string to convert to a slug.
 * @param string $divider The character to use as a word separator.
 * @return string The generated slug.
 */
function generate_slug($text, $divider = '-') {
  // Remove apostrophes
  $text = str_replace("'", "", $text);
  // Replace non-letter or non-digit characters with divider
  $text = preg_replace('~[^\pL\d]+~u', $divider, $text);
  // Transliterate
  $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
  // Remove unwanted characters
  $text = preg_replace('~[^-\w]+~', '', $text);
  // Trim
  $text = trim($text, $divider);
  // Remove duplicate dividers
  $text = preg_replace('~-+~', $divider, $text);
  // Lowercase
  $text = strtolower($text);
  if (empty($text)) {
    return 'n-a-' . substr(md5(time()), 0, 6); // Return a unique slug if empty
  }
  return $text;
}

/**
 * Checks if the admin user is logged in.
 * Redirects to login page if not.
 * Call this at the beginning of any admin page that requires authentication.
 */
function require_admin_login() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start(); // Ensure session is started
    }
    if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
        // Store the requested URL in session to redirect after login
        if (!empty($_SERVER['REQUEST_URI'])) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        }
        header("location: login.php"); // Assuming login.php is in the same directory (e.g., /admin/)
        exit;
    }
}

/**
 * Helper function to securely hash passwords.
 *
 * @param string $password The password to hash.
 * @return string The hashed password or false on failure.
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Helper function to verify a password against a hash.
 *
 * @param string $password The password to verify.
 * @param string $hashed_password The stored hashed password.
 * @return bool True if the password matches, false otherwise.
 */
function verify_password($password, $hashed_password) {
    return password_verify($password, $hashed_password);
}

/**
 * Redirects to a specified URL.
 *
 * @param string $url The URL to redirect to.
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Displays a formatted var_dump for easier debugging.
 *
 * @param mixed $variable The variable to dump.
 * @param bool $die Whether to terminate the script after dumping.
 */
function debug_dump($variable, $die = true) {
    echo '<pre>';
    var_dump($variable);
    echo '</pre>';
    if ($die) {
        die();
    }
}

// You can add more helper functions here as needed, for example:
// - Date formatting
// - String truncation
// - Pagination helpers
// - File upload helpers

?>

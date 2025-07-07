<?php
// admin/properties/delete_property.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

require_admin_login();

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $_SESSION['error_message'] = "Invalid property ID specified.";
    redirect('index.php');
}

$property_id = (int)$_GET['id'];

// Optional: Check if the property exists before attempting to delete
// This also helps prevent direct access with non-existent IDs causing issues,
// though foreign key constraints on `property_images` and `property_amenities`
// with ON DELETE CASCADE will handle related data.

$check_sql = "SELECT id, title FROM properties WHERE id = ?";
if ($check_stmt = $mysqli->prepare($check_sql)) {
    $check_stmt->bind_param("i", $property_id);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows === 0) {
        $_SESSION['error_message'] = "Property with ID {$property_id} not found.";
        $check_stmt->close();
        redirect('index.php');
    }
    $check_stmt->close();
} else {
    $_SESSION['error_message'] = "Error checking property: " . $mysqli->error;
    redirect('index.php');
}

// Proceed with deletion
// Note: `property_images` and `property_amenities` should have ON DELETE CASCADE
// in their foreign key constraints, so they will be deleted automatically.
// If not, you would need to delete them manually here first.
// Also, actual image files on the server for `property_images` are not deleted by this DB operation.
// File deletion would require additional PHP logic.

$sql = "DELETE FROM properties WHERE id = ?";
if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("i", $property_id);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['success_message'] = "Property (ID: {$property_id}) and its associated data (images, amenities) deleted successfully.";
            // TODO: Add logic here to delete actual image files from the server.
            // 1. Fetch image paths from `property_images` for this `property_id` BEFORE deleting the property record.
            // 2. Loop through paths and use `unlink()` to delete files.
        } else {
            $_SESSION['error_message'] = "Property (ID: {$property_id}) could not be deleted or was already deleted.";
        }
    } else {
        $_SESSION['error_message'] = "Error deleting property: " . $stmt->error;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error preparing delete statement: " . $mysqli->error;
}

redirect('index.php');
?>

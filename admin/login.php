<?php
session_start();
require_once '../includes/db_connect.php'; // Adjust path as necessary
require_once '../includes/functions.php';   // For helper functions like sanitize

// If already logged in, redirect to admin dashboard
if (isset($_SESSION['admin_user_id']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

$login_error = '';
$username = ''; // Retain username on failed attempt

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["username"]))) {
        $login_error = "Please enter username.";
    } else {
        $username = sanitize_input($_POST["username"]); // Sanitize for re-display and SQL
    }

    if (empty(trim($_POST["password"]))) {
        $login_error = "Please enter your password.";
    } else {
        $password = $_POST["password"]; // Do not sanitize password before verification with password_verify
    }

    if (empty($login_error)) {
        $sql = "SELECT id, username, password FROM users WHERE username = ?";

        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param("s", $param_username);
            $param_username = $username;

            if ($stmt->execute()) {
                $stmt->store_result();

                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($id, $db_username, $hashed_password);
                    if ($stmt->fetch()) {
                        // Verify password
                        // Note: The sample password in database_schema.sql is '$2y$10$examplehashedpassword'
                        // This hash is for the password "adminpassword".
                        // You should generate your own hash for a secure password.
                        if (password_verify($password, $hashed_password)) {
                            // Password is correct, so start a new session
                            session_regenerate_id(true); // Regenerate session ID for security, delete old session
                            $_SESSION["admin_logged_in"] = true;
                            $_SESSION["admin_user_id"] = $id;
                            $_SESSION["admin_username"] = $db_username;

                            // Redirect to admin dashboard
                            header("location: index.php");
                            exit;
                        } else {
                            // Password is not valid
                            $login_error = "The password you entered was not valid.";
                        }
                    }
                } else {
                    // Username doesn't exist
                    $login_error = "No account found with that username.";
                }
            } else {
                $login_error = "Oops! Something went wrong executing query. Please try again later.";
                error_log("Admin Login Execute Error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $login_error = "Oops! Database error preparing statement. Please try again later.";
            error_log("Admin Login Prepare Error: " . $mysqli->error);
        }
    }
    // $mysqli->close(); // Connection closed automatically at script end
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Real Estate</title>
    <!-- Using a more specific path for admin CSS if needed, or a general one -->
    <link rel="stylesheet" href="../css/admin_style.css"> <!-- Let's assume an admin_style.css for admin area -->
    <style>
        /* Basic inline styles for login page if admin_style.css is not yet created */
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-container { background-color: #fff; padding: 35px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); width: 100%; max-width: 360px; }
        .login-container h2 { text-align: center; margin-bottom: 25px; color: #333; font-size: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; color: #555; font-weight: bold; font-size: 14px; }
        .form-group input[type="text"],
        .form-group input[type="password"] { width: 100%; padding: 12px; border: 1px solid #ccd0d5; border-radius: 5px; box-sizing: border-box; font-size: 16px; }
        .form-group input[type="text"]:focus,
        .form-group input[type="password"]:focus { border-color: #007bff; box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25); outline: none; }
        .btn-login { background-color: #007bff; color: white; padding: 12px 15px; border: none; border-radius: 5px; cursor: pointer; width: 100%; font-size: 16px; font-weight: bold; }
        .btn-login:hover { background-color: #0056b3; }
        .error-message { color: #d93025; text-align: center; margin-bottom: 15px; font-size: 0.9em; padding: 8px; border: 1px solid #f5c6cb; border-radius: 4px; background-color: #f8d7da; }
        /* Ensure this path is correct or create the file */
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Admin Panel Login</h2>
        <?php if (!empty($login_error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($login_error); ?></p>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($username); ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn-login">Login</button>
            </div>
        </form>
    </div>
</body>
</html>

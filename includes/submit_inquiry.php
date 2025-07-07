<?php
// includes/submit_inquiry.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php'; // For sanitize_input
// No direct db_connect needed unless logging inquiries to DB

// Define a base URL for redirection if not already set (e.g. direct access to script)
$base_url_fallback = '/'; // Adjust if your site root is different or in a subfolder
if (isset($_SERVER['HTTP_HOST'])) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    $script_dir = rtrim(dirname($_SERVER_SCRIPT_NAME), '/\\');
    $base_url_fallback = $protocol . $host . $script_dir . '/../'; // Assuming includes is one level down
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_inquiry'])) {

    // Sanitize inputs
    $property_id = filter_var($_POST['property_id'] ?? '', FILTER_VALIDATE_INT);
    $property_slug = sanitize_input($_POST['property_slug'] ?? 'unknown-property'); // For redirect
    $property_title = sanitize_input($_POST['property_title'] ?? 'N/A');
    $recipient_email = filter_var($_POST['recipient_email'] ?? '', FILTER_VALIDATE_EMAIL);

    $user_name = sanitize_input($_POST['name'] ?? '');
    $user_email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $user_phone = sanitize_input($_POST['phone'] ?? ''); // Optional
    $user_message = sanitize_input($_POST['message'] ?? '');

    $errors = [];

    // Validation
    if (empty($user_name)) {
        $errors[] = "Your name is required.";
    }
    if (empty($user_email) || !$user_email) {
        $errors[] = "A valid email address is required.";
    }
    if (empty($user_message)) {
        $errors[] = "Message cannot be empty.";
    }
    if (empty($property_id)) {
        $errors[] = "Property information is missing.";
    }
    if (empty($recipient_email)) { // This is the agent's/contact's email
        // Fallback to a site admin email if property contact email is missing
        // This should be configured in site_settings or a config file
        $recipient_email = 'site_admin@example.com'; // Replace with actual admin/default email
        // Log this occurrence if it happens often
        error_log("Recipient email missing for inquiry on property ID: {$property_id}. Falling back to admin.");
    }


    if (empty($errors)) {
        // Prepare email
        $to = $recipient_email;
        $subject = "Property Inquiry: " . $property_title . " (ID: " . $property_id . ")";

        $email_body = "You have received a new inquiry for the property: '" . $property_title . "' (ID: " . $property_id . ").\n\n";
        $email_body .= "Property Link: " . $base_url_fallback . "property_detail.php?slug=" . $property_slug . "\n\n";
        $email_body .= "From: " . $user_name . "\n";
        $email_body .= "Email: " . $user_email . "\n";
        if (!empty($user_phone)) {
            $email_body .= "Phone: " . $user_phone . "\n";
        }
        $email_body .= "\nMessage:\n" . $user_message . "\n\n";
        $email_body .= "---\nThis email was sent from the inquiry form on your website.";

        $headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'example.com') . "\r\n"; // Use a no-reply from your domain
        $headers .= "Reply-To: " . $user_email . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        // Send email
        // Note: mail() function's success doesn't guarantee email delivery.
        // For production, a robust email library (PHPMailer, Symfony Mailer) is recommended.
        if (mail($to, $subject, $email_body, $headers)) {
            $_SESSION['success_message_public'] = "Your inquiry has been sent successfully! We will get back to you shortly.";

            // Optional: Send a confirmation email to the user
            $user_subject = "Your Property Inquiry for: " . $property_title;
            $user_email_body = "Dear " . $user_name . ",\n\nThank you for your inquiry about the property: '" . $property_title . "'.\n";
            $user_email_body .= "We have received your message and will contact you soon.\n\n";
            $user_email_body .= "Your message was:\n----------------------\n" . $user_message . "\n----------------------\n\n";
            $user_email_body .= "Regards,\nThe Team"; // Replace with site name
            $user_headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'example.com') . "\r\n";
            @mail($user_email, $user_subject, $user_email_body, $user_headers); // Suppress errors for user confirmation

        } else {
            $_SESSION['error_message_public'] = "Sorry, there was an error sending your inquiry. Please try again later or contact us directly.";
            error_log("Mail sending failed for inquiry to {$to} from {$user_email} for property {$property_id}");
        }
    } else {
        // Store errors in session to display on the form page
        $_SESSION['inquiry_errors'] = $errors;
        $_SESSION['inquiry_form_data'] = $_POST; // Repopulate form
        $_SESSION['error_message_public'] = "Please correct the errors in the form: " . implode(" ", $errors);
    }

    // Redirect back to the property detail page
    $redirect_url = $base_url_fallback . 'property_detail.php?slug=' . urlencode($property_slug);
    header("Location: " . $redirect_url);
    exit;

} else {
    // If accessed directly or not via POST
    $_SESSION['error_message_public'] = "Invalid access to inquiry submission.";
    $redirect_url = $base_url_fallback . 'index.php';
    header("Location: " . $redirect_url);
    exit;
}
?>

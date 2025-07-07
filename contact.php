<?php
// contact.php - Contact Us Page

$page_title = "Contact Us";
require_once 'templates/header.php'; // Includes functions.php

// Handle Contact Form Submission
$contact_form_success = null;
$contact_form_error = null;
$form_data = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

// Attempt to get admin/contact email from site settings
$default_recipient_email = 'admin@example.com'; // Hardcoded fallback
$settings_email_query = $mysqli->query("SELECT setting_value FROM site_settings WHERE setting_key = 'admin_email' LIMIT 1");
if ($settings_email_query && $row = $settings_email_query->fetch_assoc()) {
    if (filter_var($row['setting_value'], FILTER_VALIDATE_EMAIL)) {
        $default_recipient_email = $row['setting_value'];
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_contact_form'])) {
    $form_data['name'] = sanitize_input($_POST['name'] ?? '');
    $form_data['email'] = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $form_data['subject'] = sanitize_input($_POST['subject'] ?? 'Website Inquiry');
    $form_data['message'] = sanitize_input($_POST['message'] ?? '');

    $errors = [];
    if (empty($form_data['name'])) $errors[] = "Name is required.";
    if (empty($form_data['email'])) $errors[] = "A valid email is required.";
    if (empty($form_data['message'])) $errors[] = "Message is required.";

    if (empty($errors)) {
        $to = $default_recipient_email;
        $email_subject = "Website Contact: " . $form_data['subject'];

        $email_body = "You have received a new message from your website contact form.\n\n";
        $email_body .= "------------------------------------------------------------\n";
        $email_body .= "Sender Information:\n";
        $email_body .= "------------------------------------------------------------\n";
        $email_body .= "Name:    " . $form_data['name'] . "\n";
        $email_body .= "Email:   " . $form_data['email'] . "\n";
        $email_body .= "Subject: " . $form_data['subject'] . "\n\n";
        $email_body .= "------------------------------------------------------------\n";
        $email_body .= "Message:\n";
        $email_body .= "------------------------------------------------------------\n";
        $email_body .= $form_data['message'] . "\n\n";
        $email_body .= "------------------------------------------------------------\n";
        $email_body .= "Sent at: " . date('Y-m-d H:i:s') . "\n";

        $headers = "From: noreply@" . ($_SERVER['HTTP_HOST'] ?? 'realestatepro.com') . "\r\n";
        $headers .= "Reply-To: " . $form_data['email'] . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";


        if (mail($to, $email_subject, $email_body, $headers)) {
            $contact_form_success = "Thank you for your message! We will get back to you as soon as possible.";
            $form_data = ['name' => '', 'email' => '', 'subject' => '', 'message' => '']; // Clear form
        } else {
            $contact_form_error = "We encountered an issue sending your message. Please try again later, or use one of the alternative contact methods listed.";
            error_log("Contact form mail() failed. To: $to, Subject: $email_subject");
        }
    } else {
        $error_list_html = "<ul><li>" . implode("</li><li>", $errors) . "</li></ul>";
        $contact_form_error = "Please correct the errors below: {$error_list_html}";
    }
}
?>

<div class="page-header">
    <div class="container">
        <h1><?php echo htmlspecialchars($page_title); ?></h1>
        <p>We're here to help! Reach out with any questions or to discuss your property needs.</p>
    </div>
</div>

<div class="container section-padding">
    <div class="row">
        <div class="col-lg-7 col-md-6 contact-form-column mb-4 mb-md-0">
            <h3 class="section-subtitle">Send Us a Message</h3>
            <?php if ($contact_form_success): ?>
                <div class="alert alert-success" role="alert"><?php echo $contact_form_success; ?></div>
            <?php endif; ?>
            <?php if ($contact_form_error): ?>
                <div class="alert alert-danger" role="alert"><?php echo $contact_form_error; ?></div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="contact-form modern-form">
                <div class="form-group">
                    <label for="contact_name">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="contact_name" class="form-control" value="<?php echo htmlspecialchars($form_data['name']); ?>" required aria-describedby="nameHelp">
                    <small id="nameHelp" class="form-text text-muted visually-hidden">Please enter your full name.</small>
                </div>
                <div class="form-group">
                    <label for="contact_email">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="contact_email" class="form-control" value="<?php echo htmlspecialchars($form_data['email']); ?>" required aria-describedby="emailHelp">
                     <small id="emailHelp" class="form-text text-muted visually-hidden">We'll never share your email with anyone else.</small>
                </div>
                <div class="form-group">
                    <label for="contact_subject">Subject</label>
                    <input type="text" name="subject" id="contact_subject" class="form-control" value="<?php echo htmlspecialchars($form_data['subject']); ?>" aria-describedby="subjectHelp">
                    <small id="subjectHelp" class="form-text text-muted visually-hidden">What is your message about?</small>
                </div>
                <div class="form-group">
                    <label for="contact_message">Message <span class="text-danger">*</span></label>
                    <textarea name="message" id="contact_message" class="form-control" rows="5" required aria-describedby="messageHelp"><?php echo htmlspecialchars($form_data['message']); ?></textarea>
                    <small id="messageHelp" class="form-text text-muted visually-hidden">Please write your message here.</small>
                </div>
                <button type="submit" name="submit_contact_form" class="btn btn-primary btn-lg">Send Message</button>
            </form>
        </div>

        <div class="col-lg-5 col-md-6 contact-info-column">
            <h3 class="section-subtitle">Our Contact Details</h3>
            <p>You can also reach us directly through the following channels:</p>
            <ul class="contact-details-list">
                <li>
                    <i class="icon-location-pin"></i>
                    <div>
                        <strong>Office Address:</strong><br>
                        123 Property Avenue, Suite 200<br>
                        Real Estate City, RC 12345, Nation
                    </div>
                </li>
                <li>
                    <i class="icon-phone"></i>
                    <div>
                        <strong>Phone Support:</strong><br>
                        <a href="tel:+1234567890">(123) 456-7890</a>
                    </div>
                </li>
                <li>
                    <i class="icon-envelope"></i>
                     <div>
                        <strong>General Inquiries:</strong><br>
                        <a href="mailto:<?php echo htmlspecialchars($default_recipient_email); ?>"><?php echo htmlspecialchars($default_recipient_email); ?></a>
                    </div>
                </li>
                <li>
                    <i class="icon-clock"></i>
                    <div>
                        <strong>Business Hours:</strong><br>
                        Mon - Fri: 9:00 AM - 5:30 PM<br>
                        Saturday: 10:00 AM - 2:00 PM (By Appointment)<br>
                        Sunday & Holidays: Closed
                    </div>
                </li>
            </ul>

            <h4 class="mt-4 section-minititle">Connect With Us</h4>
            <div class="social-media-links-contact">
                <a href="#" aria-label="Facebook" class="social-icon" title="Facebook"><i class="icon-facebook"></i></a>
                <a href="#" aria-label="Twitter" class="social-icon" title="Twitter"><i class="icon-twitter"></i></a>
                <a href="#" aria-label="Instagram" class="social-icon" title="Instagram"><i class="icon-instagram"></i></a>
                <a href="#" aria-label="LinkedIn" class="social-icon" title="LinkedIn"><i class="icon-linkedin"></i></a>
            </div>
        </div>
    </div>

    <div class="contact-map-section mt-5 pt-5 border-top" id="location-map">
        <h2 class="section-title">Find Us On The Map</h2>
        <div id="contactUsMapEmbed" style="height: 450px; width: 100%; background-color: #f0f0f0; border-radius: 8px; border: 1px solid #ddd;">
            <!-- Leaflet map will be initialized here -->
        </div>
        <?php
        $contact_map_lat = "40.712776"; // Example: New York City Hall
        $contact_map_lng = "-74.005974";
        $map_office_title = htmlspecialchars($GLOBALS['site_title'] ?? 'Our Main Office');
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof L !== 'undefined' && document.getElementById('contactUsMapEmbed')) {
                var contactMap = L.map('contactUsMapEmbed').setView([<?php echo $contact_map_lat; ?>, <?php echo $contact_map_lng; ?>], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(contactMap);
                var officeMarker = L.marker([<?php echo $contact_map_lat; ?>, <?php echo $contact_map_lng; ?>]).addTo(contactMap);
                officeMarker.bindPopup("<b><?php echo addslashes($map_office_title); ?></b><br>123 Property Avenue.").openPopup();
            } else if (document.getElementById('contactUsMapEmbed')) {
                 console.warn('Leaflet library not loaded for contact page map.');
                 document.getElementById('contactUsMapEmbed').innerHTML = '<p style="text-align:center;padding:30px;">Map functionality requires the Leaflet library. It might not be loaded.</p>';
            }
        });
        </script>
    </div>
</div>
<style>
    .section-subtitle { font-size: 1.6rem; margin-bottom: 20px; color: #333; }
    .section-minititle { font-size: 1.2rem; margin-top: 25px; margin-bottom: 10px; color: #555; }

    .modern-form .form-group label { font-weight: 500; color: #454545; }
    .modern-form .form-control {
        border-radius: 0.3rem;
        border: 1px solid #ced4da; /* Softer border */
        padding: 0.6rem 0.85rem; /* Slightly more padding */
        transition: all 0.3s ease-in-out;
    }
    .modern-form .form-control:focus {
        border-color: #007bff;
        box-shadow: 0 0 0 0.2rem rgba(0,123,255,.2); /* Softer focus shadow */
    }
    .modern-form .btn-primary { padding: 0.7rem 1.5rem; font-size: 1.05rem; }
    .visually-hidden { /* For Bootstrap-like sr-only if not using full framework */
        position: absolute!important; height: 1px; width: 1px; overflow: hidden; clip: rect(1px,1px,1px,1px); white-space: nowrap;
    }
    .text-danger { color: #dc3545 !important; }

    .contact-info-column .contact-details-list { list-style: none; padding-left: 0; }
    .contact-info-column .contact-details-list li { display: flex; align-items: flex-start; margin-bottom: 18px; font-size: 1rem; line-height: 1.6; }
    .contact-info-column .contact-details-list li i {
        font-size: 1.5em; color: #007bff; margin-right: 18px; margin-top: 2px; width: 25px; text-align: center;
    }
    .contact-info-column .contact-details-list li strong { display: block; margin-bottom: 4px; font-weight: 600; color: #333; }
    .contact-info-column .contact-details-list li a { color: #007bff; text-decoration: none; }
    .contact-info-column .contact-details-list li a:hover { text-decoration: underline; }

    .social-media-links-contact .social-icon {
        font-size: 1.6rem; /* Placeholder */
        color: #007bff;
        margin-right: 18px;
        text-decoration: none;
        transition: color 0.2s;
    }
    .social-media-links-contact .social-icon:hover { color: #0056b3; }
    .icon-clock:before { content: "🕒"; }
    .icon-instagram:before { content: "IG"; font-weight:bold; }
    .icon-linkedin:before { content: "in"; font-weight:bold; }

    .contact-map-section { margin-top: 40px; padding-top: 30px; border-top: 1px solid #e9ecef; }
</style>

<?php
require_once 'templates/footer.php';
?>

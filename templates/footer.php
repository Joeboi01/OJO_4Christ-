<?php
// templates/footer.php

// Base URL for cleaner links - ensure it's available or recalculate if necessary
// This ensures $base_url is available if footer is somehow included without header setting it first (unlikely but safe)
if (!isset($base_url)) {
    $base_url = rtrim(dirname($_SERVER_SCRIPT_NAME), '/\\') . '/';
    if ($base_url === '//' || $base_url === '/./') $base_url = '/'; // Handle root directory case
}

// Ensure $site_title is available for the copyright, defaulting if not set by header.php
$site_name_for_footer = $GLOBALS['site_title'] ?? 'Real Estate Pro';

?>
    </main> <!-- Closes site-main from header.php -->

    <footer class="site-footer">
        <div class="container">
            <div class="footer-widgets-area"> <?php // Wrapper for multiple widgets ?>
                <div class="footer-widget">
                    <h4>About <?php echo htmlspecialchars($site_name_for_footer); ?></h4>
                    <p>Your premier destination for finding dream homes and ideal investment properties. We are committed to providing exceptional service and expertise.</p>
                    <!-- Link to about page -->
                    <p><a href="<?php echo $base_url; ?>about.php">Learn more about us...</a></p>
                </div>

                <div class="footer-widget">
                    <h4>Navigation</h4>
                    <ul>
                        <li><a href="<?php echo $base_url; ?>index.php">Home</a></li>
                        <li><a href="<?php echo $base_url; ?>properties.php">Properties</a></li>
                        <li><a href="<?php echo $base_url; ?>properties.php?status=for_sale">For Sale</a></li>
                        <li><a href="<?php echo $base_url; ?>properties.php?status=for_rent">For Rent</a></li>
                        <li><a href="<?php echo $base_url; ?>contact.php">Contact Us</a></li>
                        <li><a href="#">Blog</a></li> <?php // Placeholder ?>
                    </ul>
                </div>

                <div class="footer-widget">
                    <h4>Contact Info</h4>
                    <address>
                        123 Property Lane, Suite 100<br>
                        Realty City, RC 90210<br>
                        Phone: <a href="tel:+1234567890">(123) 456-7890</a><br>
                        Email: <a href="mailto:info@example.com">info@<?php echo strtolower(str_replace(' ', '', $site_name_for_footer)); ?>.com</a>
                    </address>
                    <!-- Social Media Icons Placeholder -->
                    <div class="social-media-links">
                        <a href="#" aria-label="Facebook"><i class="icon-facebook"></i></a>
                        <a href="#" aria-label="Twitter"><i class="icon-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="icon-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="icon-linkedin"></i></a>
                    </div>
                </div>

                <div class="footer-widget">
                    <h4>Newsletter Signup</h4>
                    <p>Stay updated with the latest listings and real estate news.</p>
                    <form class="newsletter-form" action="#" method="POST">
                        <input type="email" name="newsletter_email" placeholder="Enter your email" required>
                        <button type="submit" class="btn btn-primary">Subscribe</button>
                    </form>
                </div>
            </div>

            <div class="site-info">
                <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($site_name_for_footer); ?>. All Rights Reserved. </p>
                <p class="footer-credits">
                    <a href="#">Privacy Policy</a> | <a href="#">Terms of Use</a>
                    <?php // Optional: Designed by ... ?>
                </p>
            </div>
        </div>
    </footer>

    <script src="<?php echo $base_url; ?>js/script.js"></script>
    <!-- Other global JS files can be added here -->
    <!-- Example for a lightbox or slider JS if used globally -->
    <!-- <script src="<?php echo $base_url; ?>js/lightbox.min.js"></script> -->

    <?php
    // Close database connection (good practice, though PHP often handles this at script end)
    if (isset($mysqli) && $mysqli instanceof mysqli && $mysqli->thread_id) {
        $mysqli->close();
    }
    ?>
</body>
</html>

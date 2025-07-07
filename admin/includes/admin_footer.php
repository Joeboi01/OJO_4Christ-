<?php
// admin/includes/admin_footer.php
// This footer is included at the bottom of all admin pages.
?>
        </main> <!-- Closes admin-main-content-wrapper from admin_header.php -->
    </div> <!-- Closes admin-container from admin_header.php -->

    <!-- You can include common JavaScript files for the admin panel here -->
    <!-- <script src="<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>js/admin_script.js"></script> -->

    <script>
        // Small script to ensure active link highlighting works well,
        // especially if sub-pages don't perfectly match the main link.
        // This is a more robust way for complex active states if needed.
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarLinks = document.querySelectorAll('.admin-sidebar ul li a');
            const currentPath = window.location.pathname;

            sidebarLinks.forEach(link => {
                const linkPath = new URL(link.href).pathname;
                // More robust check: if current path starts with the link's path
                // This helps if link is to /admin/properties/ and current page is /admin/properties/edit.php
                if (currentPath.startsWith(linkPath) && linkPath !== '/' && linkPath !== '/admin/') {
                     // Avoid making both Dashboard and a sub-item active if path is just /admin/
                    if (linkPath === "<?php echo str_repeat('../', substr_count(rtrim($_SERVER['REQUEST_URI'], '/'), '/admin/') > 0 ? substr_count(rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'), '/') -1 : 0); ?>index.php" && currentPath !== linkPath) {
                        // Don't mark dashboard active if we are deeper and another link is a better match
                    } else {
                        // Check if another more specific link is already active
                        let moreSpecificActive = false;
                        sidebarLinks.forEach(otherLink => {
                            const otherLinkPath = new URL(otherLink.href).pathname;
                            if (otherLink.classList.contains('active') && otherLinkPath.length > linkPath.length && currentPath.startsWith(otherLinkPath)) {
                                moreSpecificActive = true;
                            }
                        });
                        if (!moreSpecificActive) {
                           // link.classList.add('active'); // PHP based active is usually sufficient
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>

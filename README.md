# Real Estate Pro - PHP & MySQLi Application

A fully functional responsive real estate website built with PHP and MySQLi.

## Features

**Admin Panel:**
*   Secure login for administrators.
*   CRUD (Create, Read, Update, Delete) functionality for Properties, including:
    *   Image uploads (multiple images, primary image selection).
    *   Management of property details (title, description, price, address, type, location, bedrooms, bathrooms, area, status, featured status, contact info, coordinates).
    *   Selection of multiple amenities for each property.
*   (Conceptual: CRUD for Property Types, Locations, Amenities, Admin Users, Site Settings).
*   Search and filtering capabilities for property listings within the admin panel.

**Frontend:**
*   **Homepage:**
    *   Hero section with a comprehensive property search form.
    *   Display of featured properties.
    *   Call to Action sections.
*   **Property Listing Page:**
    *   Grid view of properties with pagination.
    *   Advanced filtering sidebar (keywords, type, location, status, price range, bedrooms, bathrooms).
    *   Sorting options for property listings.
*   **Property Detail Page:**
    *   Detailed information for a single property.
    *   Image gallery with main image and thumbnails.
    *   Property description, specifications, and amenities list.
    *   Embedded Leaflet.js map for property location (if coordinates are provided).
    *   Contact form for inquiries about the property (sends email).
    *   Social media sharing links.
*   **Static Pages:**
    *   About Us page.
    *   Contact Us page with a contact form (sends email) and office location map.
*   **Responsive Design:** Layout adapts to different screen sizes (mobile, tablet, desktop).
*   **User Experience:** Includes mobile navigation, smooth scrolling, and a "Back to Top" button.

## Project Structure

```
/
|-- admin/                    # Admin panel files
|   |-- includes/             # Admin specific header/footer
|   |-- properties/           # CRUD operations for properties (index, create, edit, delete_property)
|   |-- (users/, types/, etc.)# Placeholder for future admin modules
|   |-- index.php             # Admin dashboard
|   |-- login.php             # Admin login page
|   |-- logout.php            # Admin logout script
|
|-- css/                      # CSS stylesheets
|   |-- style.css             # Main frontend styles
|   |-- admin_style.css       # Admin panel specific styles
|   |-- responsive.css        # Frontend responsive styles
|
|-- images/                   # Static images and user uploaded property images
|   |-- properties/           # Uploaded property images (requires write permissions)
|   |-- default-property.png  # Placeholder for property cards
|   |-- default-property-large.png # Placeholder for property detail main image (TODO: create)
|   |-- about-us-placeholder.jpg # Placeholder for About Us page
|   |-- (hero-bg.jpg)         # Placeholder for hero background (TODO: create)
|
|-- includes/                 # Core PHP include files
|   |-- db_connect.php        # Database connection setup (MySQLi)
|   |-- functions.php         # General helper functions (sanitize, slug, auth check, etc.)
|   |-- config.php            # Global configurations (if any, currently minimal)
|   |-- submit_inquiry.php    # Handles property inquiry form submissions
|
|-- js/                       # JavaScript files
|   |-- script.js             # Main frontend JavaScript (mobile nav, back to top, etc.)
|   |-- (admin_script.js)     # Placeholder for admin specific JS
|
|-- templates/                # Frontend HTML templates
|   |-- header.php            # Frontend global header
|   |-- footer.php            # Frontend global footer
|   |-- partials/             # Reusable template snippets
|       |-- property_card.php # Template for displaying a single property card
|
|-- index.php                 # Public homepage
|-- properties.php            # Property listing page
|-- property_detail.php       # Single property detail page
|-- about.php                 # About Us page
|-- contact.php               # Contact Us page
|
|-- database_schema.sql       # SQL file to create database tables and insert sample data
|-- README.md                 # This documentation file
```

## Database Schema

The database schema is defined in `database_schema.sql`. Key tables include:

*   **`users`**: Stores admin user credentials (username, hashed password, email).
*   **`property_types`**: Defines types of properties (e.g., Apartment, House).
*   **`locations`**: Defines property locations (e.g., City, Neighborhood).
*   **`amenities`**: Defines available amenities (e.g., Swimming Pool, Gym).
*   **`properties`**: The main table for property listings, containing all details, price, status, and foreign keys to `property_types`, `locations`, and `users` (for agent).
*   **`property_images`**: Stores paths to images associated with each property, with a flag for the primary image.
*   **`property_amenities`**: A junction table linking properties to their amenities (many-to-many).
*   **`site_settings`**: A key-value store for global site settings (e.g., site title, admin email).

*(Refer to `database_schema.sql` for detailed column definitions, types, and relationships.)*

## Setup & Installation (Conceptual)

1.  **Server Requirements:**
    *   Web server (Apache/Nginx) with PHP (7.4+ recommended).
    *   MySQL or MariaDB database server.
    *   PHP extensions: `mysqli`, `fileinfo`, `mbstring`.
2.  **Configuration:**
    *   Update database credentials in `includes/db_connect.php` (DB_USERNAME, DB_PASSWORD, DB_NAME, DB_SERVER).
    *   Update the default recipient email addresses used in `includes/submit_inquiry.php` (for `$recipient_email` if property contact email is missing) and `contact.php` (for `$default_recipient_email`). Consider fetching this from `site_settings`.
    *   Ensure the `images/properties/` directory exists and is writable by the web server.
3.  **Database:**
    *   Create a MySQL database (e.g., `real_estate_db`).
    *   Import `database_schema.sql` into the created database. This will set up tables and sample data.
    *   The sample admin user is `admin` with password `adminpassword`. **Change this password immediately in a production environment.**
4.  **Deployment:**
    *   Upload project files to your web server's document root.
    *   Configure your web server (e.g., Apache VirtualHost or Nginx server block) to point to the project directory.
    *   (Optional) Set up URL rewriting (.htaccess for Apache or Nginx rules) for cleaner URLs if desired beyond the current `property_detail.php?slug=...` structure.

## Security Considerations

*   **SQL Injection:** Prevented using prepared statements with MySQLi.
*   **XSS (Cross-Site Scripting):** Mitigated by using `htmlspecialchars()` for outputting dynamic data and `sanitize_input()` (which includes `htmlspecialchars`) for processing text inputs before display or specific storage.
*   **Password Security:** Admin passwords are hashed using `password_hash()` and verified with `password_verify()`.
*   **File Uploads:** Basic validation for MIME type (using `mime_content_type`), file size, and unique naming is implemented for property images in the admin panel.
*   **Session Management:** Session regeneration on admin login and secure logout procedures are in place. Admin area access is protected.

**Important:** For a production environment, always:
*   Use HTTPS (SSL/TLS certificate).
*   Implement CSRF (Cross-Site Request Forgery) token protection on all state-changing forms.
*   Configure PHP error reporting to log errors and not display them to users.
*   Keep server software (PHP, MySQL, web server) updated.
*   Perform regular security audits.

## TODOs / Future Enhancements

*   Implement CSRF token protection.
*   Create actual image files for placeholders (e.g., `default-property-large.png`, `hero-bg.jpg`).
*   Refine and centralize all CSS styles, removing remaining inline styles.
*   Implement a more robust email sending solution (e.g., PHPMailer or Symfony Mailer) instead of basic `mail()`.
*   Complete CRUD interfaces in the admin panel for Property Types, Locations, Amenities, Users, and Site Settings.
*   Enhance file upload security further (e.g., storing files outside webroot, malware scanning, more robust directory permission handling).
*   Add more advanced JavaScript interactions (e.g., dedicated image sliders/carousels, AJAX form submissions/filters).
*   Develop a user registration and login system for frontend users (e.g., for saving favorite properties, managing inquiries).
*   Implement automated testing (unit, integration, end-to-end).
*   Add more detailed and centralized error logging and user-friendly error pages (e.g., 404, 500).
*   Improve accessibility (A11y) across the site.
*   Add internationalization/localization (i18n/l10n) support if targeting multiple languages.
```

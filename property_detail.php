<?php
// property_detail.php - Single Property View

require_once 'templates/header.php'; // Includes db_connect.php, functions.php

if (!isset($_GET['slug']) || empty(trim($_GET['slug']))) {
    $_SESSION['error_message_public'] = "Property not specified.";
    redirect($base_url . 'index.php');
}

$property_slug = sanitize_input($_GET['slug']);
$property = null;
$property_images = [];
$property_amenities_names = [];

// Fetch property details by slug
$sql = "SELECT p.*, pt.name as property_type_name, l.name as location_name
        FROM properties p
        LEFT JOIN property_types pt ON p.property_type_id = pt.id
        LEFT JOIN locations l ON p.location_id = l.id
        WHERE p.slug = ? AND (p.status = 'for_sale' OR p.status = 'for_rent' OR p.status = 'sold' OR p.status = 'rented')";

$stmt = $mysqli->prepare($sql);
if ($stmt) {
    $stmt->bind_param("s", $property_slug);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $property = $result->fetch_assoc();
        // Set page title after property is fetched
        $page_title = htmlspecialchars($property['title']);
        // Re-include header if page_title needs to be in <title> tag, or pass it to header.php
        // For simplicity here, we assume header.php can use $page_title if set before its inclusion.
        // (Requires header.php to be structured to allow late $page_title definition or a function call)

        // Fetch property images
        $img_sql = "SELECT image_path, caption, is_primary FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC";
        $img_stmt = $mysqli->prepare($img_sql);
        if ($img_stmt) {
            $img_stmt->bind_param("i", $property['id']);
            $img_stmt->execute();
            $img_result = $img_stmt->get_result();
            $property_images = $img_result->fetch_all(MYSQLI_ASSOC);
            $img_stmt->close();
        } else { error_log("Property detail images prepare failed: ".$mysqli->error); }

        // Fetch property amenities names
        $amen_sql = "SELECT a.name FROM amenities a
                     JOIN property_amenities pa ON a.id = pa.amenity_id
                     WHERE pa.property_id = ?";
        $amen_stmt = $mysqli->prepare($amen_sql);
        if ($amen_stmt) {
            $amen_stmt->bind_param("i", $property['id']);
            $amen_stmt->execute();
            $amen_result = $amen_stmt->get_result();
            while ($row = $amen_result->fetch_assoc()) {
                $property_amenities_names[] = $row['name'];
            }
            $amen_stmt->close();
        } else { error_log("Property detail amenities prepare failed: ".$mysqli->error); }

    } else {
        $_SESSION['error_message_public'] = "Property not found or is no longer available.";
        redirect($base_url . 'properties.php');
    }
    $stmt->close();
} else {
    $_SESSION['error_message_public'] = "Error preparing property query.";
    error_log("Property detail prepare failed: ".$mysqli->error);
    redirect($base_url . 'properties.php');
}

// Flash message handling (e.g., from contact form submission on this page)
$success_msg = $_SESSION['success_message_public'] ?? null;
$error_msg = $_SESSION['error_message_public'] ?? null;
unset($_SESSION['success_message_public'], $_SESSION['error_message_public']);

// We need to output the <title> tag again if it changed after header.php was included
// This is a common issue with dynamic titles. A better way is to buffer header output or use a templating engine.
// For now, we'll keep it simple. The title in the browser tab might not update if header.php already outputted it.

?>

<div class="container section-padding property-detail-page">
    <?php if ($success_msg): ?>
        <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success_msg); ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <?php if ($property): ?>
        <div class="property-main-info">
            <div class="property-title-bar">
                <h1><?php echo htmlspecialchars($property['title']); ?></h1>
                <div class="property-meta-top">
                    <?php if (!empty($property['address'])): ?>
                        <span class="address"><i class="icon-location-pin"></i> <?php echo htmlspecialchars($property['address']); ?><?php if(!empty($property['location_name'])) echo ", " . htmlspecialchars($property['location_name']); ?></span>
                    <?php elseif(!empty($property['location_name'])): ?>
                        <span class="address"><i class="icon-location-pin"></i> <?php echo htmlspecialchars($property['location_name']); ?></span>
                    <?php endif; ?>
                    <span class="price">$<?php echo htmlspecialchars(number_format((float)$property['price'], 2)); ?></span>
                    <?php if ($property['status']): ?>
                        <span class="status badge-<?php echo htmlspecialchars(strtolower(str_replace('_', '-', $property['status']))); ?>">
                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $property['status']))); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <!-- Image Gallery/Slider -->
                <div class="property-gallery">
                    <?php if (!empty($property_images)): ?>
                        <div class="main-image-container">
                            <?php
                            $primary_img_path = $base_url . 'images/default-property-large.png'; // Fallback
                            $primary_img_alt = htmlspecialchars($property['title']) . ' - Default Image';
                            $primary_found = false;
                            foreach ($property_images as $img_idx => $img) {
                                if ($img['is_primary']) {
                                    $primary_img_path = $base_url . htmlspecialchars($img['image_path']);
                                    $primary_img_alt = htmlspecialchars($property['title']) . ' - Main Image' . (!empty($img['caption']) ? ' - '.htmlspecialchars($img['caption']) : '');
                                    $primary_found = true;
                                    break;
                                }
                            }
                            if (!$primary_found && isset($property_images[0])) { // If no primary, show first image
                                 $primary_img_path = $base_url . htmlspecialchars($property_images[0]['image_path']);
                                 $primary_img_alt = htmlspecialchars($property['title']) . ' - Image 1' . (!empty($property_images[0]['caption']) ? ' - '.htmlspecialchars($property_images[0]['caption']) : '');
                            }
                            echo '<img src="' . $primary_img_path . '" alt="' . $primary_img_alt . '" id="mainPropertyImage">';
                            ?>
                        </div>
                        <?php if (count($property_images) > 1): ?>
                        <div class="thumbnail-container">
                            <?php foreach ($property_images as $index => $img): ?>
                                <img src="<?php echo $base_url . htmlspecialchars($img['image_path']); ?>"
                                     alt="<?php echo htmlspecialchars($property['title']) . ' - Thumbnail ' . ($index + 1); ?><?php if(!empty($img['caption'])) echo ' - '.htmlspecialchars($img['caption']); ?>"
                                     class="thumbnail-image <?php if(($img['is_primary'] && $primary_found) || (!$primary_found && $index==0 && isset($property_images[0]) && $img['image_path'] == $property_images[0]['image_path'])) echo 'active'; ?>"
                                     onclick="document.getElementById('mainPropertyImage').src=this.src; document.getElementById('mainPropertyImage').alt=this.alt; document.querySelectorAll('.thumbnail-image.active').forEach(th=>th.classList.remove('active')); this.classList.add('active');">
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <img src="<?php echo $base_url; ?>images/default-property-large.png" alt="Default property image for <?php echo htmlspecialchars($property['title']); ?>" id="mainPropertyImage">
                    <?php endif; ?>
                </div>

                <div class="property-section description-section">
                    <h3>Description</h3>
                    <div class="description-content"><?php echo nl2br(filter_var($property['description'], FILTER_SANITIZE_FULL_SPECIAL_CHARS)); // More robust sanitization for display ?></div>
                </div>

                <div class="property-section specs-section">
                    <h3>Property Details</h3>
                    <ul class="specs-list">
                        <?php if ($property['property_type_name']): ?><li><strong>Type:</strong> <?php echo htmlspecialchars($property['property_type_name']); ?></li><?php endif; ?>
                        <?php if ($property['bedrooms']): ?><li><strong>Bedrooms:</strong> <?php echo htmlspecialchars($property['bedrooms']); ?></li><?php endif; ?>
                        <?php if ($property['bathrooms']): ?><li><strong>Bathrooms:</strong> <?php echo htmlspecialchars($property['bathrooms']); ?></li><?php endif; ?>
                        <?php if ($property['area_sqft']): ?><li><strong>Area:</strong> <?php echo htmlspecialchars(number_format($property['area_sqft'])); ?> sqft</li><?php endif; ?>
                        <li><strong>Status:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $property['status']))); ?></li>
                        <li><strong>Listed/Updated:</strong> <?php echo htmlspecialchars(date('F j, Y', strtotime($property['updated_at']))); ?></li>
                        <li><strong>Property ID:</strong> REF-<?php echo htmlspecialchars($property['id']); ?></li>
                    </ul>
                </div>

                <?php if (!empty($property_amenities_names)): ?>
                <div class="property-section amenities-section">
                    <h3>Features & Amenities</h3>
                    <ul class="amenities-list">
                        <?php foreach ($property_amenities_names as $amenity_name): ?>
                            <li><i class="icon-checkmark"></i> <?php echo htmlspecialchars($amenity_name); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if (!empty($property['latitude']) && !empty($property['longitude'])): ?>
                <div class="property-section map-section">
                    <h3>Location Map</h3>
                    <div id="propertyMap" style="height: 400px; width: 100%; background-color: #e9e9e9; border-radius: 5px;">
                         <!-- JS will initialize map here -->
                    </div>
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
                    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            if (typeof L !== 'undefined') {
                                var map = L.map('propertyMap').setView([<?php echo $property['latitude']; ?>, <?php echo $property['longitude']; ?>], 14);
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    maxZoom: 19,
                                    attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                                }).addTo(map);
                                var marker = L.marker([<?php echo $property['latitude']; ?>, <?php echo $property['longitude']; ?>]).addTo(map);
                                marker.bindPopup("<b><?php echo htmlspecialchars(addslashes($property['title'])); ?></b><br><?php echo htmlspecialchars(addslashes($property['address'])); ?>").openPopup();
                            } else {
                                document.getElementById('propertyMap').innerHTML = '<p style=\"text-align:center;padding-top:20px;\">Map library (Leaflet) could not be loaded.</p>';
                            }
                        });
                    </script>
                </div>
                <?php endif; ?>

            </div>

            <aside class="col-lg-4 property-sidebar">
                <div class="sidebar-widget contact-agent-widget">
                    <h4>Request More Information</h4>
                    <?php if (!empty($property['contact_name'])): ?>
                        <p class="agent-name">Contact: <strong><?php echo htmlspecialchars($property['contact_name']); ?></strong></p>
                    <?php endif; ?>
                     <?php if (!empty($property['contact_phone'])): ?>
                        <p class="agent-phone"><i class="icon-phone"></i> <a href="tel:<?php echo htmlspecialchars($property['contact_phone']); ?>"><?php echo htmlspecialchars($property['contact_phone']); ?></a></p>
                    <?php endif; ?>

                    <form action="<?php echo $base_url; ?>includes/submit_inquiry.php" method="POST" class="inquiry-form">
                        <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                        <input type="hidden" name="property_slug" value="<?php echo htmlspecialchars($property['slug']); ?>">
                        <input type="hidden" name="property_title" value="<?php echo htmlspecialchars($property['title']); ?>">
                        <input type="hidden" name="recipient_email" value="<?php echo htmlspecialchars($property['contact_email'] ?? 'default_admin_email@example.com'); // Fallback for submission handler ?>">

                        <div class="form-group">
                            <label for="inq_name" class="sr-only">Your Name:</label>
                            <input type="text" name="name" id="inq_name" class="form-control" placeholder="Your Name*" required>
                        </div>
                        <div class="form-group">
                            <label for="inq_email" class="sr-only">Your Email:</label>
                            <input type="email" name="email" id="inq_email" class="form-control" placeholder="Your Email*" required>
                        </div>
                        <div class="form-group">
                            <label for="inq_phone" class="sr-only">Your Phone (Optional):</label>
                            <input type="tel" name="phone" id="inq_phone" class="form-control" placeholder="Your Phone (Optional)">
                        </div>
                        <div class="form-group">
                            <label for="inq_message" class="sr-only">Message:</label>
                            <textarea name="message" id="inq_message" class="form-control" rows="4" placeholder="Your Message*" required>I'm interested in "<?php echo htmlspecialchars($property['title']); ?> (REF-<?php echo $property['id']; ?>)". Please send me more information.</textarea>
                        </div>
                        <button type="submit" name="submit_inquiry" class="btn btn-primary btn-block">Send Message</button>
                    </form>
                </div>

                <div class="sidebar-widget share-widget">
                    <h4>Share This Property</h4>
                    <!-- Simple share links -->
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($base_url . 'property_detail.php?slug=' . $property['slug']); ?>" target="_blank" class="btn btn-sm btn-social-facebook"><i class="icon-facebook"></i> Facebook</a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode($base_url . 'property_detail.php?slug=' . $property['slug']); ?>&text=<?php echo urlencode('Check out this property: ' . $property['title']); ?>" target="_blank" class="btn btn-sm btn-social-twitter"><i class="icon-twitter"></i> Twitter</a>
                    <a href="mailto:?subject=<?php echo urlencode('Check out this property: ' . $property['title']); ?>&body=<?php echo urlencode('I found this property and thought you might be interested: ' . $base_url . 'property_detail.php?slug=' . $property['slug']); ?>" class="btn btn-sm btn-social-mail"><i class="icon-envelope"></i> Email</a>
                </div>

            </aside>
        </div>

    <?php else: ?>
        <?php if (empty($success_msg) && empty($error_msg)): ?>
        <div class="alert alert-warning" role="alert">The property you are looking for could not be found or is no longer available.</div>
        <?php endif; ?>
        <p class="text-center"><a href="<?php echo $base_url; ?>properties.php" class="btn btn-primary">View All Properties</a></p>
    <?php endif; ?>
</div>
<style>
/* Styles specific to property_detail.php - ideally move to style.css or responsive.css */
.property-detail-page .property-title-bar { margin-bottom: 25px; padding-bottom:20px; border-bottom: 1px solid #e0e0e0; }
.property-detail-page .property-title-bar h1 { font-size: 2rem; margin-bottom: 8px; line-height: 1.3; }
.property-meta-top { font-size: 0.9rem; color: #666; display:flex; flex-wrap:wrap; align-items:center; gap: 10px 20px; }
.property-meta-top .address { /* display: block; margin-bottom: 5px; */ }
.property-meta-top .price { font-size: 1.6rem; font-weight: bold; color: #007bff; /* margin-right: 15px; */ }
.property-meta-top .status { font-size: 0.85rem; padding: .3em .7em; border-radius: .25rem; color:#fff; text-transform: capitalize; }

.badge-for-sale { background-color: #28a745; } .badge-for-rent { background-color: #17a2b8; }
.badge-sold { background-color: #6c757d; } .badge-rented { background-color: #ffc107; color:#212529!important; }

.property-gallery .main-image-container { margin-bottom: 15px; background-color:#f0f0f0; display:flex; justify-content:center; align-items:center; min-height:300px; }
.property-gallery .main-image-container img { width: 100%; max-height: 600px; object-fit: contain; border-radius: 5px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.property-gallery .thumbnail-container { display: flex; flex-wrap: wrap; gap: 10px; }
.property-gallery .thumbnail-container img { width: 100px; height: 75px; object-fit: cover; border-radius: 4px; cursor: pointer; border: 3px solid transparent; transition: border-color 0.2s; opacity:0.7; }
.property-gallery .thumbnail-container img:hover { opacity:1; }
.property-gallery .thumbnail-container img.active { border-color: #007bff; opacity:1; }

.property-section { margin-top: 30px; padding-top:25px; border-top: 1px solid #e9ecef; }
.property-section:first-of-type { margin-top:20px; padding-top:0; border-top:none; }
.property-section h3 { font-size: 1.4rem; margin-bottom: 15px; color: #333; padding-bottom:10px; border-bottom: 2px solid #007bff; display:inline-block; }
.description-content { line-height: 1.7; color: #555; }
.specs-list, .amenities-list { list-style: none; padding-left: 0; }
.specs-list li { padding: 8px 0; border-bottom: 1px dotted #ddd; font-size: 0.95rem;}
.specs-list li:last-child { border-bottom: none; }
.specs-list li strong { margin-right: 8px; color:#333; }
.amenities-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 8px 15px; }
.amenities-list li { color: #444; font-size: 0.95rem; }
.amenities-list li i { color: #28a745; margin-right: 6px; }

.property-sidebar .sidebar-widget { background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 25px; box-shadow: 0 1px 5px rgba(0,0,0,0.08); }
.property-sidebar .sidebar-widget h4 { margin-top: 0; margin-bottom: 18px; font-size: 1.15rem; padding-bottom:10px; border-bottom:1px solid #ddd;}
.inquiry-form .form-group { margin-bottom: 12px; }
.inquiry-form .form-control { font-size:0.9rem; padding: 8px 10px; }
.inquiry-form textarea.form-control { min-height: 100px; }
.agent-name {font-size:1.1em; margin-bottom:10px;}
.agent-phone {margin-bottom:10px;}
.agent-phone a {text-decoration:none; color:#333;}
.agent-phone a:hover {color:#007bff;}

.btn-social-facebook { background-color:#3b5998; color:white; margin-right:5px; margin-bottom:5px;}
.btn-social-twitter { background-color:#1da1f2; color:white; margin-right:5px; margin-bottom:5px;}
.btn-social-mail { background-color:#777; color:white; margin-bottom:5px;}
.btn-social-facebook:hover, .btn-social-twitter:hover, .btn-social-mail:hover { opacity:0.9; }

/* Basic icon placeholders */
[class^="icon-"], [class*=" icon-"] { font-family: 'Arial'; display: inline-block; font-style:normal; margin-right:3px;}
.icon-location-pin:before { content: "📍"; }
.icon-bed:before { content: "🛏️"; }
.icon-bath:before { content: "🛁"; }
.icon-frame:before { content: "🖼️"; }
.icon-checkmark:before { content: "✓"; }
.icon-phone:before { content: "📞"; }
.icon-envelope:before { content: "✉️"; }
.icon-camera:before { content: "📷"; }
.icon-facebook:before { content: "f"; font-weight:bold;} /* Placeholder */
.icon-twitter:before { content: "t"; font-weight:bold;} /* Placeholder */

.alert { padding: .75rem 1.25rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: .25rem; }
.alert-success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
.alert-danger { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
.alert-warning { color: #856404; background-color: #fff3cd; border-color: #ffeeba; }

/* Basic row/col for layout if Bootstrap grid not used */
.row { display: flex; flex-wrap: wrap; margin-right: -15px; margin-left: -15px; }
.col-lg-8, .col-lg-4 { position: relative; width: 100%; padding-right: 15px; padding-left: 15px; }
@media (min-width: 992px) { /* lg */
    .col-lg-8 { flex: 0 0 66.666667%; max-width: 66.666667%; }
    .col-lg-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
}
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
</style>

<?php
// TODO: Create includes/submit_inquiry.php to handle the form submission
// TODO: Create images/default-property-large.png (actual image)

require_once 'templates/footer.php';
?>

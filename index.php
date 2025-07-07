<?php
// index.php - Homepage

$page_title = "Welcome"; // Optional: Set a specific title for the homepage
require_once 'templates/header.php'; // Include the header template

// Fetch featured properties
$featured_properties = [];
$sql_featured = "SELECT p.id, p.title, p.slug, p.price, p.address, pt.name as property_type, l.name as location, p.bedrooms, p.bathrooms, p.area_sqft,
                        (SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
                        (SELECT COUNT(*) FROM property_images pi_count WHERE pi_count.property_id = p.id) as image_count
                 FROM properties p
                 LEFT JOIN property_types pt ON p.property_type_id = pt.id
                 LEFT JOIN locations l ON p.location_id = l.id
                 WHERE p.is_featured = 1 AND (p.status = 'for_sale' OR p.status = 'for_rent')
                 ORDER BY p.updated_at DESC
                 LIMIT 6"; // Limit to, say, 6 featured properties

$result_featured = $mysqli->query($sql_featured);
if ($result_featured) {
    $featured_properties = $result_featured->fetch_all(MYSQLI_ASSOC);
} else {
    // Handle error if needed, e.g., log it
    error_log("Error fetching featured properties: " . $mysqli->error);
}

// Fetch property types and locations for search form
$search_property_types = [];
$search_locations = [];

$result_search_types = $mysqli->query("SELECT id, name, slug FROM property_types ORDER BY name ASC");
if($result_search_types) $search_property_types = $result_search_types->fetch_all(MYSQLI_ASSOC);

$result_search_locations = $mysqli->query("SELECT id, name, slug FROM locations ORDER BY name ASC");
if($result_search_locations) $search_locations = $result_search_locations->fetch_all(MYSQLI_ASSOC);

?>

<!-- Hero Section with Search -->
<section class="hero-section">
    <div class="container">
        <h1>Find Your Dream Property</h1>
        <p>Search from thousands of listings for sale or rent.</p>
        <form action="<?php echo $base_url; ?>properties.php" method="GET" class="property-search-form">
            <div class="form-row">
                <div class="form-group">
                    <input type="text" name="keywords" placeholder="Keywords (e.g., Address, Title)">
                </div>
                <div class="form-group">
                    <select name="type">
                        <option value="">Property Type (Any)</option>
                        <?php foreach($search_property_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['slug']); ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <select name="location">
                        <option value="">Location (Any)</option>
                         <?php foreach($search_locations as $loc): ?>
                            <option value="<?php echo htmlspecialchars($loc['slug']); ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                 <div class="form-group">
                    <select name="status">
                        <option value="">Status (Any)</option>
                        <option value="for_sale">For Sale</option>
                        <option value="for_rent">For Rent</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Search Properties</button>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- Featured Properties Section -->
<section class="featured-properties-section section-padding">
    <div class="container">
        <h2 class="section-title">Featured Properties</h2>
        <?php if (!empty($featured_properties)): ?>
            <div class="property-grid">
                <?php foreach ($featured_properties as $property): ?>
                    <?php include 'templates/partials/property_card.php'; // Use a reusable property card template ?>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="<?php echo $base_url; ?>properties.php" class="btn btn-secondary">View All Properties</a>
            </div>
        <?php else: ?>
            <p class="text-center">No featured properties available at the moment. Please check back later or <a href="<?php echo $base_url; ?>properties.php">view all properties</a>.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Call to Action Section (Optional) -->
<section class="cta-section section-padding-sm bg-light">
    <div class="container text-center">
        <h2>Ready to Sell Your Property?</h2>
        <p>Let our experts help you get the best value. Contact us today for a free valuation!</p>
        <a href="<?php echo $base_url; ?>contact.php" class="btn btn-primary btn-lg">Contact Us</a>
    </div>
</section>

<!-- Other sections like "Why Choose Us", "Testimonials" can be added here -->


<?php
require_once 'templates/footer.php'; // Include the footer template
?>

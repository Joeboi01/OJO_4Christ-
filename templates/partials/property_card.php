<?php
// templates/partials/property_card.php
// Expects a $property array with property details.
// Ensure $base_url is available (should be set in including file's header)
global $base_url;
if (!isset($base_url)) {
    $base_url = rtrim(dirname($_SERVER_SCRIPT_NAME), '/\\') . '/';
    if ($base_url === '//' || $base_url === '/./') $base_url = '/';
}

// Default image if primary_image is not set or null
$image_path = $base_url . 'images/default-property.png'; // Create a default placeholder image
if (!empty($property['primary_image']) && file_exists(rtrim($_SERVER['DOCUMENT_ROOT'], '/') . $base_url . $property['primary_image'])) {
    $image_path = $base_url . htmlspecialchars($property['primary_image']);
} elseif (!empty($property['primary_image']) && filter_var($property['primary_image'], FILTER_VALIDATE_URL)) {
    // If primary_image is an absolute URL (e.g. from a CDN or external source)
    $image_path = htmlspecialchars($property['primary_image']);
}


$detail_url = $base_url . 'property_detail.php?slug=' . htmlspecialchars($property['slug']);

?>
<div class="property-card">
    <a href="<?php echo $detail_url; ?>" class="property-card-link">
        <div class="property-image-container">
            <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($property['title']); ?>" loading="lazy">
            <?php if (isset($property['status'])): ?>
            <span class="property-status badge-<?php echo htmlspecialchars(strtolower(str_replace('_', '-', $property['status']))); ?>">
                <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $property['status']))); ?>
            </span>
            <?php endif; ?>
            <?php if (isset($property['is_featured']) && $property['is_featured']): ?>
                <span class="property-featured-badge">Featured</span>
            <?php endif; ?>
            <div class="property-price">$<?php echo htmlspecialchars(number_format((float)($property['price'] ?? 0), 0)); ?></div>
            <?php if(isset($property['image_count']) && $property['image_count'] > 0): ?>
            <div class="property-image-count">
                <i class="icon-camera"></i> <?php echo htmlspecialchars($property['image_count']); ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="property-card-content">
            <h3 class="property-title"><?php echo htmlspecialchars($property['title']); ?></h3>
            <?php if (!empty($property['address'])): ?>
                <p class="property-address"><i class="icon-location-pin"></i> <?php echo htmlspecialchars($property['address']); ?><?php if(!empty($property['location'])) echo ', ' . htmlspecialchars($property['location']); ?></p>
            <?php elseif (!empty($property['location'])): ?>
                 <p class="property-address"><i class="icon-location-pin"></i> <?php echo htmlspecialchars($property['location']); ?></p>
            <?php endif; ?>

            <div class="property-meta">
                <?php if (isset($property['bedrooms']) && $property['bedrooms'] > 0): ?>
                    <span class="meta-item" title="Bedrooms"><i class="icon-bed"></i> <?php echo htmlspecialchars($property['bedrooms']); ?> Beds</span>
                <?php endif; ?>
                <?php if (isset($property['bathrooms']) && $property['bathrooms'] > 0): ?>
                    <span class="meta-item" title="Bathrooms"><i class="icon-bath"></i> <?php echo htmlspecialchars($property['bathrooms']); ?> Baths</span>
                <?php endif; ?>
                <?php if (isset($property['area_sqft']) && $property['area_sqft'] > 0): ?>
                    <span class="meta-item" title="Area"><i class="icon-frame"></i> <?php echo htmlspecialchars(number_format($property['area_sqft'])); ?> sqft</span>
                <?php endif; ?>
            </div>

            <?php /*
            // Optional: Short description snippet
            if (!empty($property['description'])) {
                $short_desc = substr(strip_tags($property['description']), 0, 80);
                if (strlen(strip_tags($property['description'])) > 80) {
                    $short_desc .= '...';
                }
                echo '<p class="property-short-desc">' . htmlspecialchars($short_desc) . '</p>';
            }
            */ ?>
        </div>
    </a>
    <div class="property-card-actions">
        <a href="<?php echo $detail_url; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
        <!-- Add to favorites button (example, requires JS and backend logic) -->
        <!-- <button class="btn btn-sm btn-icon btn-favorite" title="Add to Favorites"><i class="icon-heart"></i></button> -->
    </div>
</div>

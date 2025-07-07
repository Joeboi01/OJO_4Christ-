<?php
// properties.php - Property Listing Page

$page_title = "Properties Listing";
require_once 'templates/header.php'; // Include the header template

// --- Filtering, Sorting, Pagination ---
$where_clauses = [];
$params = [];
$param_types = "";

// Keywords search (title, address, description)
$keywords = sanitize_input($_GET['keywords'] ?? '');
if (!empty($keywords)) {
    $where_clauses[] = "(p.title LIKE ? OR p.address LIKE ? OR p.description LIKE ?)";
    $keyword_param = "%{$keywords}%";
    $params[] = &$keyword_param; // Pass by reference for bind_param
    $params[] = &$keyword_param;
    $params[] = &$keyword_param;
    $param_types .= "sss";
}

// Property Type filter (uses slug)
$type_slug = sanitize_input($_GET['type'] ?? '');
if (!empty($type_slug)) {
    $type_stmt = $mysqli->prepare("SELECT id FROM property_types WHERE slug = ? LIMIT 1");
    if ($type_stmt) {
        $type_stmt->bind_param("s", $type_slug);
        $type_stmt->execute();
        $type_result = $type_stmt->get_result();
        if ($type_row = $type_result->fetch_assoc()) {
            $where_clauses[] = "p.property_type_id = ?";
            $params[] = &$type_row['id'];
            $param_types .= "i";
        }
        $type_stmt->close();
    }
}

// Location filter (uses slug)
$location_slug = sanitize_input($_GET['location'] ?? '');
if (!empty($location_slug)) {
    $loc_stmt = $mysqli->prepare("SELECT id FROM locations WHERE slug = ? LIMIT 1");
    if ($loc_stmt) {
        $loc_stmt->bind_param("s", $location_slug);
        $loc_stmt->execute();
        $loc_result = $loc_stmt->get_result();
        if ($loc_row = $loc_result->fetch_assoc()) {
            $where_clauses[] = "p.location_id = ?";
            $params[] = &$loc_row['id'];
            $param_types .= "i";
        }
        $loc_stmt->close();
    }
}

// Status filter
$status_filter = sanitize_input($_GET['status'] ?? '');
$valid_statuses = ['for_sale', 'for_rent', 'sold', 'rented'];
if (!empty($status_filter) && in_array($status_filter, $valid_statuses)) {
    $where_clauses[] = "p.status = ?";
    $params[] = &$status_filter;
    $param_types .= "s";
} else {
    // Default to only show 'for_sale' or 'for_rent' if no specific status filter is applied
    if(empty(array_intersect(array_keys($_GET), ['status', 'keywords', 'type', 'location']))){ // only apply if no other filters are set making it less restrictive
         $where_clauses[] = "(p.status = 'for_sale' OR p.status = 'for_rent')";
    }
}


// Min/Max Price
$min_price = filter_var($_GET['min_price'] ?? '', FILTER_VALIDATE_FLOAT);
$max_price = filter_var($_GET['max_price'] ?? '', FILTER_VALIDATE_FLOAT);
if ($min_price !== false && $min_price >= 0) {
    $where_clauses[] = "p.price >= ?";
    $params[] = &$min_price;
    $param_types .= "d";
}
if ($max_price !== false && $max_price > 0) {
    $where_clauses[] = "p.price <= ?";
    $params[] = &$max_price;
    $param_types .= "d";
}

// Bedrooms & Bathrooms
$bedrooms = filter_var($_GET['bedrooms'] ?? '', FILTER_VALIDATE_INT);
$bathrooms = filter_var($_GET['bathrooms'] ?? '', FILTER_VALIDATE_INT);
if ($bedrooms !== false && $bedrooms > 0) {
    $where_clauses[] = "p.bedrooms >= ?";
    $params[] = &$bedrooms;
    $param_types .= "i";
}
if ($bathrooms !== false && $bathrooms > 0) {
    $where_clauses[] = "p.bathrooms >= ?";
    $params[] = &$bathrooms;
    $param_types .= "i";
}


// Sorting
$sort_options = [
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'date_asc' => 'p.created_at ASC',
    'date_desc' => 'p.created_at DESC',
    'updated_desc' => 'p.updated_at DESC' // Default sort
];
$sort_by = sanitize_input($_GET['sort_by'] ?? 'updated_desc');
$order_by_sql = $sort_options[$sort_by] ?? $sort_options['updated_desc'];

// Pagination
$properties_per_page = (int)($GLOBALS['site_settings']['properties_per_page'] ?? 9); // Fetch from settings or default
$current_page_num = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ["options" => ["default" => 1, "min_range" => 1]]);
$offset = ($current_page_num - 1) * $properties_per_page;

// Build WHERE clause
$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Get total number of properties for pagination
$total_properties_sql = "SELECT COUNT(DISTINCT p.id) as total FROM properties p LEFT JOIN property_types pt ON p.property_type_id = pt.id LEFT JOIN locations l ON p.location_id = l.id $where_sql";
$total_stmt = $mysqli->prepare($total_properties_sql);
if ($total_stmt && !empty($param_types)) { // Only bind if params exist
    $total_stmt->bind_param($param_types, ...$params);
}
$total_count = 0;
if ($total_stmt) {
    $total_stmt->execute();
    $total_result = $total_stmt->get_result();
    if ($total_result) {
        $total_row = $total_result->fetch_assoc();
        $total_count = $total_row['total'] ?? 0;
    } else { error_log("Pagination count query failed: ".$mysqli->error); }
    $total_stmt->close();
} else { error_log("Pagination prepare failed: ".$mysqli->error); }
$total_pages = ceil($total_count / $properties_per_page);


// Fetch properties for the current page
$properties = [];
$sql = "SELECT DISTINCT p.id, p.title, p.slug, p.price, p.address, pt.name as property_type, l.name as location, p.bedrooms, p.bathrooms, p.area_sqft, p.status, p.is_featured,
        (SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id AND pi.is_primary = 1 LIMIT 1) as primary_image,
        (SELECT COUNT(*) FROM property_images pi_count WHERE pi_count.property_id = p.id) as image_count
        FROM properties p
        LEFT JOIN property_types pt ON p.property_type_id = pt.id
        LEFT JOIN locations l ON p.location_id = l.id
        $where_sql
        ORDER BY $order_by_sql
        LIMIT ? OFFSET ?";

$stmt = $mysqli->prepare($sql);
if ($stmt) {
    $current_param_types = $param_types . "ii"; // Add types for LIMIT and OFFSET
    $current_params = $params; // Create a copy to add limit and offset
    $current_params[] = &$properties_per_page;
    $current_params[] = &$offset;

    if (!empty($param_types)) { // Only bind if original params exist
         call_user_func_array([$stmt, 'bind_param'], array_merge([$current_param_types], $current_params));
    } else { // If no filter params, only bind limit and offset
        $stmt->bind_param("ii", $properties_per_page, $offset);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $properties = $result->fetch_all(MYSQLI_ASSOC);
    } else { error_log("Property listing query failed: ".$stmt->error); }
    $stmt->close();
} else { error_log("Property listing prepare failed: ".$mysqli->error); }


// For search form dropdowns
$search_property_types = [];
$search_locations = [];
$result_search_types = $mysqli->query("SELECT id, name, slug FROM property_types ORDER BY name ASC");
if($result_search_types) $search_property_types = $result_search_types->fetch_all(MYSQLI_ASSOC);
$result_search_locations = $mysqli->query("SELECT id, name, slug FROM locations ORDER BY name ASC");
if($result_search_locations) $search_locations = $result_search_locations->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
    <div class="container">
        <h1><?php echo htmlspecialchars($page_title); ?></h1>
        <p>Browse our curated list of properties. Use the filters to find exactly what you're looking for.</p>
    </div>
</div>

<div class="container section-padding">
    <div class="row">
        <!-- Filters Sidebar -->
        <aside class="col-lg-3 col-md-4">
            <div class="filters-sidebar">
                <h4>Refine Search</h4>
                <form action="<?php echo $base_url; ?>properties.php" method="GET" id="filter-form">
                    <div class="filter-group">
                        <label for="keywords">Keywords</label>
                        <input type="text" name="keywords" id="keywords" class="form-control" placeholder="Title, Address..." value="<?php echo htmlspecialchars($_GET['keywords'] ?? ''); ?>">
                    </div>
                    <div class="filter-group">
                        <label for="type">Property Type</label>
                        <select name="type" id="type" class="form-control">
                            <option value="">All Types</option>
                            <?php foreach($search_property_types as $ptype): ?>
                                <option value="<?php echo htmlspecialchars($ptype['slug']); ?>" <?php if(isset($_GET['type']) && $_GET['type'] == $ptype['slug']) echo 'selected'; ?>><?php echo htmlspecialchars($ptype['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="location">Location</label>
                        <select name="location" id="location" class="form-control">
                            <option value="">All Locations</option>
                            <?php foreach($search_locations as $ploc): ?>
                                <option value="<?php echo htmlspecialchars($ploc['slug']); ?>" <?php if(isset($_GET['location']) && $_GET['location'] == $ploc['slug']) echo 'selected'; ?>><?php echo htmlspecialchars($ploc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="status_filter">Status</label>
                        <select name="status" id="status_filter" class="form-control">
                            <option value="">Any Status</option>
                            <option value="for_sale" <?php if(isset($_GET['status']) && $_GET['status'] == 'for_sale') echo 'selected'; ?>>For Sale</option>
                            <option value="for_rent" <?php if(isset($_GET['status']) && $_GET['status'] == 'for_rent') echo 'selected'; ?>>For Rent</option>
                            <option value="sold" <?php if(isset($_GET['status']) && $_GET['status'] == 'sold') echo 'selected'; ?>>Sold</option>
                            <option value="rented" <?php if(isset($_GET['status']) && $_GET['status'] == 'rented') echo 'selected'; ?>>Rented</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="min_price">Min Price</label>
                        <input type="number" name="min_price" id="min_price" class="form-control" placeholder="e.g., 100000" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
                    </div>
                    <div class="filter-group">
                        <label for="max_price">Max Price</label>
                        <input type="number" name="max_price" id="max_price" class="form-control" placeholder="e.g., 500000" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
                    </div>
                     <div class="filter-group">
                        <label for="bedrooms">Min. Bedrooms</label>
                        <input type="number" name="bedrooms" id="bedrooms" class="form-control" min="0" placeholder="Any" value="<?php echo htmlspecialchars($_GET['bedrooms'] ?? ''); ?>">
                    </div>
                    <div class="filter-group">
                        <label for="bathrooms">Min. Bathrooms</label>
                        <input type="number" name="bathrooms" id="bathrooms" class="form-control" min="0" placeholder="Any" value="<?php echo htmlspecialchars($_GET['bathrooms'] ?? ''); ?>">
                    </div>

                    <input type="hidden" name="sort_by" value="<?php echo htmlspecialchars($sort_by); ?>" id="sort_by_hidden">
                    <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                    <a href="<?php echo $base_url; ?>properties.php" class="btn btn-secondary btn-block mt-2">Reset Filters</a>
                </form>
            </div>
        </aside>

        <!-- Property Listing -->
        <div class="col-lg-9 col-md-8">
            <div class="listing-controls">
                <div class="results-count">
                    Showing <?php echo count($properties); ?> of <?php echo $total_count; ?> properties.
                </div>
                <div class="sort-options">
                    <label for="sort_by_select" class="sr-only">Sort by:</label>
                    <select name="sort_by_select" id="sort_by_select" class="form-control" onchange="document.getElementById('sort_by_hidden').value = this.value; document.getElementById('filter-form').submit();">
                        <option value="updated_desc" <?php if ($sort_by == 'updated_desc') echo 'selected'; ?>>Last Updated</option>
                        <option value="date_desc" <?php if ($sort_by == 'date_desc') echo 'selected'; ?>>Newest First</option>
                        <option value="price_asc" <?php if ($sort_by == 'price_asc') echo 'selected'; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php if ($sort_by == 'price_desc') echo 'selected'; ?>>Price: High to Low</option>
                        <option value="date_asc" <?php if ($sort_by == 'date_asc') echo 'selected'; ?>>Oldest First</option>
                    </select>
                </div>
            </div>

            <?php if (!empty($properties)): ?>
                <div class="property-grid">
                    <?php foreach ($properties as $property): ?>
                        <?php include 'templates/partials/property_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Properties navigation" class="pagination-container">
                    <ul class="pagination">
                        <?php
                        // Previous Page Link
                        if ($current_page_num > 1):
                            $prev_page_params = $_GET; $prev_page_params['page'] = $current_page_num - 1; ?>
                            <li class="page-item"><a class="page-link" href="?<?php echo http_build_query($prev_page_params); ?>">Previous</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">Previous</span></li>
                        <?php endif;

                        // Page Number Links (simplified)
                        $num_links_display = 5; // Number of page links to show around current
                        $start_page = max(1, $current_page_num - floor($num_links_display / 2));
                        $end_page = min($total_pages, $current_page_num + floor($num_links_display / 2));

                        if ($start_page > 1) {
                             $first_page_params = $_GET; $first_page_params['page'] = 1;
                             echo '<li class="page-item"><a class="page-link" href="?'.http_build_query($first_page_params).'">1</a></li>';
                             if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }

                        for ($i = $start_page; $i <= $end_page; $i++):
                            $page_params = $_GET; $page_params['page'] = $i; ?>
                            <li class="page-item <?php if ($i == $current_page_num) echo 'active'; ?>">
                                <a class="page-link" href="?<?php echo http_build_query($page_params); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor;

                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            $last_page_params = $_GET; $last_page_params['page'] = $total_pages;
                            echo '<li class="page-item"><a class="page-link" href="?'.http_build_query($last_page_params).'">'.$total_pages.'</a></li>';
                        }

                        // Next Page Link
                        if ($current_page_num < $total_pages):
                            $next_page_params = $_GET; $next_page_params['page'] = $current_page_num + 1; ?>
                            <li class="page-item"><a class="page-link" href="?<?php echo http_build_query($next_page_params); ?>">Next</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">Next</span></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="alert alert-info mt-4">No properties found matching your criteria. Try adjusting your filters.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<style>
/* Basic styles for filter sidebar and listing controls - move to style.css */
.page-header { background-color: #f8f9fa; padding: 30px 0; margin-bottom: 30px; text-align: center; }
.filters-sidebar { background-color: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.05); margin-bottom:20px; }
.filters-sidebar h4 { margin-top: 0; margin-bottom: 15px; font-size: 1.25rem; }
.filter-group { margin-bottom: 15px; }
.filter-group label { display: block; margin-bottom: 5px; font-weight: 500; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 4px; }
.btn-block { display: block; width: 100%; }
.mt-2 { margin-top: 0.5rem; }

.listing-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom:15px; border-bottom: 1px solid #eee; }
.results-count { font-size: 0.9em; color: #555; }
.sort-options select { display: inline-block; width: auto; min-width:180px; }

.property-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
/* Adjust for sidebar: */
@media (min-width: 992px) { /* lg */
    .col-lg-9 .property-grid { grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); } /* Slightly smaller cards if 3 columns */
}
@media (min-width: 768px) and (max-width: 991.98px) { /* md */
     .col-md-8 .property-grid { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); }
}


.pagination-container { margin-top: 30px; display: flex; justify-content: center; }
.pagination { display: flex; padding-left: 0; list-style: none; border-radius: .25rem; }
.page-item .page-link { position: relative; display: block; padding: .5rem .75rem; margin-left: -1px; line-height: 1.25; color: #007bff; background-color: #fff; border: 1px solid #dee2e6; }
.page-item.active .page-link { z-index: 1; color: #fff; background-color: #007bff; border-color: #007bff; }
.page-item.disabled .page-link { color: #6c757d; pointer-events: none; cursor: auto; background-color: #fff; border-color: #dee2e6; }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
.alert-info { color: #0c5460; background-color: #d1ecf1; border-color: #bee5eb; padding: .75rem 1.25rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: .25rem; }
/* Basic row/col for layout if Bootstrap grid not used */
.row { display: flex; flex-wrap: wrap; margin-right: -15px; margin-left: -15px; }
.col-lg-3, .col-lg-9, .col-md-4, .col-md-8 { position: relative; width: 100%; padding-right: 15px; padding-left: 15px; }
@media (min-width: 768px) { /* md */
    .col-md-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
    .col-md-8 { flex: 0 0 66.666667%; max-width: 66.666667%; }
}
@media (min-width: 992px) { /* lg */
    .col-lg-3 { flex: 0 0 25%; max-width: 25%; }
    .col-lg-9 { flex: 0 0 75%; max-width: 75%; }
}
</style>

<?php
require_once 'templates/footer.php'; // Include the footer template
?>

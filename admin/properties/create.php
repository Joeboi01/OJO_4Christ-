<?php
// admin/properties/create.php - Add New Property
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

require_admin_login();

// Fetch property types, locations, and amenities for dropdowns/checkboxes
$property_types = [];
$locations = [];
$amenities_list = [];

$result_types = $mysqli->query("SELECT id, name FROM property_types ORDER BY name ASC");
if ($result_types) $property_types = $result_types->fetch_all(MYSQLI_ASSOC);

$result_locations = $mysqli->query("SELECT id, name FROM locations ORDER BY name ASC");
if ($result_locations) $locations = $result_locations->fetch_all(MYSQLI_ASSOC);

$result_amenities = $mysqli->query("SELECT id, name FROM amenities ORDER BY name ASC");
if ($result_amenities) $amenities_list = $result_amenities->fetch_all(MYSQLI_ASSOC);


$errors = [];
$input = [
    'title' => '', 'description' => '', 'price' => '', 'address' => '',
    'property_type_id' => '', 'location_id' => '', 'bedrooms' => '', 'bathrooms' => '',
    'area_sqft' => '', 'status' => 'for_sale', 'is_featured' => 0,
    'contact_name' => '', 'contact_email' => '', 'contact_phone' => '',
    'latitude' => '', 'longitude' => '', 'selected_amenities' => []
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate inputs
    $input['title'] = sanitize_input($_POST['title'] ?? '');
    $input['description'] = sanitize_input($_POST['description'] ?? ''); // Consider allowing some HTML later with a proper purifier
    $input['price'] = filter_var($_POST['price'] ?? '', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $input['address'] = sanitize_input($_POST['address'] ?? '');
    $input['property_type_id'] = filter_var($_POST['property_type_id'] ?? '', FILTER_VALIDATE_INT);
    $input['location_id'] = filter_var($_POST['location_id'] ?? '', FILTER_VALIDATE_INT);
    $input['bedrooms'] = filter_var($_POST['bedrooms'] ?? '', FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $input['bathrooms'] = filter_var($_POST['bathrooms'] ?? '', FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $input['area_sqft'] = filter_var($_POST['area_sqft'] ?? '', FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $input['status'] = in_array($_POST['status'] ?? '', ['for_sale', 'for_rent', 'sold', 'rented']) ? $_POST['status'] : 'for_sale';
    $input['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $input['contact_name'] = sanitize_input($_POST['contact_name'] ?? '');
    $input['contact_email'] = filter_var($_POST['contact_email'] ?? '', FILTER_SANITIZE_EMAIL);
    $input['contact_phone'] = sanitize_input($_POST['contact_phone'] ?? ''); // Add more specific phone validation if needed
    $input['latitude'] = filter_var($_POST['latitude'] ?? '', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $input['longitude'] = filter_var($_POST['longitude'] ?? '', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $input['selected_amenities'] = isset($_POST['amenities']) && is_array($_POST['amenities']) ? array_map('intval', $_POST['amenities']) : [];

    // Basic Validation
    if (empty($input['title'])) $errors['title'] = "Title is required.";
    if (empty($input['price']) || !is_numeric($input['price']) || $input['price'] <= 0) $errors['price'] = "Valid price is required.";
    if (empty($input['property_type_id'])) $errors['property_type_id'] = "Property type is required.";
    if (empty($input['location_id'])) $errors['location_id'] = "Location is required.";
    if (!empty($input['contact_email']) && !filter_var($input['contact_email'], FILTER_VALIDATE_EMAIL)) $errors['contact_email'] = "Invalid email format.";
    if (!empty($input['latitude']) && !is_numeric($input['latitude'])) $errors['latitude'] = "Invalid latitude value.";
    if (!empty($input['longitude']) && !is_numeric($input['longitude'])) $errors['longitude'] = "Invalid longitude value.";

    // Image Upload Handling (Basic - needs more robust error checking and security)
    $uploaded_images = [];
    $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_file_size = 5 * 1024 * 1024; // 5MB

    if (isset($_FILES['property_images'])) {
        $image_files = $_FILES['property_images'];
        $num_files = count($image_files['name']);

        for ($i = 0; $i < $num_files; $i++) {
            if ($image_files['error'][$i] === UPLOAD_ERR_OK) {
                if ($image_files['size'][$i] > $max_file_size) {
                    $errors['property_images'] = "File '{$image_files['name'][$i]}' is too large (max 5MB).";
                    continue;
                }
                $file_mime_type = mime_content_type($image_files['tmp_name'][$i]);
                if (!in_array($file_mime_type, $allowed_mime_types)) {
                    $errors['property_images'] = "File '{$image_files['name'][$i]}' has an invalid type. Allowed: JPG, PNG, GIF, WebP.";
                    continue;
                }

                $image_extension = pathinfo($image_files['name'][$i], PATHINFO_EXTENSION);
                $image_name = uniqid('prop_', true) . '.' . $image_extension;
                $upload_path = '../../images/properties/' . $image_name; // Ensure this directory exists and is writable

                if (!is_dir('../../images/properties/')) {
                    mkdir('../../images/properties/', 0775, true); // Create if not exists
                }

                if (move_uploaded_file($image_files['tmp_name'][$i], $upload_path)) {
                    $uploaded_images[] = ['path' => 'images/properties/' . $image_name, 'is_primary' => ($i == 0 && isset($_POST['is_primary_image']) && $_POST['is_primary_image'] == $image_files['name'][$i])];
                } else {
                    $errors['property_images'] = "Failed to upload '{$image_files['name'][$i]}'. Check permissions or path.";
                }
            } elseif ($image_files['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $errors['property_images'] = "Error uploading '{$image_files['name'][$i]}': Error code " . $image_files['error'][$i];
            }
        }
        // If no primary image explicitly selected via radio, make the first uploaded one primary
        if (!empty($uploaded_images) && !in_array(true, array_column($uploaded_images, 'is_primary'))) {
            $uploaded_images[0]['is_primary'] = true;
        }
    }


    if (empty($errors)) {
        $mysqli->begin_transaction();
        try {
            $slug = generate_slug($input['title']);
            // Check if slug exists, append unique identifier if necessary
            $slug_check_sql = "SELECT id FROM properties WHERE slug = ?";
            $slug_stmt = $mysqli->prepare($slug_check_sql);
            $original_slug = $slug;
            $counter = 1;
            while (true) {
                $slug_stmt->bind_param("s", $slug);
                $slug_stmt->execute();
                $slug_stmt->store_result();
                if ($slug_stmt->num_rows == 0) {
                    break;
                }
                $slug = $original_slug . '-' . $counter++;
            }
            $slug_stmt->close();


            $sql = "INSERT INTO properties (title, slug, description, price, address, property_type_id, location_id, bedrooms, bathrooms, area_sqft, status, is_featured, contact_name, contact_email, contact_phone, latitude, longitude, agent_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $mysqli->prepare($sql);
            if ($stmt === false) {
                throw new Exception("Prepare failed: " . $mysqli->error);
            }

            // Assuming agent_id is the logged-in admin user for now, or null
            $agent_id = $_SESSION['admin_user_id'] ?? null;

            $stmt->bind_param("sssdssiiisssssssdi",
                $input['title'], $slug, $input['description'], $input['price'], $input['address'],
                $input['property_type_id'], $input['location_id'], $input['bedrooms'], $input['bathrooms'],
                $input['area_sqft'], $input['status'], $input['is_featured'], $input['contact_name'],
                $input['contact_email'], $input['contact_phone'], $input['latitude'], $input['longitude'],
                $agent_id
            );

            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            $property_id = $stmt->insert_id;
            $stmt->close();

            // Insert property images
            if ($property_id && !empty($uploaded_images)) {
                $img_sql = "INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)";
                $img_stmt = $mysqli->prepare($img_sql);
                if ($img_stmt === false) {
                    throw new Exception("Image prepare failed: " . $mysqli->error);
                }
                foreach ($uploaded_images as $img) {
                    $is_primary_val = (int)$img['is_primary'];
                    $img_stmt->bind_param("isi", $property_id, $img['path'], $is_primary_val);
                    if (!$img_stmt->execute()) {
                         throw new Exception("Image execute failed for {$img['path']}: " . $img_stmt->error);
                    }
                }
                $img_stmt->close();
            }

            // Insert property amenities
            if ($property_id && !empty($input['selected_amenities'])) {
                $amenity_sql = "INSERT INTO property_amenities (property_id, amenity_id) VALUES (?, ?)";
                $amenity_stmt = $mysqli->prepare($amenity_sql);
                 if ($amenity_stmt === false) {
                    throw new Exception("Amenity prepare failed: " . $mysqli->error);
                }
                foreach ($input['selected_amenities'] as $amenity_id) {
                    $amenity_stmt->bind_param("ii", $property_id, $amenity_id);
                    if (!$amenity_stmt->execute()) {
                        throw new Exception("Amenity execute failed for ID {$amenity_id}: " . $amenity_stmt->error);
                    }
                }
                $amenity_stmt->close();
            }

            $mysqli->commit();
            $_SESSION['success_message'] = "Property '{$input['title']}' added successfully!";
            redirect('index.php');

        } catch (Exception $e) {
            $mysqli->rollback();
            $errors['database'] = "Database error: " . $e->getMessage();
            // Clean up uploaded files if DB transaction fails
            foreach ($uploaded_images as $img) {
                if (file_exists('../../' . $img['path'])) {
                    unlink('../../' . $img['path']);
                }
            }
        }
    }
}

require_once '../includes/admin_header.php';
?>

<div class="admin-main-content">
    <header>
        <h1>Add New Property</h1>
        <a href="index.php" class="btn btn-secondary">Back to Properties</a>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>Please correct the following errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="create.php" method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="card">
            <div class="card-header"><h5>Property Details</h5></div>
            <div class="card-body">
                <div class="form-group">
                    <label for="title">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="title" class="form-control" value="<?php echo htmlspecialchars($input['title']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="5"><?php echo htmlspecialchars($input['description']); ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="price">Price <span class="text-danger">*</span></label>
                        <input type="number" name="price" id="price" class="form-control" step="0.01" value="<?php echo htmlspecialchars($input['price']); ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="for_sale" <?php if ($input['status'] == 'for_sale') echo 'selected'; ?>>For Sale</option>
                            <option value="for_rent" <?php if ($input['status'] == 'for_rent') echo 'selected'; ?>>For Rent</option>
                            <option value="sold" <?php if ($input['status'] == 'sold') echo 'selected'; ?>>Sold</option>
                            <option value="rented" <?php if ($input['status'] == 'rented') echo 'selected'; ?>>Rented</option>
                        </select>
                    </div>
                </div>
                 <div class="form-group form-check">
                    <input type="checkbox" name="is_featured" id="is_featured" class="form-check-input" value="1" <?php if ($input['is_featured']) echo 'checked'; ?>>
                    <label for="is_featured" class="form-check-label">Featured Property</label>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h5>Location & Type</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="property_type_id">Property Type <span class="text-danger">*</span></label>
                        <select name="property_type_id" id="property_type_id" class="form-control" required>
                            <option value="">Select Type...</option>
                            <?php foreach ($property_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>" <?php if ($input['property_type_id'] == $type['id']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="location_id">Location <span class="text-danger">*</span></label>
                        <select name="location_id" id="location_id" class="form-control" required>
                            <option value="">Select Location...</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo $loc['id']; ?>" <?php if ($input['location_id'] == $loc['id']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($loc['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="address">Full Address</label>
                    <input type="text" name="address" id="address" class="form-control" value="<?php echo htmlspecialchars($input['address']); ?>">
                </div>
                 <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="latitude">Latitude (Optional)</label>
                        <input type="text" name="latitude" id="latitude" class="form-control" value="<?php echo htmlspecialchars($input['latitude']); ?>" placeholder="e.g., 40.7128">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="longitude">Longitude (Optional)</label>
                        <input type="text" name="longitude" id="longitude" class="form-control" value="<?php echo htmlspecialchars($input['longitude']); ?>" placeholder="e.g., -74.0060">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h5>Features & Specs</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="bedrooms">Bedrooms</label>
                        <input type="number" name="bedrooms" id="bedrooms" class="form-control" min="0" value="<?php echo htmlspecialchars($input['bedrooms']); ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="bathrooms">Bathrooms</label>
                        <input type="number" name="bathrooms" id="bathrooms" class="form-control" min="0" value="<?php echo htmlspecialchars($input['bathrooms']); ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="area_sqft">Area (sqft)</label>
                        <input type="number" name="area_sqft" id="area_sqft" class="form-control" min="0" value="<?php echo htmlspecialchars($input['area_sqft']); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Amenities</label>
                    <div class="amenities-checkbox-group">
                        <?php foreach ($amenities_list as $amenity): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="amenities[]" id="amenity_<?php echo $amenity['id']; ?>" value="<?php echo $amenity['id']; ?>"
                                    <?php if (in_array($amenity['id'], $input['selected_amenities'])) echo 'checked'; ?>>
                                <label class="form-check-label" for="amenity_<?php echo $amenity['id']; ?>">
                                    <?php echo htmlspecialchars($amenity['name']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h5>Property Images</h5></div>
            <div class="card-body">
                <div class="form-group">
                    <label for="property_images">Upload Images (JPG, PNG, GIF, WebP - Max 5MB each)</label>
                    <input type="file" name="property_images[]" id="property_images" class="form-control" multiple accept="image/jpeg,image/png,image/gif,image/webp">
                    <small class="form-text text-muted">You can select multiple images. The first image selected can be marked as primary below, otherwise the first successfully uploaded image will be the primary.</small>
                </div>
                <div id="image-preview-container" class="mt-2"></div>
                <div id="primary-image-selector-container" class="mt-2"></div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h5>Contact Information (Agent/Owner)</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="contact_name">Contact Name</label>
                        <input type="text" name="contact_name" id="contact_name" class="form-control" value="<?php echo htmlspecialchars($input['contact_name']); ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="contact_email">Contact Email</label>
                        <input type="email" name="contact_email" id="contact_email" class="form-control" value="<?php echo htmlspecialchars($input['contact_email']); ?>">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="contact_phone">Contact Phone</label>
                        <input type="tel" name="contact_phone" id="contact_phone" class="form-control" value="<?php echo htmlspecialchars($input['contact_phone']); ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="form-group mt-4">
            <button type="submit" class="btn btn-primary">Add Property</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<style>
.amenities-checkbox-group .form-check {
    margin-right: 15px;
    margin-bottom: 10px;
}
#image-preview-container img {
    max-width: 150px;
    max-height: 150px;
    margin: 5px;
    border: 1px solid #ddd;
    padding: 2px;
}
/* Basic styling for Bootstrap 4 'row' and 'col-md-X' if not using Bootstrap CSS */
.row { display: flex; flex-wrap: wrap; margin-right: -15px; margin-left: -15px; }
.col-md-4, .col-md-6 { position: relative; width: 100%; padding-right: 15px; padding-left: 15px; }
@media (min-width: 768px) { /* md breakpoint */
    .col-md-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
    .col-md-6 { flex: 0 0 50%; max-width: 50%; }
}
.text-danger { color: #dc3545 !important; } /* For required field markers */
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const imageInput = document.getElementById('property_images');
    const previewContainer = document.getElementById('image-preview-container');
    const primarySelectorContainer = document.getElementById('primary-image-selector-container');

    imageInput.addEventListener('change', function(event) {
        previewContainer.innerHTML = ''; // Clear previous previews
        primarySelectorContainer.innerHTML = ''; // Clear previous primary selectors

        const files = event.target.files;
        if (files.length > 0) {
            let hasPrimarySelected = false;
            const primaryRadioGroupName = 'is_primary_image';

            let primarySelectorLabel = document.createElement('p');
            primarySelectorLabel.textContent = 'Select Primary Image:';
            if (files.length > 1) primarySelectorContainer.appendChild(primarySelectorLabel);

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = file.name;
                        previewContainer.appendChild(img);

                        if (files.length > 1) { // Only show radio buttons if more than one image
                            const radioDiv = document.createElement('div');
                            radioDiv.className = 'form-check form-check-inline';

                            const radio = document.createElement('input');
                            radio.type = 'radio';
                            radio.name = primaryRadioGroupName;
                            radio.className = 'form-check-input';
                            radio.id = 'primary_img_' + i;
                            radio.value = file.name; // Store file name to identify on server side
                            if (i === 0 && !hasPrimarySelected) { // Default check the first one
                                radio.checked = true;
                                hasPrimarySelected = true;
                            }

                            const label = document.createElement('label');
                            label.className = 'form-check-label';
                            label.htmlFor = 'primary_img_' + i;
                            label.textContent = file.name;

                            radioDiv.appendChild(radio);
                            radioDiv.appendChild(label);
                            primarySelectorContainer.appendChild(radioDiv);
                        }
                    }
                    reader.readAsDataURL(file);
                }
            }
        }
    });
});
</script>

<?php
require_once '../includes/admin_footer.php';
?>

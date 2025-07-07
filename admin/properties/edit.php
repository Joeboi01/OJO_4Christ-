<?php
// admin/properties/edit.php - Edit Property
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

require_admin_login();

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $_SESSION['error_message'] = "Invalid or missing property ID.";
    redirect('index.php');
}
$property_id = (int)$_GET['id'];

// Fetch existing property data
$property = null;
$stmt_prop = $mysqli->prepare("SELECT * FROM properties WHERE id = ?");
if ($stmt_prop) {
    $stmt_prop->bind_param("i", $property_id);
    $stmt_prop->execute();
    $result_prop = $stmt_prop->get_result();
    if ($result_prop->num_rows === 1) {
        $property = $result_prop->fetch_assoc();
    } else {
        $_SESSION['error_message'] = "Property not found.";
        redirect('index.php');
    }
    $stmt_prop->close();
} else {
    $_SESSION['error_message'] = "Error fetching property details: " . $mysqli->error;
    redirect('index.php');
}

// Fetch existing property images
$existing_images = [];
$stmt_imgs = $mysqli->prepare("SELECT id, image_path, is_primary FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC");
if ($stmt_imgs) {
    $stmt_imgs->bind_param("i", $property_id);
    $stmt_imgs->execute();
    $result_imgs = $stmt_imgs->get_result();
    $existing_images = $result_imgs->fetch_all(MYSQLI_ASSOC);
    $stmt_imgs->close();
}

// Fetch existing property amenities
$existing_amenities_ids = [];
$stmt_am = $mysqli->prepare("SELECT amenity_id FROM property_amenities WHERE property_id = ?");
if ($stmt_am) {
    $stmt_am->bind_param("i", $property_id);
    $stmt_am->execute();
    $result_am = $stmt_am->get_result();
    while ($row = $result_am->fetch_assoc()) {
        $existing_amenities_ids[] = $row['amenity_id'];
    }
    $stmt_am->close();
}


// Fetch property types, locations, and amenities for dropdowns/checkboxes
$property_types = [];
$locations = [];
$amenities_list = []; // Full list of available amenities

$result_types = $mysqli->query("SELECT id, name FROM property_types ORDER BY name ASC");
if ($result_types) $property_types = $result_types->fetch_all(MYSQLI_ASSOC);

$result_locations = $mysqli->query("SELECT id, name FROM locations ORDER BY name ASC");
if ($result_locations) $locations = $result_locations->fetch_all(MYSQLI_ASSOC);

$result_amenities_full = $mysqli->query("SELECT id, name FROM amenities ORDER BY name ASC");
if ($result_amenities_full) $amenities_list = $result_amenities_full->fetch_all(MYSQLI_ASSOC);


$errors = [];
// Initialize input with existing data
$input = [
    'title' => $property['title'] ?? '',
    'description' => $property['description'] ?? '',
    'price' => $property['price'] ?? '',
    'address' => $property['address'] ?? '',
    'property_type_id' => $property['property_type_id'] ?? '',
    'location_id' => $property['location_id'] ?? '',
    'bedrooms' => $property['bedrooms'] ?? '',
    'bathrooms' => $property['bathrooms'] ?? '',
    'area_sqft' => $property['area_sqft'] ?? '',
    'status' => $property['status'] ?? 'for_sale',
    'is_featured' => $property['is_featured'] ?? 0,
    'contact_name' => $property['contact_name'] ?? '',
    'contact_email' => $property['contact_email'] ?? '',
    'contact_phone' => $property['contact_phone'] ?? '',
    'latitude' => $property['latitude'] ?? '',
    'longitude' => $property['longitude'] ?? '',
    'selected_amenities' => $existing_amenities_ids // Pre-fill selected amenities
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate inputs (similar to create.php)
    $input['title'] = sanitize_input($_POST['title'] ?? $property['title']);
    // slug will be updated if title changes
    $input['description'] = sanitize_input($_POST['description'] ?? $property['description']);
    $input['price'] = filter_var($_POST['price'] ?? $property['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $input['address'] = sanitize_input($_POST['address'] ?? $property['address']);
    $input['property_type_id'] = filter_var($_POST['property_type_id'] ?? $property['property_type_id'], FILTER_VALIDATE_INT);
    $input['location_id'] = filter_var($_POST['location_id'] ?? $property['location_id'], FILTER_VALIDATE_INT);
    $input['bedrooms'] = filter_var($_POST['bedrooms'] ?? $property['bedrooms'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $input['bathrooms'] = filter_var($_POST['bathrooms'] ?? $property['bathrooms'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $input['area_sqft'] = filter_var($_POST['area_sqft'] ?? $property['area_sqft'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 0]]);
    $input['status'] = in_array($_POST['status'] ?? $property['status'], ['for_sale', 'for_rent', 'sold', 'rented']) ? $_POST['status'] : $property['status'];
    $input['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    $input['contact_name'] = sanitize_input($_POST['contact_name'] ?? $property['contact_name']);
    $input['contact_email'] = filter_var($_POST['contact_email'] ?? $property['contact_email'], FILTER_SANITIZE_EMAIL);
    $input['contact_phone'] = sanitize_input($_POST['contact_phone'] ?? $property['contact_phone']);
    $input['latitude'] = filter_var($_POST['latitude'] ?? $property['latitude'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $input['longitude'] = filter_var($_POST['longitude'] ?? $property['longitude'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $input['selected_amenities'] = isset($_POST['amenities']) && is_array($_POST['amenities']) ? array_map('intval', $_POST['amenities']) : [];

    // Basic Validation
    if (empty($input['title'])) $errors['title'] = "Title is required.";
    if (empty($input['price']) || !is_numeric($input['price']) || $input['price'] <= 0) $errors['price'] = "Valid price is required.";
    if (empty($input['property_type_id'])) $errors['property_type_id'] = "Property type is required.";
    if (empty($input['location_id'])) $errors['location_id'] = "Location is required.";
    if (!empty($input['contact_email']) && !filter_var($input['contact_email'], FILTER_VALIDATE_EMAIL)) $errors['contact_email'] = "Invalid email format.";


    // Image Upload Handling
    $uploaded_images_paths = []; // Store paths of newly uploaded images for DB insert
    $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_file_size = 5 * 1024 * 1024; // 5MB

    if (isset($_FILES['property_images_new'])) {
        $image_files = $_FILES['property_images_new'];
        $num_files = count($image_files['name']);

        for ($i = 0; $i < $num_files; $i++) {
            if ($image_files['error'][$i] === UPLOAD_ERR_OK) {
                if ($image_files['size'][$i] > $max_file_size) {
                    $errors['property_images_new'] = "File '{$image_files['name'][$i]}' is too large (max 5MB)."; continue;
                }
                $file_mime_type = mime_content_type($image_files['tmp_name'][$i]);
                if (!in_array($file_mime_type, $allowed_mime_types)) {
                    $errors['property_images_new'] = "File '{$image_files['name'][$i]}' has an invalid type."; continue;
                }
                $image_extension = pathinfo($image_files['name'][$i], PATHINFO_EXTENSION);
                $image_name = uniqid('prop_', true) . '.' . $image_extension;
                $upload_path = '../../images/properties/' . $image_name;
                if (!is_dir('../../images/properties/')) mkdir('../../images/properties/', 0775, true);
                if (move_uploaded_file($image_files['tmp_name'][$i], $upload_path)) {
                    $uploaded_images_paths[] = 'images/properties/' . $image_name;
                } else {
                    $errors['property_images_new'] = "Failed to upload '{$image_files['name'][$i]}'.";
                }
            } elseif ($image_files['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $errors['property_images_new'] = "Error uploading '{$image_files['name'][$i]}': Code " . $image_files['error'][$i];
            }
        }
    }

    // Handle image deletion
    $images_to_delete_ids = isset($_POST['delete_images']) && is_array($_POST['delete_images']) ? array_map('intval', $_POST['delete_images']) : [];
    $images_to_delete_paths = [];
    if (!empty($images_to_delete_ids)) {
        $ids_placeholder = implode(',', array_fill(0, count($images_to_delete_ids), '?'));
        $stmt_get_paths = $mysqli->prepare("SELECT id, image_path FROM property_images WHERE id IN ($ids_placeholder) AND property_id = ?");
        if($stmt_get_paths){
            $types = str_repeat('i', count($images_to_delete_ids)) . 'i';
            $stmt_get_paths->bind_param($types, ...$images_to_delete_ids, $property_id);
            $stmt_get_paths->execute();
            $result_paths = $stmt_get_paths->get_result();
            while($img_row = $result_paths->fetch_assoc()){
                $images_to_delete_paths[$img_row['id']] = $img_row['image_path'];
            }
            $stmt_get_paths->close();
        }
    }

    // Handle setting primary image
    $primary_image_id_new = isset($_POST['set_primary_image']) ? (int)$_POST['set_primary_image'] : null;
    // If new images were uploaded, and a new primary is selected from them (by file name)
    $primary_image_new_upload_name = isset($_POST['is_primary_image_new_upload']) ? $_POST['is_primary_image_new_upload'] : null;


    if (empty($errors)) {
        $mysqli->begin_transaction();
        try {
            // Update slug if title changed
            $slug = $property['slug'];
            if ($input['title'] !== $property['title']) {
                $slug = generate_slug($input['title']);
                $slug_check_sql = "SELECT id FROM properties WHERE slug = ? AND id != ?";
                $slug_stmt = $mysqli->prepare($slug_check_sql);
                $original_slug = $slug;
                $counter = 1;
                while (true) {
                    $slug_stmt->bind_param("si", $slug, $property_id);
                    $slug_stmt->execute();
                    $slug_stmt->store_result();
                    if ($slug_stmt->num_rows == 0) break;
                    $slug = $original_slug . '-' . $counter++;
                }
                $slug_stmt->close();
            }

            $sql = "UPDATE properties SET title=?, slug=?, description=?, price=?, address=?, property_type_id=?, location_id=?, bedrooms=?, bathrooms=?, area_sqft=?, status=?, is_featured=?, contact_name=?, contact_email=?, contact_phone=?, latitude=?, longitude=?, agent_id=? WHERE id=?";
            $stmt = $mysqli->prepare($sql);
            if ($stmt === false) throw new Exception("Prepare failed: " . $mysqli->error);

            $agent_id = $_SESSION['admin_user_id'] ?? $property['agent_id']; // Keep existing or update

            $stmt->bind_param("sssdssiiisssssssdii",
                $input['title'], $slug, $input['description'], $input['price'], $input['address'],
                $input['property_type_id'], $input['location_id'], $input['bedrooms'], $input['bathrooms'],
                $input['area_sqft'], $input['status'], $input['is_featured'], $input['contact_name'],
                $input['contact_email'], $input['contact_phone'], $input['latitude'], $input['longitude'],
                $agent_id, $property_id
            );
            if (!$stmt->execute()) throw new Exception("Execute failed: " . $stmt->error);
            $stmt->close();

            // Delete marked images
            if (!empty($images_to_delete_ids)) {
                $del_img_stmt = $mysqli->prepare("DELETE FROM property_images WHERE id = ? AND property_id = ?");
                if(!$del_img_stmt) throw new Exception("Prepare delete image failed: ".$mysqli->error);
                foreach ($images_to_delete_ids as $img_id_to_del) {
                    $del_img_stmt->bind_param("ii", $img_id_to_del, $property_id);
                    if(!$del_img_stmt->execute()) throw new Exception("Execute delete image failed for ID {$img_id_to_del}: ".$del_img_stmt->error);
                    // Physically delete file
                    if (isset($images_to_delete_paths[$img_id_to_del]) && file_exists('../../' . $images_to_delete_paths[$img_id_to_del])) {
                        unlink('../../' . $images_to_delete_paths[$img_id_to_del]);
                    }
                }
                $del_img_stmt->close();
            }

            // Add new images
            $newly_inserted_image_ids_map = []; // map name to id
            if (!empty($uploaded_images_paths)) {
                $img_sql = "INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)";
                $img_stmt = $mysqli->prepare($img_sql);
                if ($img_stmt === false) throw new Exception("Image prepare failed: " . $mysqli->error);
                foreach ($uploaded_images_paths as $idx => $path) {
                    $is_primary_val = 0; // Default to not primary for new uploads initially
                    $img_stmt->bind_param("isi", $property_id, $path, $is_primary_val);
                    if (!$img_stmt->execute()) throw new Exception("Image execute failed for {$path}: " . $img_stmt->error);
                    // Store original name against new ID for primary selection from new uploads
                    $original_file_name_for_new_upload = $_FILES['property_images_new']['name'][$idx];
                    $newly_inserted_image_ids_map[$original_file_name_for_new_upload] = $img_stmt->insert_id;
                }
                $img_stmt->close();
            }

            // Set primary image
            // Reset current primary if a new one is chosen OR if the current primary is deleted
            $current_primary_deleted = false;
            foreach($existing_images as $ex_img){
                if($ex_img['is_primary'] && in_array($ex_img['id'], $images_to_delete_ids)){
                    $current_primary_deleted = true;
                    break;
                }
            }

            if ($primary_image_id_new || $primary_image_new_upload_name || $current_primary_deleted) {
                 // First, set all to not primary for this property
                $reset_primary_stmt = $mysqli->prepare("UPDATE property_images SET is_primary = 0 WHERE property_id = ?");
                if(!$reset_primary_stmt) throw new Exception("Reset primary prepare failed: ".$mysqli->error);
                $reset_primary_stmt->bind_param("i", $property_id);
                $reset_primary_stmt->execute();
                $reset_primary_stmt->close();

                $actual_primary_id_to_set = null;
                if ($primary_image_id_new && !in_array($primary_image_id_new, $images_to_delete_ids)) { // If an existing image is chosen as new primary
                    $actual_primary_id_to_set = $primary_image_id_new;
                } elseif ($primary_image_new_upload_name && isset($newly_inserted_image_ids_map[$primary_image_new_upload_name])) { // If a newly uploaded image is chosen
                     $actual_primary_id_to_set = $newly_inserted_image_ids_map[$primary_image_new_upload_name];
                }

                if($actual_primary_id_to_set){
                    $set_primary_stmt = $mysqli->prepare("UPDATE property_images SET is_primary = 1 WHERE id = ? AND property_id = ?");
                    if(!$set_primary_stmt) throw new Exception("Set primary prepare failed: ".$mysqli->error);
                    $set_primary_stmt->bind_param("ii", $actual_primary_id_to_set, $property_id);
                    $set_primary_stmt->execute();
                    $set_primary_stmt->close();
                } elseif (empty($actual_primary_id_to_set) && !$current_primary_deleted) {
                    // If no new primary set and old one not deleted, but if all images were deleted, this will not run.
                    // If all images are gone, there's no primary. If some remain, make the first one primary.
                    $remaining_images_stmt = $mysqli->query("SELECT id FROM property_images WHERE property_id = {$property_id} ORDER BY id ASC LIMIT 1");
                    if ($remaining_images_stmt && $remaining_images_stmt->num_rows > 0) {
                        $first_remaining_id = $remaining_images_stmt->fetch_assoc()['id'];
                        $mysqli->query("UPDATE property_images SET is_primary = 1 WHERE id = {$first_remaining_id} AND property_id = {$property_id}");
                    }
                }
            }


            // Update amenities (delete all existing then re-add selected)
            $del_amen_stmt = $mysqli->prepare("DELETE FROM property_amenities WHERE property_id = ?");
            if(!$del_amen_stmt) throw new Exception("Delete amenities prepare failed: ".$mysqli->error);
            $del_amen_stmt->bind_param("i", $property_id);
            $del_amen_stmt->execute();
            $del_amen_stmt->close();

            if (!empty($input['selected_amenities'])) {
                $amenity_sql = "INSERT INTO property_amenities (property_id, amenity_id) VALUES (?, ?)";
                $amenity_stmt = $mysqli->prepare($amenity_sql);
                if ($amenity_stmt === false) throw new Exception("Amenity prepare failed: " . $mysqli->error);
                foreach ($input['selected_amenities'] as $amenity_id) {
                    $amenity_stmt->bind_param("ii", $property_id, $amenity_id);
                    if (!$amenity_stmt->execute()) throw new Exception("Amenity execute failed for ID {$amenity_id}: " . $amenity_stmt->error);
                }
                $amenity_stmt->close();
            }

            $mysqli->commit();
            $_SESSION['success_message'] = "Property '{$input['title']}' (ID: {$property_id}) updated successfully!";
            redirect('index.php');

        } catch (Exception $e) {
            $mysqli->rollback();
            $errors['database'] = "Database error: " . $e->getMessage();
            // Clean up newly uploaded files if DB transaction fails
            foreach ($uploaded_images_paths as $path) {
                if (file_exists('../../' . $path)) {
                    unlink('../../' . $path);
                }
            }
        }
    }
}

require_once '../includes/admin_header.php';
?>

<div class="admin-main-content">
    <header>
        <h1>Edit Property: <?php echo htmlspecialchars($property['title']); ?></h1>
        <a href="index.php" class="btn btn-secondary">Back to Properties</a>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>Please correct the following errors:</strong>
            <ul>
                <?php foreach ($errors as $key => $error): ?>
                    <li><?php echo htmlspecialchars($error); ?> (<?php echo $key;?>)</li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="edit.php?id=<?php echo $property_id; ?>" method="POST" enctype="multipart/form-data" class="admin-form">
        <!-- Property Details Card -->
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

        <!-- Location & Type Card -->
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

        <!-- Features & Specs Card -->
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

        <!-- Property Images Card -->
        <div class="card mt-3">
            <div class="card-header"><h5>Manage Property Images</h5></div>
            <div class="card-body">
                <label>Existing Images:</label>
                <div id="existing-images-container" class="mb-3">
                    <?php if (empty($existing_images)): ?>
                        <p>No images currently uploaded for this property.</p>
                    <?php else: ?>
                        <div class="row">
                        <?php foreach($existing_images as $img): ?>
                            <div class="col-md-3 col-sm-4 col-6 mb-2 text-center existing-image-item">
                                <img src="../../<?php echo htmlspecialchars($img['image_path']); ?>" alt="Property Image" class="img-fluid img-thumbnail" style="max-height: 120px;">
                                <div class="mt-1">
                                    <input type="checkbox" name="delete_images[]" id="delete_img_<?php echo $img['id']; ?>" value="<?php echo $img['id']; ?>">
                                    <label for="delete_img_<?php echo $img['id']; ?>" class="small">Mark to Delete</label>
                                </div>
                                <div class="mt-1">
                                    <input type="radio" name="set_primary_image" id="primary_img_<?php echo $img['id']; ?>" value="<?php echo $img['id']; ?>" <?php if($img['is_primary']) echo 'checked'; ?>>
                                    <label for="primary_img_<?php echo $img['id']; ?>" class="small">Set as Primary</label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <hr>
                <div class="form-group">
                    <label for="property_images_new">Upload New Images (JPG, PNG, GIF, WebP - Max 5MB each)</label>
                    <input type="file" name="property_images_new[]" id="property_images_new" class="form-control" multiple accept="image/jpeg,image/png,image/gif,image/webp">
                    <small class="form-text text-muted">Select new images to add. You can select a primary image from new uploads below if any are chosen.</small>
                </div>
                <div id="new-image-preview-container" class="mt-2"></div>
                <div id="new-primary-image-selector-container" class="mt-2"></div>
            </div>
        </div>

        <!-- Contact Information Card -->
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
            <button type="submit" class="btn btn-primary">Update Property</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<style> /* Styles are similar to create.php, can be centralized */
.amenities-checkbox-group .form-check { margin-right: 15px; margin-bottom: 10px; }
#new-image-preview-container img, .existing-image-item img { max-width: 150px; max-height: 150px; margin: 5px; border: 1px solid #ddd; padding: 2px; }
.existing-image-item .small { font-size: 0.8rem; }
.row { display: flex; flex-wrap: wrap; margin-right: -15px; margin-left: -15px; }
.col-md-3, .col-md-4, .col-md-6, .col-sm-4, .col-6 { position: relative; width: 100%; padding-right: 15px; padding-left: 15px; }
@media (min-width: 576px) { /* sm breakpoint */
    .col-sm-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
}
@media (min-width: 768px) { /* md breakpoint */
    .col-md-3 { flex: 0 0 25%; max-width: 25%; }
    .col-md-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
    .col-md-6 { flex: 0 0 50%; max-width: 50%; }
}
.col-6 { flex: 0 0 50%; max-width: 50%; } /* For smaller screens */
.text-danger { color: #dc3545 !important; }
.img-thumbnail { padding: .25rem; background-color: #fff; border: 1px solid #dee2e6; border-radius: .25rem; max-width: 100%; height: auto; }
.img-fluid { max-width: 100%; height: auto; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const newImageInput = document.getElementById('property_images_new');
    const newPreviewContainer = document.getElementById('new-image-preview-container');
    const newPrimarySelectorContainer = document.getElementById('new-primary-image-selector-container');

    newImageInput.addEventListener('change', function(event) {
        newPreviewContainer.innerHTML = '';
        newPrimarySelectorContainer.innerHTML = '';

        const files = event.target.files;
        if (files.length > 0) {
            let hasPrimarySelected = false;
            const primaryRadioGroupName = 'is_primary_image_new_upload'; // Different name for new uploads

            let primarySelectorLabel = document.createElement('p');
            primarySelectorLabel.textContent = 'Select Primary Among New Images:';
             if (files.length > 0) newPrimarySelectorContainer.appendChild(primarySelectorLabel);


            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = file.name;
                        newPreviewContainer.appendChild(img);

                        // Radio button for new primary selection (among new files)
                        // Only if more than one new file, or if there are existing files (to give option to change primary to a new one)
                        // The main "set_primary_image" radio group handles existing images.
                        // This one is for "if I upload multiple new ones, which of THESE is primary"

                        const radioDiv = document.createElement('div');
                        radioDiv.className = 'form-check form-check-inline';

                        const radio = document.createElement('input');
                        radio.type = 'radio';
                        radio.name = primaryRadioGroupName;
                        radio.className = 'form-check-input';
                        radio.id = 'new_primary_img_' + i;
                        radio.value = file.name; // Store file name
                        if (i === 0 && !hasPrimarySelected) {
                            radio.checked = true;
                            hasPrimarySelected = true;
                        }

                        const label = document.createElement('label');
                        label.className = 'form-check-label';
                        label.htmlFor = 'new_primary_img_' + i;
                        label.textContent = file.name;

                        radioDiv.appendChild(radio);
                        radioDiv.appendChild(label);
                        newPrimarySelectorContainer.appendChild(radioDiv);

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

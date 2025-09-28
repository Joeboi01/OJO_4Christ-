<?php
// Include auth guard and database connection
require_once "includes/auth.php";
require_once "includes/db.php";

$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$customer = null;

// Fetch customer details
if ($customer_id > 0) {
    $sql = "SELECT firstname, lastname FROM customers WHERE id = ?";
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            $customer = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

if (!$customer) {
    die("Error: Customer not found.");
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $measurement_name = trim($_POST['measurement_name']);
    $gender = trim($_POST['gender']);
    $measurement_data = $_POST['measurements']; // Array of measurements
    $collection_date = trim($_POST['collection_date']);
    $material_image_path = null;

    // Handle file upload
    if (isset($_FILES['material_image']) && $_FILES['material_image']['error'] == 0) {
        $target_dir = "assets/images/";
        $image_name = time() . '_' . basename($_FILES["material_image"]["name"]);
        $target_file = $target_dir . $image_name;

        // Move the uploaded file
        if (move_uploaded_file($_FILES["material_image"]["tmp_name"], $target_file)) {
            $material_image_path = $target_file;
        }
    }

    // Convert measurement data to JSON
    $measurement_data_json = json_encode($measurement_data);

    // Insert into database
    $sql = "INSERT INTO measurements (customer_id, measurement_name, gender, measurement_data, material_image, collection_date) VALUES (?, ?, ?, ?, ?, ?)";
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("isssss", $customer_id, $measurement_name, $gender, $measurement_data_json, $material_image_path, $collection_date);

        if ($stmt->execute()) {
            // Redirect to customer's dashboard or measurement list
            header("location: dashboard.php?customer_id=" . $customer_id);
            exit;
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

$mysqli->close();
?>

<?php include 'includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/measurements.css">

<div class="measurements-header">
    <h2>New Measurement for <?php echo htmlspecialchars($customer['firstname'] . ' ' . $customer['lastname']); ?></h2>
</div>

<form action="measurements.php?customer_id=<?php echo $customer_id; ?>" method="post" enctype="multipart/form-data">
    <div class="form-group">
        <label for="measurement_name">Measurement Name (e.g., Asoebi, Casual)</label>
        <input type="text" id="measurement_name" name="measurement_name" required>
    </div>

    <!-- Gender Toggle -->
    <div class="gender-toggle">
        <label>Gender:</label>
        <div class="toggle-switch">
            <button type="button" id="male-btn" class="active" onclick="showForm('male')">Male</button>
            <button type="button" id="female-btn" onclick="showForm('female')">Female</button>
        </div>
        <input type="hidden" name="gender" id="gender" value="male">
    </div>

    <!-- Male Measurement Form -->
    <div id="male-form" class="measurement-form">
        <h3>Male Measurements</h3>
        <div class="form-grid">
            <input type="text" name="measurements[male][shirt_length]" placeholder="Shirt Length">
            <input type="text" name="measurements[male][shoulder]" placeholder="Shoulder">
            <input type="text" name="measurements[male][chest]" placeholder="Chest">
            <input type="text" name="measurements[male][sleeve]" placeholder="Sleeve">
            <input type="text" name="measurements[male][neck]" placeholder="Neck">
            <input type="text" name="measurements[male][trouser_length]" placeholder="Trouser Length">
            <input type="text" name="measurements[male][waist]" placeholder="Waist">
            <input type="text" name="measurements[male][thigh]" placeholder="Thigh">
            <input type="text" name="measurements[male][inseam]" placeholder="Inseam">
            <input type="text" name="measurements[male][ankle]" placeholder="Ankle">
        </div>
    </div>

    <!-- Female Measurement Form -->
    <div id="female-form" class="measurement-form" style="display: none;">
        <h3>Female Measurements</h3>
        <div class="form-grid">
            <input type="text" name="measurements[female][bust]" placeholder="Bust">
            <input type="text" name="measurements[female][under_bust]" placeholder="Under Bust">
            <input type="text" name="measurements[female][waist]" placeholder="Waist">
            <input type="text" name="measurements[female][hips]" placeholder="Hips">
            <input type="text" name="measurements[female][shoulder_to_waist]" placeholder="Shoulder to Waist">
            <input type="text" name="measurements[female][shoulder_to_hip]" placeholder="Shoulder to Hip">
            <input type="text" name="measurements[female][dress_length]" placeholder="Dress Length">
            <input type="text" name="measurements[female][sleeve_length]" placeholder="Sleeve Length">
            <input type="text" name="measurements[female][skirt_length]" placeholder="Skirt Length">
        </div>
    </div>

    <div class="form-group">
        <label for="material_image">Upload Material Picture</label>
        <input type="file" id="material_image" name="material_image" accept="image/*">
    </div>

    <div class="form-group">
        <label for="collection_date">Collection Date</label>
        <input type="date" id="collection_date" name="collection_date" required>
    </div>

    <button type="submit" class="btn">Save Measurement</button>
</form>

<?php include 'includes/navbar.php'; ?>
<script src="assets/js/measurements.js"></script>
<?php include 'includes/footer.php'; ?>
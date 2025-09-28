<?php
// Include auth guard and database connection
require_once "includes/auth.php";
require_once "includes/db.php";

$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
// In a real scenario, you'd also pass a measurement_id to link the style to.
// For simplicity, we'll just link to the customer and assume the latest measurement.
// A better approach would be to select a measurement on this page.

$customer = null;
// Fetch customer details
if ($customer_id > 0) {
    // Get the most recent measurement_id for this customer
    $measurement_res = $mysqli->query("SELECT id FROM measurements WHERE customer_id = $customer_id ORDER BY created_at DESC LIMIT 1");
    if ($measurement_res->num_rows > 0) {
        $measurement_id = $measurement_res->fetch_assoc()['id'];
    } else {
        die("No measurements found for this customer. Please add a measurement first.");
    }

    $stmt = $mysqli->prepare("SELECT firstname, lastname FROM customers WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $customer = $result->fetch_assoc();
    }
    $stmt->close();
}

if (!$customer) {
    die("Error: Customer not found.");
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $style_url = trim($_POST['style_url']);
    $notes = trim($_POST['notes']);

    if (!empty($style_url)) {
        $sql = "INSERT INTO styles (customer_id, measurement_id, style_url, notes) VALUES (?, ?, ?, ?)";
        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param("iiss", $customer_id, $measurement_id, $style_url, $notes);

            if ($stmt->execute()) {
                // Redirect to finance page to complete the order
                header("location: finance.php?customer_id=" . $customer_id);
                exit;
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

$mysqli->close();
?>

<?php include 'includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/styles.css">

<div class="styles-header">
    <h2>Select a Style for <?php echo htmlspecialchars($customer['firstname'] . ' ' . $customer['lastname']); ?></h2>
    <p>Browse Pinterest for styles. When you find one you like, copy its URL and paste it below.</p>
</div>

<!-- Pinterest Iframe -->
<div class="pinterest-iframe-container">
    <iframe src="https://www.pinterest.com/" width="100%" height="500px" frameborder="0"></iframe>
</div>

<!-- Style Form -->
<div class="style-form-container">
    <form action="styles.php?customer_id=<?php echo $customer_id; ?>" method="post">
        <div class="form-group">
            <label for="style_url">Paste Style URL Here</label>
            <input type="url" id="style_url" name="style_url" placeholder="https://www.pinterest.com/pin/..." required>
        </div>
        <div class="form-group">
            <label for="notes">Style Notes (e.g., sleeve type, neckline)</label>
            <textarea id="notes" name="notes" rows="4" placeholder="Add any specific instructions..."></textarea>
        </div>
        <button type="submit" class="btn">Save Style</button>
    </form>
</div>

<?php include 'includes/navbar.php'; ?>
<script src="assets/js/styles.js"></script>
<?php include 'includes/footer.php'; ?>
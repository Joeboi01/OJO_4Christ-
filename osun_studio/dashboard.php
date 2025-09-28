<?php
// Include auth guard
require_once "includes/auth.php";
// Include database connection
require_once "includes/db.php";

$search_term = "";
$customers = [];

// Handle Add Customer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_customer'])) {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $phone = trim($_POST['phone']);

    if (!empty($firstname) && !empty($lastname) && !empty($phone)) {
        $sql = "INSERT INTO customers (firstname, lastname, phone) VALUES (?, ?, ?)";
        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param("sss", $firstname, $lastname, $phone);
            $stmt->execute();
            $stmt->close();
            // Refresh the page to show the new customer
            header("location: dashboard.php");
            exit;
        }
    }
}

// Handle Search
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['search'])) {
    $search_term = trim($_GET['search']);
    $sql = "SELECT id, firstname, lastname, phone, created_at FROM customers WHERE firstname LIKE ? OR lastname LIKE ? OR phone LIKE ? ORDER BY created_at DESC";
    if ($stmt = $mysqli->prepare($sql)) {
        $search_param = "%" . $search_term . "%";
        $stmt->bind_param("sss", $search_param, $search_param, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        $customers = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} else {
    // Fetch all customers
    $sql = "SELECT id, firstname, lastname, phone, created_at FROM customers ORDER BY created_at DESC";
    $result = $mysqli->query($sql);
    $customers = $result->fetch_all(MYSQLI_ASSOC);
}

$mysqli->close();
?>

<?php include 'includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/dashboard.css">
<link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">


<div class="dashboard-header">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h1>
    <p>Manage your customers below.</p>
</div>

<!-- Add Customer Form -->
<div class="add-customer-form">
    <h3>Add New Customer</h3>
    <form action="dashboard.php" method="post">
        <input type="text" name="firstname" placeholder="First Name" required>
        <input type="text" name="lastname" placeholder="Last Name" required>
        <input type="text" name="phone" placeholder="Phone Number" required>
        <button type="submit" name="add_customer" class="btn">Add Customer</button>
    </form>
</div>

<!-- Search Form -->
<div class="search-container">
    <form action="dashboard.php" method="get">
        <input type="text" name="search" placeholder="Search by name or phone..." value="<?php echo htmlspecialchars($search_term); ?>">
        <button type="submit" class="btn"><i class='bx bx-search'></i></button>
    </form>
</div>

<!-- Customer List -->
<div class="customer-list">
    <h3>Customer List</h3>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($customers)): ?>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($customer['firstname'] . ' ' . $customer['lastname']); ?></td>
                        <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                        <td class="actions">
                            <a href="measurements.php?customer_id=<?php echo $customer['id']; ?>" class="btn-action"><i class='bx bx-ruler'></i> Add Measurement</a>
                            <a href="finance.php?customer_id=<?php echo $customer['id']; ?>" class="btn-action"><i class='bx bx-money'></i> View Finance</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3">No customers found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<?php include 'includes/navbar.php'; ?>
<?php include 'includes/footer.php'; ?>
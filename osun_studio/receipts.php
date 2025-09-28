<?php
// Include auth guard and database connection
require_once "includes/auth.php";
require_once "includes/db.php";

$customers = [];
$finance_records = [];
$selected_customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

// Fetch all customers for the dropdown
$customer_result = $mysqli->query("SELECT id, firstname, lastname FROM customers ORDER BY firstname, lastname");
if ($customer_result) {
    $customers = $customer_result->fetch_all(MYSQLI_ASSOC);
}

// If a customer is selected, fetch their finance records
if ($selected_customer_id > 0) {
    $sql = "SELECT f.id, s.notes, f.total_amount, f.order_date
            FROM finances f
            JOIN styles s ON f.style_id = s.id
            WHERE f.customer_id = ?
            ORDER BY f.order_date DESC";

    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("i", $selected_customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $finance_records = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

$mysqli->close();
?>

<?php include 'includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/receipts.css">

<div class="receipts-header">
    <h2>Generate Receipts</h2>
    <p>Select a customer to view their orders and generate a receipt.</p>
</div>

<!-- Customer Selection Form -->
<div class="customer-selection">
    <form action="receipts.php" method="get">
        <label for="customer_id">Select a Customer:</label>
        <select id="customer_id" name="customer_id" onchange="this.form.submit()">
            <option value="">-- Choose a Customer --</option>
            <?php foreach ($customers as $customer): ?>
                <option value="<?php echo $customer['id']; ?>" <?php if ($selected_customer_id == $customer['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($customer['firstname'] . ' ' . $customer['lastname']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<!-- Orders List -->
<?php if ($selected_customer_id > 0 && !empty($finance_records)): ?>
<div class="orders-list">
    <h3>Orders for Selected Customer</h3>
    <table>
        <thead>
            <tr>
                <th>Order Date</th>
                <th>Style Notes</th>
                <th>Total Amount</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($finance_records as $record): ?>
                <tr>
                    <td><?php echo htmlspecialchars($record['order_date']); ?></td>
                    <td><?php echo htmlspecialchars($record['notes']); ?></td>
                    <td>$<?php echo htmlspecialchars(number_format($record['total_amount'], 2)); ?></td>
                    <td>
                        <a href="generate_receipt.php?finance_id=<?php echo $record['id']; ?>" target="_blank" class="btn">Generate PDF</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php elseif ($selected_customer_id > 0): ?>
    <p class="no-orders">No orders found for this customer.</p>
<?php endif; ?>


<?php include 'includes/navbar.php'; ?>
<?php include 'includes/footer.php'; ?>
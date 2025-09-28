<?php
// Include auth guard and database connection
require_once "includes/auth.php";
require_once "includes/db.php";

$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$customer = null;
$styles = [];
$finance_records = [];
$finance_summary = null;

// Fetch customer details
if ($customer_id > 0) {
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

// Fetch styles that do not have a finance record yet
$sql_styles = "SELECT s.id, s.notes FROM styles s LEFT JOIN finances f ON s.id = f.style_id WHERE s.customer_id = ? AND f.id IS NULL";
if($stmt_styles = $mysqli->prepare($sql_styles)) {
    $stmt_styles->bind_param("i", $customer_id);
    $stmt_styles->execute();
    $result_styles = $stmt_styles->get_result();
    $styles = $result_styles->fetch_all(MYSQLI_ASSOC);
    $stmt_styles->close();
}


// Handle form submission for new finance record
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_finance'])) {
    $style_id = (int)$_POST['style_id'];
    $total_amount = (float)$_POST['total_amount'];
    $deposit_paid = (float)$_POST['deposit_paid'];
    $order_date = date('Y-m-d');
    $collection_date = $_POST['collection_date'];
    $status = $_POST['status'];

    $sql = "INSERT INTO finances (customer_id, style_id, total_amount, deposit_paid, order_date, collection_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)";
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("iiddsss", $customer_id, $style_id, $total_amount, $deposit_paid, $order_date, $collection_date, $status);
        $stmt->execute();
        $stmt->close();
        header("location: finance.php?customer_id=" . $customer_id);
        exit;
    }
}

// Fetch existing finance records for the customer
$sql_finances = "SELECT f.id, st.notes, f.total_amount, f.deposit_paid, f.balance, f.collection_date, f.status FROM finances f JOIN styles st ON f.style_id = st.id WHERE f.customer_id = ? ORDER BY f.order_date DESC";
if($stmt_finances = $mysqli->prepare($sql_finances)){
    $stmt_finances->bind_param("i", $customer_id);
    $stmt_finances->execute();
    $result_finances = $stmt_finances->get_result();
    $finance_records = $result_finances->fetch_all(MYSQLI_ASSOC);
    $stmt_finances->close();
}


// Fetch finance summary for admin
if ($_SESSION['role'] === 'admin') {
    $result = $mysqli->query("SELECT SUM(total_amount) as total_earnings, SUM(deposit_paid) as total_deposits, SUM(balance) as total_balances FROM finances");
    $finance_summary = $result->fetch_assoc();
}

$mysqli->close();
?>

<?php include 'includes/header.php'; ?>
<link rel="stylesheet" href="assets/css/finance.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="finance-header">
    <h2>Financials for <?php echo htmlspecialchars($customer['firstname'] . ' ' . $customer['lastname']); ?></h2>
</div>

<!-- Admin-only Finance Summary Chart -->
<?php if ($_SESSION['role'] === 'admin' && $finance_summary): ?>
<div class="chart-container">
    <h3>Overall Financial Summary</h3>
    <canvas id="financeChart"></canvas>
</div>
<?php endif; ?>

<!-- Add Finance Record Form -->
<div class="finance-form">
    <h3>Add New Order/Finance Record</h3>
    <form action="finance.php?customer_id=<?php echo $customer_id; ?>" method="post">
        <div class="form-group">
            <label for="style_id">Select Style</label>
            <select id="style_id" name="style_id" required>
                <option value="">-- Choose a style --</option>
                <?php foreach ($styles as $style): ?>
                    <option value="<?php echo $style['id']; ?>"><?php echo htmlspecialchars($style['notes'] ? 'Notes: ' . $style['notes'] : 'Style ID: ' . $style['id']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="total_amount">Total Amount</label>
            <input type="number" id="total_amount" name="total_amount" step="0.01" required>
        </div>
        <div class="form-group">
            <label for="deposit_paid">Deposit Paid</label>
            <input type="number" id="deposit_paid" name="deposit_paid" step="0.01" required>
        </div>
        <div class="form-group">
            <label for="collection_date">Collection Date</label>
            <input type="date" id="collection_date" name="collection_date" required>
        </div>
        <div class="form-group">
            <label for="status">Order Status</label>
            <select id="status" name="status" required>
                <option value="Pending">Pending</option>
                <option value="In Progress">In Progress</option>
                <option value="Completed">Completed</option>
                <option value="Delivered">Delivered</option>
            </select>
        </div>
        <button type="submit" name="add_finance" class="btn">Add Record</button>
    </form>
</div>

<!-- Finance Records List -->
<div class="finance-list">
    <h3>Order History</h3>
    <table>
        <thead>
            <tr>
                <th>Style Notes</th>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <th>Total</th>
                <th>Deposit</th>
                <th>Balance</th>
                <?php endif; ?>
                <th>Collection Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($finance_records)): ?>
                <?php foreach ($finance_records as $record): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($record['notes']); ?></td>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                        <td><?php echo htmlspecialchars($record['total_amount']); ?></td>
                        <td><?php echo htmlspecialchars($record['deposit_paid']); ?></td>
                        <td><?php echo htmlspecialchars($record['balance']); ?></td>
                        <?php endif; ?>
                        <td><?php echo htmlspecialchars($record['collection_date']); ?></td>
                        <td><span class="status-<?php echo strtolower(str_replace(' ', '-', $record['status'])); ?>"><?php echo htmlspecialchars($record['status']); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?php echo ($_SESSION['role'] === 'admin') ? '6' : '3'; ?>">No financial records found for this customer.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/navbar.php'; ?>
<!-- Pass data to JS for the chart -->
<?php if ($_SESSION['role'] === 'admin' && $finance_summary): ?>
<script>
    const financeData = <?php echo json_encode($finance_summary); ?>;
</script>
<script src="assets/js/finance.js"></script>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
<?php
// admin/properties/index.php - List Properties
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

require_admin_login(); // Ensure user is logged in

// Fetch properties from the database
$properties = [];
$searchTerm = '';
$filterStatus = '';

// Base SQL query
$sql = "SELECT p.id, p.title, p.slug, p.price, pt.name as property_type, l.name as location, p.status, p.is_featured, p.created_at
        FROM properties p
        LEFT JOIN property_types pt ON p.property_type_id = pt.id
        LEFT JOIN locations l ON p.location_id = l.id";

// Search functionality
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchTerm = sanitize_input($_GET['search']);
    $sql .= " WHERE (p.title LIKE ? OR p.address LIKE ? OR l.name LIKE ?)";
    $searchParam = "%{$searchTerm}%";
}

// Filter by status
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $filterStatus = sanitize_input($_GET['status']);
    if ($searchTerm) {
        $sql .= " AND p.status = ?";
    } else {
        $sql .= " WHERE p.status = ?";
    }
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $mysqli->prepare($sql);

if ($stmt) {
    // Bind parameters
    if ($searchTerm && $filterStatus) {
        $stmt->bind_param("sss", $searchParam, $searchParam, $searchParam, $filterStatus);
    } elseif ($searchTerm) {
        $stmt->bind_param("sss", $searchParam, $searchParam, $searchParam);
    } elseif ($filterStatus) {
        $stmt->bind_param("s", $filterStatus);
    }

    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result) {
            $properties = $result->fetch_all(MYSQLI_ASSOC);
        } else {
            $_SESSION['error_message'] = "Error fetching properties: " . $mysqli->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Error executing query: " . $stmt->error;
    }
} else {
    $_SESSION['error_message'] = "Error preparing query: " . $mysqli->error;
}


// Flash messages for create/update/delete actions
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message'], $_SESSION['error_message']);

require_once '../includes/admin_header.php';
?>

<div class="admin-main-content">
    <header class="d-flex justify-content-between align-items-center">
        <h1>Manage Properties</h1>
        <a href="create.php" class="btn btn-success">Add New Property</a>
    </header>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h5>All Properties</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="index.php" class="mb-3 d-flex justify-content-between">
                <div class="d-flex">
                    <input type="text" name="search" class="form-control mr-2" placeholder="Search by title, address, location..." value="<?php echo htmlspecialchars($searchTerm); ?>" style="width: 300px;">
                    <select name="status" class="form-control mr-2" style="width: 150px;">
                        <option value="">All Statuses</option>
                        <option value="for_sale" <?php if ($filterStatus == 'for_sale') echo 'selected'; ?>>For Sale</option>
                        <option value="for_rent" <?php if ($filterStatus == 'for_rent') echo 'selected'; ?>>For Rent</option>
                        <option value="sold" <?php if ($filterStatus == 'sold') echo 'selected'; ?>>Sold</option>
                        <option value="rented" <?php if ($filterStatus == 'rented') echo 'selected'; ?>>Rented</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
                <?php if ($searchTerm || $filterStatus): ?>
                     <a href="index.php" class="btn btn-secondary">Clear Filters</a>
                <?php endif; ?>
            </form>

            <?php if (!empty($properties)): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($properties as $property): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($property['id']); ?></td>
                            <td>
                                <a href="../../property_detail.php?slug=<?php echo htmlspecialchars($property['slug']); ?>" target="_blank" title="View on site">
                                    <?php echo htmlspecialchars($property['title']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($property['property_type'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($property['location'] ?? 'N/A'); ?></td>
                            <td>$<?php echo htmlspecialchars(number_format($property['price'], 2)); ?></td>
                            <td>
                                <span class="badge badge-<?php
                                    switch ($property['status']) {
                                        case 'for_sale': echo 'success'; break;
                                        case 'for_rent': echo 'info'; break;
                                        case 'sold': echo 'secondary'; break;
                                        case 'rented': echo 'warning'; break;
                                        default: echo 'light';
                                    }
                                ?>">
                                    <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $property['status']))); ?>
                                </span>
                            </td>
                            <td><?php echo $property['is_featured'] ? 'Yes' : 'No'; ?></td>
                            <td><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($property['created_at']))); ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo htmlspecialchars($property['id']); ?>" class="btn btn-info btn-sm" title="Edit">Edit</a>
                                <a href="delete_property.php?id=<?php echo htmlspecialchars($property['id']); ?>"
                                   class="btn btn-danger btn-sm" title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this property? This action cannot be undone.');">Delete</a>
                                <!-- Toggle Featured Status (Example - would need a handler) -->
                                <!-- <a href="toggle_featured.php?id=<?php echo htmlspecialchars($property['id']); ?>&status=<?php echo $property['is_featured'] ? 0 : 1; ?>"
                                   class="btn btn-<?php echo $property['is_featured'] ? 'warning' : 'outline-secondary'; ?> btn-sm"
                                   title="<?php echo $property['is_featured'] ? 'Unfeature' : 'Feature'; ?>">
                                   <?php echo $property['is_featured'] ? 'Unfeature' : 'Feature'; ?>
                                </a> -->
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="alert alert-info">No properties found matching your criteria. <?php if (!($searchTerm || $filterStatus)) echo 'You can <a href="create.php">add a new property</a>.'; ?></div>
            <?php endif; ?>

            <!-- TODO: Add Pagination if many properties -->

        </div>
    </div>
</div>
<style>
/* Some style adjustments if needed */
.badge {
    padding: .35em .65em;
    font-size: .75em;
    font-weight: 700;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: .25rem;
}
.badge-success { color: #fff; background-color: #28a745; }
.badge-info    { color: #fff; background-color: #17a2b8; }
.badge-secondary { color: #fff; background-color: #6c757d; }
.badge-warning { color: #212529; background-color: #ffc107; }
.badge-light   { color: #212529; background-color: #f8f9fa; }

.table-responsive {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.table td a[target="_blank"]::after { /* Optional: icon for external link */
    content: ' \2197'; /* North East Arrow */
    font-size: 0.8em;
}
</style>

<?php
require_once '../includes/admin_footer.php';
?>

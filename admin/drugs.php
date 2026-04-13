<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Handle Add/Edit Drug
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_drug'])) {
    $drug_id = $_POST['drug_id'] ?? null;
    $name = trim($_POST['name']);
    $category = trim($_POST['category']);
    $manufacturer = trim($_POST['manufacturer']);
    $unit_price = (float)$_POST['unit_price'];
    $stock_quantity = (int)$_POST['stock_quantity'];
    $expiry_date = $_POST['expiry_date'] ?: null;
    $description = trim($_POST['description']);

    if (empty($name) || $unit_price <= 0) {
        $error = "Please fill all required fields with valid values.";
    } else {
        if ($drug_id) {
            $stmt = $conn->prepare("UPDATE drugs SET name=?, category=?, manufacturer=?, unit_price=?, stock_quantity=?, expiry_date=?, description=? WHERE id=?");
            $stmt->bind_param("sssdissi", $name, $category, $manufacturer, $unit_price, $stock_quantity, $expiry_date, $description, $drug_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO drugs (name, category, manufacturer, unit_price, stock_quantity, expiry_date, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssdis", $name, $category, $manufacturer, $unit_price, $stock_quantity, $expiry_date, $description);
        }
        if ($stmt->execute()) {
            $message = $drug_id ? "Drug updated successfully." : "Drug added successfully.";
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Delete Drug
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM drugs WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    if ($stmt->execute()) {
        $message = "Drug deleted.";
    } else {
        $error = "Delete failed. Drug may be referenced in prescriptions.";
    }
    $stmt->close();
}

// Fetch all drugs
$drugs = $conn->query("SELECT * FROM drugs ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drug Inventory - Admin</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .stock-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        .stock-high { background-color: #d4edda; color: #155724; }
        .stock-medium { background-color: #fff3cd; color: #856404; }
        .stock-low { background-color: #f8d7da; color: #721c24; }
        .expiry-warning { background-color: #f8d7da; color: #721c24; }
        .table-actions { white-space: nowrap; }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-admin.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-pills me-2"></i>Drug Inventory Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#drugModal" onclick="resetForm()">
                    <i class="fas fa-plus-circle me-2"></i>Add New Drug
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Search & Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search Drugs</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by name, category, manufacturer...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Stock Level</label>
                            <select id="stockFilter" class="form-select">
                                <option value="all">All Stock Levels</option>
                                <option value="out">Out of Stock (0)</option>
                                <option value="low">Low Stock (< 50)</option>
                                <option value="medium">Medium (50-200)</option>
                                <option value="high">High (> 200)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-calendar-alt me-1"></i>Expiry Status</label>
                            <select id="expiryFilter" class="form-select">
                                <option value="all">All</option>
                                <option value="expired">Expired</option>
                                <option value="soon">Expiring Soon (30 days)</option>
                                <option value="valid">Valid</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-secondary w-100" onclick="clearFilters()">
                                <i class="fas fa-times me-1"></i>Clear
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Drugs Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="drugsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Manufacturer</th>
                                    <th>Unit Price</th>
                                    <th>Stock</th>
                                    <th>Expiry Date</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($drugs->num_rows > 0): ?>
                                    <?php while ($row = $drugs->fetch_assoc()): 
                                        $stock = $row['stock_quantity'];
                                        $expiry = $row['expiry_date'];
                                        $today = date('Y-m-d');
                                        $expired = $expiry && $expiry < $today;
                                        $expiringSoon = $expiry && $expiry >= $today && $expiry <= date('Y-m-d', strtotime('+30 days'));
                                    ?>
                                        <tr data-stock="<?php echo $stock; ?>" 
                                            data-expiry="<?php echo $expiry ?: ''; ?>"
                                            data-expired="<?php echo $expired ? '1' : '0'; ?>"
                                            data-expiring-soon="<?php echo $expiringSoon ? '1' : '0'; ?>">
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['category'] ?: '—'); ?></td>
                                            <td><?php echo htmlspecialchars($row['manufacturer'] ?: '—'); ?></td>
                                            <td>₹<?php echo number_format($row['unit_price'], 2); ?></td>
                                            <td>
                                                <?php
                                                if ($stock == 0) $class = 'stock-low';
                                                elseif ($stock < 50) $class = 'stock-low';
                                                elseif ($stock < 200) $class = 'stock-medium';
                                                else $class = 'stock-high';
                                                ?>
                                                <span class="stock-badge <?php echo $class; ?>">
                                                    <?php echo $stock; ?> units
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($expiry): ?>
                                                    <span class="<?php echo $expired ? 'text-danger fw-bold' : ($expiringSoon ? 'text-warning fw-bold' : ''); ?>">
                                                        <?php echo date('M d, Y', strtotime($expiry)); ?>
                                                        <?php if ($expired): ?><i class="fas fa-exclamation-triangle ms-1"></i><?php endif; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center table-actions">
                                                <button class="btn btn-sm btn-outline-primary edit-btn" 
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                    data-category="<?php echo htmlspecialchars($row['category']); ?>"
                                                    data-manufacturer="<?php echo htmlspecialchars($row['manufacturer']); ?>"
                                                    data-price="<?php echo $row['unit_price']; ?>"
                                                    data-stock="<?php echo $row['stock_quantity']; ?>"
                                                    data-expiry="<?php echo $row['expiry_date']; ?>"
                                                    data-description="<?php echo htmlspecialchars($row['description']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Delete this drug? It may affect existing prescriptions.')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="8" class="text-center py-4 text-muted">No drugs found in inventory.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Drug Modal -->
<div class="modal fade" id="drugModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitle"><i class="fas fa-pills me-2"></i>Add New Drug</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="drug_id" id="drug_id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Drug Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category</label>
                            <input type="text" class="form-control" name="category" id="category" placeholder="e.g., Antibiotic">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Manufacturer</label>
                            <input type="text" class="form-control" name="manufacturer" id="manufacturer">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Unit Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="unit_price" id="unit_price" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="stock_quantity" id="stock_quantity" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Expiry Date</label>
                            <input type="date" class="form-control" name="expiry_date" id="expiry_date">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea class="form-control" name="description" id="description" rows="3" placeholder="Additional information..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_drug" class="btn btn-primary px-4">Save Drug</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Reset form
function resetForm() {
    document.getElementById('drug_id').value = '';
    document.getElementById('name').value = '';
    document.getElementById('category').value = '';
    document.getElementById('manufacturer').value = '';
    document.getElementById('unit_price').value = '';
    document.getElementById('stock_quantity').value = '0';
    document.getElementById('expiry_date').value = '';
    document.getElementById('description').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-pills me-2"></i>Add New Drug';
}

// Edit handler
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('drug_id').value = this.dataset.id;
        document.getElementById('name').value = this.dataset.name;
        document.getElementById('category').value = this.dataset.category;
        document.getElementById('manufacturer').value = this.dataset.manufacturer;
        document.getElementById('unit_price').value = this.dataset.price;
        document.getElementById('stock_quantity').value = this.dataset.stock;
        document.getElementById('expiry_date').value = this.dataset.expiry;
        document.getElementById('description').value = this.dataset.description;
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Drug';
        new bootstrap.Modal(document.getElementById('drugModal')).show();
    });
});

// Filter functions
const searchInput = document.getElementById('searchInput');
const stockFilter = document.getElementById('stockFilter');
const expiryFilter = document.getElementById('expiryFilter');
const tableRows = document.querySelectorAll('#drugsTable tbody tr');

function getStockLevel(stock) {
    if (stock == 0) return 'out';
    if (stock < 50) return 'low';
    if (stock < 200) return 'medium';
    return 'high';
}

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const stockValue = stockFilter.value;
    const expiryValue = expiryFilter.value;

    tableRows.forEach(row => {
        if (row.cells.length < 8) return;
        const text = row.textContent.toLowerCase();
        const stock = parseInt(row.dataset.stock);
        const expired = row.dataset.expired === '1';
        const expiringSoon = row.dataset.expiringSoon === '1';
        const hasExpiry = row.dataset.expiry !== '';

        let show = true;
        if (searchTerm && !text.includes(searchTerm)) show = false;
        if (stockValue !== 'all' && getStockLevel(stock) !== stockValue) show = false;
        if (expiryValue !== 'all') {
            if (expiryValue === 'expired' && !expired) show = false;
            else if (expiryValue === 'soon' && !expiringSoon) show = false;
            else if (expiryValue === 'valid' && (expired || expiringSoon || !hasExpiry)) show = false;
        }

        row.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterTable);
stockFilter.addEventListener('change', filterTable);
expiryFilter.addEventListener('change', filterTable);

function clearFilters() {
    searchInput.value = '';
    stockFilter.value = 'all';
    expiryFilter.value = 'all';
    filterTable();
}

// Set default expiry to +1 year
window.onload = function() {
    const nextYear = new Date();
    nextYear.setFullYear(nextYear.getFullYear() + 1);
    document.getElementById('expiry_date').value = nextYear.toISOString().split('T')[0];
};
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
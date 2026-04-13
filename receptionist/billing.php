<?php
require_once '../includes/config.php';
requireRole('receptionist');

$message = $error = '';

// Handle Add/Edit Bill
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_bill'])) {
    $bill_id = $_POST['bill_id'] ?? null;
    $patient_id = (int)$_POST['patient_id'];
    $amount = (float)$_POST['amount'];
    $billing_date = $_POST['billing_date'];
    $description = trim($_POST['description']);
    $status = $_POST['status'];

    if (empty($patient_id) || $amount <= 0 || empty($billing_date)) {
        $error = "Please fill all required fields with valid values.";
    } else {
        if ($bill_id) {
            $stmt = $conn->prepare("UPDATE billing SET patient_id=?, amount=?, billing_date=?, description=?, status=? WHERE id=?");
            $stmt->bind_param("idsssi", $patient_id, $amount, $billing_date, $description, $status, $bill_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO billing (patient_id, amount, billing_date, description, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("idsss", $patient_id, $amount, $billing_date, $description, $status);
        }
        if ($stmt->execute()) {
            $message = $bill_id ? "Bill updated successfully." : "Bill generated successfully.";
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Delete Bill (optional)
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM billing WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    if ($stmt->execute()) {
        $message = "Bill deleted.";
    } else {
        $error = "Delete failed.";
    }
    $stmt->close();
}

// Fetch all bills
$bills = $conn->query("
    SELECT b.*, p.name AS patient_name 
    FROM billing b
    JOIN patients p ON b.patient_id = p.id
    ORDER BY b.billing_date DESC, b.id DESC
");

// Fetch patients for dropdown
$patients = $conn->query("SELECT id, name FROM patients ORDER BY name");

// Summary stats
$totalRevenue = $conn->query("SELECT SUM(amount) AS total FROM billing WHERE status='Paid'")->fetch_assoc()['total'] ?? 0;
$pendingAmount = $conn->query("SELECT SUM(amount) AS total FROM billing WHERE status='Pending'")->fetch_assoc()['total'] ?? 0;
$pendingCount = $conn->query("SELECT COUNT(*) AS count FROM billing WHERE status='Pending'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Management - Receptionist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge { min-width: 90px; text-align: center; }
        .amount-positive { color: #198754; font-weight: 600; }
        .filter-section { background: #f8f9fa; border-radius: 10px; padding: 15px; margin-bottom: 20px; }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-receptionist.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-file-invoice-dollar me-2"></i>Billing Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#billingModal" onclick="resetForm()">
                    <i class="fas fa-plus-circle me-2"></i>Generate New Bill
                </button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show"><?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div><h6>Total Revenue</h6><h3>₹<?= number_format($totalRevenue, 2) ?></h3></div>
                                <i class="fas fa-coins fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div><h6>Pending Amount</h6><h3>₹<?= number_format($pendingAmount, 2) ?></h3></div>
                                <i class="fas fa-clock fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stats-card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div><h6>Pending Bills</h6><h3><?= $pendingCount ?></h3></div>
                                <i class="fas fa-file-invoice fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter & Search -->
            <div class="filter-section">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Patient name, description...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Status</label>
                        <select id="statusFilter" class="form-select">
                            <option value="all">All</option>
                            <option value="Paid">Paid</option>
                            <option value="Pending">Pending</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold"><i class="fas fa-calendar me-1"></i>Date Range</label>
                        <div class="input-group">
                            <input type="date" id="dateFrom" class="form-control">
                            <span class="input-group-text">to</span>
                            <input type="date" id="dateTo" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bills Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="billsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Bill #</th>
                                    <th>Patient</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($bills->num_rows > 0): ?>
                                    <?php while ($row = $bills->fetch_assoc()): ?>
                                        <tr data-status="<?= $row['status'] ?>" data-date="<?= $row['billing_date'] ?>">
                                            <td>#<?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['patient_name']) ?></td>
                                            <td class="amount-positive">₹<?= number_format($row['amount'], 2) ?></td>
                                            <td><?= date('M d, Y', strtotime($row['billing_date'])) ?></td>
                                            <td><?= htmlspecialchars($row['description'] ?: '—') ?></td>
                                            <td><span class="badge status-badge bg-<?= $row['status']=='Paid'?'success':($row['status']=='Pending'?'warning':'secondary') ?>"><?= $row['status'] ?></span></td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-primary edit-btn" 
                                                    data-id="<?= $row['id'] ?>"
                                                    data-patient="<?= $row['patient_id'] ?>"
                                                    data-amount="<?= $row['amount'] ?>"
                                                    data-date="<?= $row['billing_date'] ?>"
                                                    data-description="<?= htmlspecialchars($row['description']) ?>"
                                                    data-status="<?= $row['status'] ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this bill?')"><i class="fas fa-trash-alt"></i></a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center py-4 text-muted">No bills found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Bill Modal -->
<div class="modal fade" id="billingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitle"><i class="fas fa-file-invoice me-2"></i>Generate Bill</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="bill_id" id="bill_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Patient *</label>
                        <select class="form-select" name="patient_id" id="patient_id" required>
                            <option value="">Select Patient</option>
                            <?php while($p = $patients->fetch_assoc()): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount (₹) *</label>
                        <input type="number" step="0.01" class="form-control" name="amount" id="amount" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Billing Date *</label>
                        <input type="date" class="form-control" name="billing_date" id="billing_date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea class="form-control" name="description" id="description" rows="2" placeholder="e.g., Consultation fee, Lab tests..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select class="form-select" name="status" id="status">
                            <option value="Pending">Pending</option>
                            <option value="Paid">Paid</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_bill" class="btn btn-primary px-4">Save Bill</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function resetForm() {
    document.getElementById('bill_id').value = '';
    document.getElementById('patient_id').value = '';
    document.getElementById('amount').value = '';
    document.getElementById('description').value = '';
    document.getElementById('status').value = 'Pending';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-file-invoice me-2"></i>Generate Bill';
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('billing_date').value = today;
}

document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('bill_id').value = this.dataset.id;
        document.getElementById('patient_id').value = this.dataset.patient;
        document.getElementById('amount').value = this.dataset.amount;
        document.getElementById('billing_date').value = this.dataset.date;
        document.getElementById('description').value = this.dataset.description;
        document.getElementById('status').value = this.dataset.status;
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Bill';
        new bootstrap.Modal(document.getElementById('billingModal')).show();
    });
});

// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const dateFrom = document.getElementById('dateFrom');
const dateTo = document.getElementById('dateTo');
const rows = document.querySelectorAll('#billsTable tbody tr');

function filterTable() {
    const term = searchInput.value.toLowerCase();
    const status = statusFilter.value;
    const from = dateFrom.value;
    const to = dateTo.value;
    rows.forEach(row => {
        if (row.cells.length < 7) return;
        const text = row.textContent.toLowerCase();
        const rowStatus = row.dataset.status;
        const rowDate = row.dataset.date;
        let show = true;
        if (term && !text.includes(term)) show = false;
        if (status !== 'all' && rowStatus !== status) show = false;
        if (from && rowDate < from) show = false;
        if (to && rowDate > to) show = false;
        row.style.display = show ? '' : 'none';
    });
}
searchInput.addEventListener('keyup', filterTable);
statusFilter.addEventListener('change', filterTable);
dateFrom.addEventListener('change', filterTable);
dateTo.addEventListener('change', filterTable);

window.onload = function() {
    resetForm();
    filterTable();
};
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
<?php
require_once '../includes/config.php';
requireRole('patient');

$patient_id = $_SESSION['user_id'];

// Fetch patient's bills
$bills = $conn->query("
    SELECT * FROM billing 
    WHERE patient_id = $patient_id 
    ORDER BY billing_date DESC, id DESC
");

// Calculate summary
$totalPending = 0;
$totalPaid = 0;
$billsData = [];
while ($row = $bills->fetch_assoc()) {
    $billsData[] = $row;
    if ($row['status'] == 'Pending') {
        $totalPending += $row['amount'];
    } elseif ($row['status'] == 'Paid') {
        $totalPaid += $row['amount'];
    }
}
$bills->data_seek(0); // reset pointer for later use
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bills - Patient</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge { min-width: 90px; text-align: center; }
        .amount-positive { color: #198754; font-weight: 600; }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-patient.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <h2 class="mb-4"><i class="fas fa-file-invoice-dollar me-2"></i>My Billing</h2>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card stats-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Pending Amount</h6>
                                    <h3 class="mb-0">₹<?php echo number_format($totalPending, 2); ?></h3>
                                </div>
                                <i class="fas fa-clock fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stats-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Total Paid</h6>
                                    <h3 class="mb-0">₹<?php echo number_format($totalPaid, 2); ?></h3>
                                </div>
                                <i class="fas fa-check-circle fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stats-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Total Bills</h6>
                                    <h3 class="mb-0"><?php echo count($billsData); ?></h3>
                                </div>
                                <i class="fas fa-receipt fa-3x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search & Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by description...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Status</label>
                            <select id="statusFilter" class="form-select">
                                <option value="all">All Statuses</option>
                                <option value="Paid">Paid</option>
                                <option value="Pending">Pending</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-calendar me-1"></i>Date</label>
                            <input type="date" id="dateFilter" class="form-control">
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
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($billsData) > 0): ?>
                                    <?php foreach ($billsData as $row): ?>
                                        <tr data-status="<?php echo $row['status']; ?>" data-date="<?php echo $row['billing_date']; ?>">
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td class="amount-positive">₹<?php echo number_format($row['amount'], 2); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($row['billing_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['description'] ?: '—'); ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?php 
                                                    echo $row['status'] == 'Paid' ? 'success' : 
                                                        ($row['status'] == 'Pending' ? 'warning' : 'secondary'); 
                                                ?>">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No bills found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const dateFilter = document.getElementById('dateFilter');
const tableRows = document.querySelectorAll('#billsTable tbody tr');

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    const dateValue = dateFilter.value;

    tableRows.forEach(row => {
        if (row.cells.length < 5) return;
        const text = row.textContent.toLowerCase();
        const status = row.dataset.status;
        const date = row.dataset.date;

        let show = true;
        if (searchTerm && !text.includes(searchTerm)) show = false;
        if (statusValue !== 'all' && status !== statusValue) show = false;
        if (dateValue && date !== dateValue) show = false;

        row.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterTable);
statusFilter.addEventListener('change', filterTable);
dateFilter.addEventListener('change', filterTable);
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
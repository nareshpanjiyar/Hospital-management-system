<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Handle status update (optional)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $prescription_id = (int)$_POST['prescription_id'];
    $new_status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE prescriptions SET status=? WHERE id=?");
    $stmt->bind_param("si", $new_status, $prescription_id);
    if ($stmt->execute()) {
        $message = "Prescription status updated.";
    } else {
        $error = "Update failed.";
    }
    $stmt->close();
}

// Fetch all prescriptions with patient and doctor names
$prescriptions = $conn->query("
    SELECT p.*, 
           pt.name AS patient_name, 
           d.name AS doctor_name,
           d.specialization AS doctor_specialization
    FROM prescriptions p
    JOIN patients pt ON p.patient_id = pt.id
    JOIN doctors d ON p.doctor_id = d.id
    ORDER BY p.prescription_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions - Admin</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge {
            min-width: 90px;
            text-align: center;
        }
        .prescription-detail dt {
            font-weight: 600;
            color: #495057;
        }
        .medication-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-admin.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-prescription me-2"></i>Prescriptions Management</h2>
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
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search Prescriptions</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by patient, doctor, diagnosis...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Filter by Status</label>
                            <select id="statusFilter" class="form-select">
                                <option value="all">All Statuses</option>
                                <option value="Active">Active</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-calendar me-1"></i>Date Range</label>
                            <input type="date" id="dateFilter" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Prescriptions Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="prescriptionsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Diagnosis</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($prescriptions->num_rows > 0): ?>
                                    <?php while ($row = $prescriptions->fetch_assoc()): ?>
                                        <tr data-status="<?php echo $row['status']; ?>" data-date="<?php echo date('Y-m-d', strtotime($row['prescription_date'])); ?>">
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($row['doctor_name']); ?>
                                                <small class="d-block text-muted"><?php echo htmlspecialchars($row['doctor_specialization']); ?></small>
                                            </td>
                                            <td><?php echo date('M d, Y h:i A', strtotime($row['prescription_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['diagnosis'] ?: '—'); ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?php 
                                                    echo $row['status'] == 'Active' ? 'success' : 
                                                        ($row['status'] == 'Completed' ? 'secondary' : 'danger'); 
                                                ?>">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-info view-btn" 
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-patient="<?php echo htmlspecialchars($row['patient_name']); ?>"
                                                    data-doctor="<?php echo htmlspecialchars($row['doctor_name']); ?>"
                                                    data-specialization="<?php echo htmlspecialchars($row['doctor_specialization']); ?>"
                                                    data-date="<?php echo date('M d, Y h:i A', strtotime($row['prescription_date'])); ?>"
                                                    data-diagnosis="<?php echo htmlspecialchars($row['diagnosis']); ?>"
                                                    data-notes="<?php echo htmlspecialchars($row['notes']); ?>"
                                                    data-status="<?php echo $row['status']; ?>">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center py-4 text-muted">No prescriptions found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Prescription Detail Modal -->
<div class="modal fade" id="viewPrescriptionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-prescription-bottle me-2"></i>Prescription Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Prescription Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <dl class="row prescription-detail">
                            <dt class="col-sm-4">Patient:</dt>
                            <dd class="col-sm-8" id="modalPatient"></dd>
                            <dt class="col-sm-4">Doctor:</dt>
                            <dd class="col-sm-8" id="modalDoctor"></dd>
                            <dt class="col-sm-4">Date:</dt>
                            <dd class="col-sm-8" id="modalDate"></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row prescription-detail">
                            <dt class="col-sm-4">Status:</dt>
                            <dd class="col-sm-8" id="modalStatus"></dd>
                            <dt class="col-sm-4">Diagnosis:</dt>
                            <dd class="col-sm-8" id="modalDiagnosis"></dd>
                        </dl>
                    </div>
                </div>
                
                <!-- Medications -->
                <h6 class="fw-bold mb-3"><i class="fas fa-pills me-2"></i>Prescribed Medications</h6>
                <div id="medicationsList"></div>
                
                <!-- Notes -->
                <div class="mt-4">
                    <h6 class="fw-bold"><i class="fas fa-sticky-note me-2"></i>Notes</h6>
                    <p id="modalNotes" class="mb-0"></p>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// View button handler with AJAX fetch of medications
document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const id = this.dataset.id;
        
        // Populate basic info
        document.getElementById('modalPatient').textContent = this.dataset.patient;
        document.getElementById('modalDoctor').textContent = `${this.dataset.doctor} (${this.dataset.specialization})`;
        document.getElementById('modalDate').textContent = this.dataset.date;
        document.getElementById('modalDiagnosis').textContent = this.dataset.diagnosis || '—';
        document.getElementById('modalNotes').textContent = this.dataset.notes || 'No additional notes.';
        
        // Status badge
        const status = this.dataset.status;
        const statusClass = status === 'Active' ? 'success' : (status === 'Completed' ? 'secondary' : 'danger');
        document.getElementById('modalStatus').innerHTML = `<span class="badge bg-${statusClass}">${status}</span>`;
        
        // Fetch medications via AJAX
        try {
            const response = await fetch(`get_prescription_items.php?id=${id}`);
            const items = await response.json();
            const container = document.getElementById('medicationsList');
            
            if (items.length === 0) {
                container.innerHTML = '<p class="text-muted">No medications prescribed.</p>';
            } else {
                let html = '';
                items.forEach(item => {
                    html += `
                        <div class="medication-item">
                            <div class="row">
                                <div class="col-md-3"><strong>${item.drug_name}</strong></div>
                                <div class="col-md-3"><i class="fas fa-capsules me-1"></i>${item.dosage}</div>
                                <div class="col-md-3"><i class="fas fa-clock me-1"></i>${item.frequency}</div>
                                <div class="col-md-3"><i class="fas fa-calendar me-1"></i>${item.duration}</div>
                            </div>
                            ${item.instructions ? `<div class="row mt-1"><div class="col-12"><small class="text-muted"><i class="fas fa-info-circle me-1"></i>${item.instructions}</small></div></div>` : ''}
                        </div>
                    `;
                });
                container.innerHTML = html;
            }
        } catch (error) {
            document.getElementById('medicationsList').innerHTML = '<p class="text-danger">Error loading medications.</p>';
        }
        
        new bootstrap.Modal(document.getElementById('viewPrescriptionModal')).show();
    });
});

// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const dateFilter = document.getElementById('dateFilter');
const tableRows = document.querySelectorAll('#prescriptionsTable tbody tr');

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    const dateValue = dateFilter.value;

    tableRows.forEach(row => {
        if (row.cells.length < 7) return;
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
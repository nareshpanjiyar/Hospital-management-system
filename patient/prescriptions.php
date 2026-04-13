<?php
require_once '../includes/config.php';
requireRole('patient');

$patient_id = $_SESSION['user_id'];

// Fetch patient's prescriptions
$prescriptions = $conn->query("
    SELECT p.*, d.name AS doctor_name, d.specialization 
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    WHERE p.patient_id = $patient_id
    ORDER BY p.prescription_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Prescriptions - Patient</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .prescription-card { transition: transform 0.2s; }
        .prescription-card:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .status-badge { min-width: 80px; text-align: center; }
        .medication-item { background: #f8f9fa; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-patient.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <h2 class="mb-4"><i class="fas fa-prescription me-2"></i>My Prescriptions</h2>

            <!-- Search & Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by doctor name or diagnosis...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Status</label>
                            <select id="statusFilter" class="form-select">
                                <option value="all">All Statuses</option>
                                <option value="Active">Active</option>
                                <option value="Completed">Completed</option>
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

            <!-- Prescriptions List -->
            <?php if ($prescriptions->num_rows > 0): ?>
                <div class="row g-3" id="prescriptionsList">
                    <?php while ($row = $prescriptions->fetch_assoc()): ?>
                        <div class="col-12 prescription-item" 
                             data-status="<?php echo $row['status']; ?>" 
                             data-date="<?php echo date('Y-m-d', strtotime($row['prescription_date'])); ?>"
                             data-doctor="<?php echo htmlspecialchars($row['doctor_name']); ?>"
                             data-diagnosis="<?php echo htmlspecialchars($row['diagnosis']); ?>">
                            <div class="card prescription-card border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-3">
                                            <h5 class="mb-1">Dr. <?php echo htmlspecialchars($row['doctor_name']); ?></h5>
                                            <p class="mb-0 text-muted"><?php echo htmlspecialchars($row['specialization']); ?></p>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-calendar-alt fa-2x text-primary me-3"></i>
                                                <div>
                                                    <strong><?php echo date('M d, Y', strtotime($row['prescription_date'])); ?></strong><br>
                                                    <span class="text-muted"><?php echo date('h:i A', strtotime($row['prescription_date'])); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Diagnosis:</strong><br>
                                            <span><?php echo htmlspecialchars($row['diagnosis'] ?: 'Not recorded'); ?></span>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge status-badge bg-<?php 
                                                echo $row['status'] == 'Active' ? 'success' : 
                                                    ($row['status'] == 'Completed' ? 'secondary' : 'danger'); 
                                            ?>">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <button class="btn btn-sm btn-outline-primary view-prescription" 
                                                data-id="<?php echo $row['id']; ?>"
                                                data-doctor="<?php echo htmlspecialchars($row['doctor_name']); ?>"
                                                data-specialization="<?php echo htmlspecialchars($row['specialization']); ?>"
                                                data-date="<?php echo date('M d, Y h:i A', strtotime($row['prescription_date'])); ?>"
                                                data-diagnosis="<?php echo htmlspecialchars($row['diagnosis']); ?>"
                                                data-notes="<?php echo htmlspecialchars($row['notes']); ?>"
                                                data-status="<?php echo $row['status']; ?>">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="fas fa-prescription fa-3x mb-3"></i>
                        <h5>No prescriptions found</h5>
                        <p>You don't have any prescriptions yet.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Prescription Detail Modal -->
<div class="modal fade" id="prescriptionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-prescription-bottle me-2"></i>Prescription Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <dl class="row">
                            <dt class="col-sm-4">Doctor:</dt>
                            <dd class="col-sm-8" id="modalDoctor"></dd>
                            <dt class="col-sm-4">Date:</dt>
                            <dd class="col-sm-8" id="modalDate"></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row">
                            <dt class="col-sm-4">Status:</dt>
                            <dd class="col-sm-8" id="modalStatus"></dd>
                            <dt class="col-sm-4">Diagnosis:</dt>
                            <dd class="col-sm-8" id="modalDiagnosis"></dd>
                        </dl>
                    </div>
                </div>
                <h6 class="fw-bold mb-3"><i class="fas fa-pills me-2"></i>Prescribed Medications</h6>
                <div id="medicationsList"></div>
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
// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const dateFilter = document.getElementById('dateFilter');
const items = document.querySelectorAll('.prescription-item');

function filterItems() {
    const searchTerm = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    const dateValue = dateFilter.value;

    items.forEach(item => {
        const doctor = item.dataset.doctor.toLowerCase();
        const diagnosis = item.dataset.diagnosis.toLowerCase();
        const status = item.dataset.status;
        const date = item.dataset.date;

        let show = true;
        if (searchTerm && !(doctor.includes(searchTerm) || diagnosis.includes(searchTerm))) show = false;
        if (statusValue !== 'all' && status !== statusValue) show = false;
        if (dateValue && date !== dateValue) show = false;

        item.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterItems);
statusFilter.addEventListener('change', filterItems);
dateFilter.addEventListener('change', filterItems);

// View prescription details
document.querySelectorAll('.view-prescription').forEach(btn => {
    btn.addEventListener('click', async function() {
        const id = this.dataset.id;
        
        // Populate basic info
        document.getElementById('modalDoctor').textContent = `Dr. ${this.dataset.doctor} (${this.dataset.specialization})`;
        document.getElementById('modalDate').textContent = this.dataset.date;
        document.getElementById('modalDiagnosis').textContent = this.dataset.diagnosis || 'Not recorded';
        document.getElementById('modalNotes').textContent = this.dataset.notes || 'No additional notes.';
        
        // Status badge
        const status = this.dataset.status;
        const statusClass = status === 'Active' ? 'success' : (status === 'Completed' ? 'secondary' : 'danger');
        document.getElementById('modalStatus').innerHTML = `<span class="badge bg-${statusClass}">${status}</span>`;
        
        // Fetch medications via AJAX
        try {
            const response = await fetch(`get-prescription-items.php?id=${id}`);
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
        
        new bootstrap.Modal(document.getElementById('prescriptionModal')).show();
    });
});
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
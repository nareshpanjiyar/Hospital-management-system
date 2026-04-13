<?php
require_once '../includes/config.php';
requireRole('receptionist');

$message = $error = '';

// Handle admission/discharge update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $patient_id = (int)$_POST['patient_id'];
    $status = $_POST['status'];
    $admission_date = !empty($_POST['admission_date']) ? $_POST['admission_date'] : null;
    $discharge_date = ($status == 'Discharged') ? date('Y-m-d') : null;

    if (empty($patient_id)) {
        $error = "Invalid patient.";
    } else {
        // If admitting, set admission_date if provided
        if ($status == 'Admitted' && $admission_date) {
            $stmt = $conn->prepare("UPDATE patients SET status=?, admission_date=?, discharge_date=NULL WHERE id=?");
            $stmt->bind_param("ssi", $status, $admission_date, $patient_id);
        } elseif ($status == 'Discharged') {
            $stmt = $conn->prepare("UPDATE patients SET status=?, discharge_date=? WHERE id=?");
            $stmt->bind_param("ssi", $status, $discharge_date, $patient_id);
        } else {
            $stmt = $conn->prepare("UPDATE patients SET status=?, admission_date=NULL, discharge_date=NULL WHERE id=?");
            $stmt->bind_param("si", $status, $patient_id);
        }
        if ($stmt->execute()) {
            $message = "Patient status updated successfully.";
        } else {
            $error = "Update failed: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch all patients with their admission/discharge info
$patients = $conn->query("
    SELECT id, name, phone, age, gender, admission_date, discharge_date, status 
    FROM patients 
    ORDER BY 
        CASE WHEN status = 'Admitted' THEN 1 ELSE 2 END,
        admission_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admissions & Discharge - Receptionist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge { min-width: 100px; text-align: center; }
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
                <h2><i class="fas fa-procedures me-2"></i>Admissions & Discharge Management</h2>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show"><?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <!-- Filter & Search -->
            <div class="filter-section">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search Patient</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Name, phone...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Status</label>
                        <select id="statusFilter" class="form-select">
                            <option value="all">All Patients</option>
                            <option value="Admitted">Admitted</option>
                            <option value="Discharged">Discharged</option>
                            <option value="none">Not Admitted</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-secondary w-100" onclick="clearFilters()"><i class="fas fa-times me-1"></i>Clear Filters</button>
                    </div>
                </div>
            </div>

            <!-- Patients Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="patientsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Age/Gender</th>
                                    <th>Phone</th>
                                    <th>Admission Date</th>
                                    <th>Discharge Date</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($patients->num_rows > 0): ?>
                                    <?php while ($row = $patients->fetch_assoc()): 
                                        $status = $row['status'] ?? 'Not Admitted';
                                    ?>
                                        <tr data-status="<?= strtolower($status) ?>" data-name="<?= htmlspecialchars($row['name']) ?>" data-phone="<?= $row['phone'] ?>">
                                            <td>#<?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['name']) ?></td>
                                            <td><?= $row['age'] ?> / <?= $row['gender'] ?></td>
                                            <td><?= htmlspecialchars($row['phone']) ?></td>
                                            <td><?= $row['admission_date'] ? date('M d, Y', strtotime($row['admission_date'])) : '—' ?></td>
                                            <td><?= $row['discharge_date'] ? date('M d, Y', strtotime($row['discharge_date'])) : '—' ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?= 
                                                    $status == 'Admitted' ? 'warning' : 
                                                    ($status == 'Discharged' ? 'secondary' : 'light text-dark') 
                                                ?>">
                                                    <?= $status ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#statusModal"
                                                    onclick="setPatient(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>', '<?= $status ?>', '<?= $row['admission_date'] ?? '' ?>')">
                                                    <i class="fas fa-edit me-1"></i>Update
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="8" class="text-center py-4 text-muted">No patients found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-procedures me-2"></i>Update Patient Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="patient_id" id="modal_patient_id">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Patient</label>
                        <input type="text" class="form-control" id="modal_patient_name" readonly disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">New Status</label>
                        <select class="form-select" name="status" id="modal_status" onchange="toggleAdmissionDate()">
                            <option value="">Not Admitted</option>
                            <option value="Admitted">Admit Patient</option>
                            <option value="Discharged">Discharge Patient</option>
                        </select>
                    </div>
                    <div class="mb-3" id="admission_date_group" style="display:none;">
                        <label class="form-label fw-semibold">Admission Date</label>
                        <input type="date" class="form-control" name="admission_date" id="admission_date">
                    </div>
                    <div class="alert alert-info small mb-0" id="discharge_note" style="display:none;">
                        <i class="fas fa-info-circle me-1"></i>Discharge date will be set automatically to today.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setPatient(id, name, currentStatus, admissionDate) {
    document.getElementById('modal_patient_id').value = id;
    document.getElementById('modal_patient_name').value = name;
    const statusSelect = document.getElementById('modal_status');
    statusSelect.value = currentStatus === 'Not Admitted' ? '' : currentStatus;
    document.getElementById('admission_date').value = admissionDate || new Date().toISOString().split('T')[0];
    toggleAdmissionDate();
}

function toggleAdmissionDate() {
    const status = document.getElementById('modal_status').value;
    document.getElementById('admission_date_group').style.display = status === 'Admitted' ? 'block' : 'none';
    document.getElementById('discharge_note').style.display = status === 'Discharged' ? 'block' : 'none';
}

// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const rows = document.querySelectorAll('#patientsTable tbody tr');

function filterTable() {
    const term = searchInput.value.toLowerCase();
    const statusVal = statusFilter.value;
    rows.forEach(row => {
        if (row.cells.length < 8) return;
        const name = row.dataset.name.toLowerCase();
        const phone = row.dataset.phone;
        const status = row.dataset.status;
        let show = true;
        if (term && !(name.includes(term) || phone.includes(term))) show = false;
        if (statusVal !== 'all') {
            if (statusVal === 'none' && status !== 'not admitted') show = false;
            else if (statusVal !== 'none' && status !== statusVal.toLowerCase()) show = false;
        }
        row.style.display = show ? '' : 'none';
    });
}
searchInput.addEventListener('keyup', filterTable);
statusFilter.addEventListener('change', filterTable);
function clearFilters() {
    searchInput.value = '';
    statusFilter.value = 'all';
    filterTable();
}
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
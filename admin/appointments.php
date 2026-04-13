<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Handle Add/Edit Appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_appointment'])) {
    $appointment_id = $_POST['appointment_id'] ?? null;
    $patient_id = (int)$_POST['patient_id'];
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];
    $reason = trim($_POST['reason']);
    $status = $_POST['status'];

    if (empty($patient_id) || empty($doctor_id) || empty($appointment_date)) {
        $error = "Please fill all required fields.";
    } else {
        if ($appointment_id) {
            $stmt = $conn->prepare("UPDATE appointments SET patient_id=?, doctor_id=?, appointment_date=?, reason=?, status=? WHERE id=?");
            $stmt->bind_param("iisssi", $patient_id, $doctor_id, $appointment_date, $reason, $status, $appointment_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $patient_id, $doctor_id, $appointment_date, $reason, $status);
        }
        if ($stmt->execute()) {
            $message = $appointment_id ? "Appointment updated successfully." : "Appointment booked successfully.";
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Delete Appointment
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    if ($stmt->execute()) {
        $message = "Appointment deleted.";
    } else {
        $error = "Delete failed.";
    }
    $stmt->close();
}

// Fetch all appointments with patient and doctor names
$appointments = $conn->query("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    ORDER BY a.appointment_date DESC
");

// Fetch patients and doctors for dropdowns
$patients = $conn->query("SELECT id, name FROM patients ORDER BY name");
$doctors = $conn->query("SELECT id, name FROM doctors ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Admin</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge {
            min-width: 100px;
            text-align: center;
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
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
                <h2><i class="fas fa-calendar-check me-2"></i>Appointments Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#appointmentModal" onclick="resetForm()">
                    <i class="fas fa-plus-circle me-2"></i>Book New Appointment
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

            <!-- Filter & Search -->
            <div class="filter-section">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search</label>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search by patient, doctor, or status...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Filter by Status</label>
                        <select id="statusFilter" class="form-select">
                            <option value="all">All Statuses</option>
                            <option value="Scheduled">Scheduled</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold"><i class="fas fa-calendar me-1"></i>Filter by Date</label>
                        <input type="date" id="dateFilter" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="clearFilters()">
                            <i class="fas fa-times me-1"></i>Clear Filters
                        </button>
                    </div>
                </div>
            </div>

            <!-- Appointments Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="appointmentsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date & Time</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($appointments->num_rows > 0): ?>
                                    <?php while ($row = $appointments->fetch_assoc()): ?>
                                        <tr data-status="<?php echo $row['status']; ?>" data-date="<?php echo date('Y-m-d', strtotime($row['appointment_date'])); ?>">
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['doctor_name']); ?></td>
                                            <td><?php echo date('M d, Y h:i A', strtotime($row['appointment_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['reason'] ?? '—'); ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?php 
                                                    echo $row['status'] == 'Scheduled' ? 'primary' : 
                                                        ($row['status'] == 'Completed' ? 'success' : 'danger'); 
                                                ?>">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-primary edit-btn" 
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-patient="<?php echo $row['patient_id']; ?>"
                                                    data-doctor="<?php echo $row['doctor_id']; ?>"
                                                    data-date="<?php echo date('Y-m-d\TH:i', strtotime($row['appointment_date'])); ?>"
                                                    data-reason="<?php echo htmlspecialchars($row['reason']); ?>"
                                                    data-status="<?php echo $row['status']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Are you sure you want to delete this appointment?')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center py-4 text-muted">No appointments found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Appointment Modal -->
<div class="modal fade" id="appointmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitle"><i class="fas fa-calendar-plus me-2"></i>Book New Appointment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="appointment_id" id="appointment_id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Patient <span class="text-danger">*</span></label>
                            <select class="form-select" name="patient_id" id="patient_id" required>
                                <option value="">Select Patient</option>
                                <?php while($p = $patients->fetch_assoc()): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Doctor <span class="text-danger">*</span></label>
                            <select class="form-select" name="doctor_id" id="doctor_id" required>
                                <option value="">Select Doctor</option>
                                <?php while($d = $doctors->fetch_assoc()): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Appointment Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="appointment_date" id="appointment_date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select" name="status" id="status">
                                <option value="Scheduled">Scheduled</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Reason for Visit</label>
                            <textarea class="form-control" name="reason" id="reason" rows="3" placeholder="Describe symptoms or reason..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_appointment" class="btn btn-primary px-4">Save Appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Reset form for new appointment
function resetForm() {
    document.getElementById('appointment_id').value = '';
    document.getElementById('patient_id').value = '';
    document.getElementById('doctor_id').value = '';
    document.getElementById('appointment_date').value = '';
    document.getElementById('reason').value = '';
    document.getElementById('status').value = 'Scheduled';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Book New Appointment';
}

// Populate form for editing
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('appointment_id').value = this.dataset.id;
        document.getElementById('patient_id').value = this.dataset.patient;
        document.getElementById('doctor_id').value = this.dataset.doctor;
        document.getElementById('appointment_date').value = this.dataset.date;
        document.getElementById('reason').value = this.dataset.reason;
        document.getElementById('status').value = this.dataset.status;
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Appointment';
        new bootstrap.Modal(document.getElementById('appointmentModal')).show();
    });
});

// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const dateFilter = document.getElementById('dateFilter');
const tableRows = document.querySelectorAll('#appointmentsTable tbody tr');

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    const dateValue = dateFilter.value;

    tableRows.forEach(row => {
        if (row.cells.length < 7) return; // Skip "no data" row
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

function clearFilters() {
    searchInput.value = '';
    statusFilter.value = 'all';
    dateFilter.value = '';
    filterTable();
}

// Set default datetime to now + 1 hour
window.onload = function() {
    const now = new Date();
    now.setHours(now.getHours() + 1);
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    document.getElementById('appointment_date').value = `${year}-${month}-${day}T${hours}:${minutes}`;
};
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
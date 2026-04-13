<?php
require_once '../includes/config.php';
requireRole('doctor');

$doctor_id = $_SESSION['user_id'];
$message = $error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE id=? AND doctor_id=?");
    $stmt->bind_param("sii", $new_status, $appointment_id, $doctor_id);
    if ($stmt->execute()) {
        $message = "Appointment status updated.";
    } else {
        $error = "Update failed.";
    }
    $stmt->close();
}

// Fetch appointments for this doctor
$appointments = $conn->query("
    SELECT a.*, p.name AS patient_name, p.age, p.gender, p.phone
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.doctor_id = $doctor_id
    ORDER BY a.appointment_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Doctor</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge { min-width: 90px; text-align: center; }
        .appointment-card { transition: transform 0.2s; }
        .appointment-card:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-doctor.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-check me-2"></i>My Appointments</h2>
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

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by patient name...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Status</label>
                            <select id="statusFilter" class="form-select">
                                <option value="all">All Statuses</option>
                                <option value="Scheduled">Scheduled</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold"><i class="fas fa-calendar me-1"></i>Date</label>
                            <input type="date" id="dateFilter" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Appointments List -->
            <?php if ($appointments->num_rows > 0): ?>
                <div class="row g-3" id="appointmentsList">
                    <?php while ($row = $appointments->fetch_assoc()): 
                        $appt_date = strtotime($row['appointment_date']);
                        $is_upcoming = $row['status'] == 'Scheduled' && $appt_date >= time();
                    ?>
                        <div class="col-12 appointment-item" 
                             data-status="<?php echo $row['status']; ?>" 
                             data-date="<?php echo date('Y-m-d', $appt_date); ?>"
                             data-patient="<?php echo htmlspecialchars($row['patient_name']); ?>">
                            <div class="card appointment-card border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-3">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($row['patient_name']); ?></h5>
                                            <p class="mb-0 text-muted">
                                                <?php echo $row['age']; ?> yrs, <?php echo $row['gender']; ?><br>
                                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($row['phone']); ?>
                                            </p>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-clock fa-2x text-primary me-3"></i>
                                                <div>
                                                    <strong><?php echo date('M d, Y', $appt_date); ?></strong><br>
                                                    <span class="text-muted"><?php echo date('h:i A', $appt_date); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Reason:</strong><br>
                                            <span><?php echo htmlspecialchars($row['reason'] ?: 'Not specified'); ?></span>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge status-badge bg-<?php 
                                                echo $row['status'] == 'Scheduled' ? 'primary' : 
                                                    ($row['status'] == 'Completed' ? 'success' : 'danger'); 
                                            ?>">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <button class="dropdown-item" onclick="updateStatus(<?php echo $row['id']; ?>, '<?php echo $row['status']; ?>')">
                                                            <i class="fas fa-tag me-2"></i>Update Status
                                                        </button>
                                                    </li>
                                                    <?php if ($is_upcoming): ?>
                                                    <li>
                                                        <a class="dropdown-item" href="prescriptions.php?patient_id=<?php echo $row['patient_id']; ?>&appointment_id=<?php echo $row['id']; ?>">
                                                            <i class="fas fa-prescription me-2"></i>Write Prescription
                                                        </a>
                                                    </li>
                                                    <?php endif; ?>
                                                    <li>
                                                        <a class="dropdown-item" href="patient-history.php?patient_id=<?php echo $row['patient_id']; ?>">
                                                            <i class="fas fa-history me-2"></i>View History
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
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
                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                        <h5>No appointments found</h5>
                        <p>You have no appointments scheduled at this time.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="appointment_id" id="appointment_id">
                    <label class="form-label">New Status</label>
                    <select class="form-select" name="status" id="statusSelect">
                        <option value="Scheduled">Scheduled</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Filter functionality
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const dateFilter = document.getElementById('dateFilter');
const items = document.querySelectorAll('.appointment-item');

function filterItems() {
    const searchTerm = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    const dateValue = dateFilter.value;

    items.forEach(item => {
        const patient = item.dataset.patient.toLowerCase();
        const status = item.dataset.status;
        const date = item.dataset.date;

        let show = true;
        if (searchTerm && !patient.includes(searchTerm)) show = false;
        if (statusValue !== 'all' && status !== statusValue) show = false;
        if (dateValue && date !== dateValue) show = false;

        item.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterItems);
statusFilter.addEventListener('change', filterItems);
dateFilter.addEventListener('change', filterItems);

// Status update modal
function updateStatus(id, currentStatus) {
    document.getElementById('appointment_id').value = id;
    document.getElementById('statusSelect').value = currentStatus;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
<?php
require_once '../includes/config.php';
requireRole('patient');

$patient_id = $_SESSION['user_id'];
$message = $error = '';

// Handle booking new appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];
    $reason = trim($_POST['reason']);

    if (empty($doctor_id) || empty($appointment_date)) {
        $error = "Please select a doctor and appointment date/time.";
    } else {
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status) VALUES (?, ?, ?, ?, 'Scheduled')");
        $stmt->bind_param("iiss", $patient_id, $doctor_id, $appointment_date, $reason);
        if ($stmt->execute()) {
            $message = "Appointment booked successfully. Waiting for confirmation.";
        } else {
            $error = "Error booking appointment: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch patient's appointments
$appointments = $conn->query("
    SELECT a.*, d.name AS doctor_name, d.specialization 
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = $patient_id
    ORDER BY a.appointment_date DESC
");

// Fetch doctors for booking dropdown
$doctors = $conn->query("SELECT id, name, specialization FROM doctors ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Patient</title>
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
    <?php include '../includes/sidebar-patient.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-check me-2"></i>My Appointments</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bookAppointmentModal">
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

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by doctor name or reason...">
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
                        <div class="col-md-3">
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
                             data-doctor="<?php echo htmlspecialchars($row['doctor_name']); ?>"
                             data-reason="<?php echo htmlspecialchars($row['reason']); ?>">
                            <div class="card appointment-card border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-3">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($row['doctor_name']); ?></h5>
                                            <p class="mb-0 text-muted">
                                                <?php echo htmlspecialchars($row['specialization']); ?>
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
                                            <?php if ($is_upcoming): ?>
                                                <small class="d-block text-success mt-1"><i class="fas fa-check-circle"></i> Upcoming</small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <?php if ($row['status'] == 'Scheduled'): ?>
                                                <button class="btn btn-sm btn-outline-danger" onclick="cancelAppointment(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-times"></i> Cancel
                                                </button>
                                            <?php endif; ?>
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
                        <p>You haven't booked any appointments yet. Click "Book New Appointment" to get started.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Book Appointment Modal -->
<div class="modal fade" id="bookAppointmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-calendar-plus me-2"></i>Book New Appointment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Doctor <span class="text-danger">*</span></label>
                        <select class="form-select" name="doctor_id" required>
                            <option value="">Choose a doctor</option>
                            <?php while($d = $doctors->fetch_assoc()): ?>
                                <option value="<?php echo $d['id']; ?>">
                                    Dr. <?php echo htmlspecialchars($d['name']); ?> (<?php echo htmlspecialchars($d['specialization']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Appointment Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" name="appointment_date" id="appointment_date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason for Visit</label>
                        <textarea class="form-control" name="reason" rows="3" placeholder="Describe your symptoms or reason for appointment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="book_appointment" class="btn btn-primary px-4">Book Appointment</button>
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
        const doctor = item.dataset.doctor.toLowerCase();
        const reason = item.dataset.reason.toLowerCase();
        const status = item.dataset.status;
        const date = item.dataset.date;

        let show = true;
        if (searchTerm && !(doctor.includes(searchTerm) || reason.includes(searchTerm))) show = false;
        if (statusValue !== 'all' && status !== statusValue) show = false;
        if (dateValue && date !== dateValue) show = false;

        item.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterItems);
statusFilter.addEventListener('change', filterItems);
dateFilter.addEventListener('change', filterItems);

// Cancel appointment (simple confirm with redirect)
function cancelAppointment(id) {
    if (confirm('Are you sure you want to cancel this appointment?')) {
        window.location.href = 'cancel-appointment.php?id=' + id;
    }
}

// Set minimum datetime for appointment booking
window.onload = function() {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    const minDateTime = now.toISOString().slice(0, 16);
    document.getElementById('appointment_date').min = minDateTime;
    // Default to tomorrow same time
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    tomorrow.setMinutes(tomorrow.getMinutes() - tomorrow.getTimezoneOffset());
    document.getElementById('appointment_date').value = tomorrow.toISOString().slice(0, 16);
};
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
<?php
require_once '../includes/config.php';
requireRole('doctor');

$doctor_id = $_SESSION['user_id'];

// Statistics
$totalAppointments = $conn->query("SELECT COUNT(*) AS count FROM appointments WHERE doctor_id = $doctor_id")->fetch_assoc()['count'];
$upcomingAppointments = $conn->query("SELECT COUNT(*) AS count FROM appointments WHERE doctor_id = $doctor_id AND status = 'Scheduled' AND appointment_date >= NOW()")->fetch_assoc()['count'];
$totalPrescriptions = $conn->query("SELECT COUNT(*) AS count FROM prescriptions WHERE doctor_id = $doctor_id")->fetch_assoc()['count'];
$completedAppointments = $conn->query("SELECT COUNT(*) AS count FROM appointments WHERE doctor_id = $doctor_id AND status = 'Completed'")->fetch_assoc()['count'];

// Recent/Upcoming Appointments
$recentAppointments = $conn->query("
    SELECT a.*, p.name AS patient_name 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.doctor_id = $doctor_id
    ORDER BY a.appointment_date DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Hospital Management</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <?php include '../includes/sidebar-doctor.php'; ?>

        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <?php include '../includes/navbar.php'; ?>

            <!-- Main Content -->
            <div class="container-fluid p-4">
                <h2 class="mb-4">
                    <i class="fas fa-user-md me-2"></i>Doctor Dashboard
                </h2>

                <!-- Statistics Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Appointments</h6>
                                        <h2 class="mb-0"><?php echo $totalAppointments; ?></h2>
                                    </div>
                                    <i class="fas fa-calendar-check fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Upcoming</h6>
                                        <h2 class="mb-0"><?php echo $upcomingAppointments; ?></h2>
                                    </div>
                                    <i class="fas fa-clock fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Prescriptions</h6>
                                        <h2 class="mb-0"><?php echo $totalPrescriptions; ?></h2>
                                    </div>
                                    <i class="fas fa-prescription-bottle fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Completed</h6>
                                        <h2 class="mb-0"><?php echo $completedAppointments; ?></h2>
                                    </div>
                                    <i class="fas fa-check-circle fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Appointments Table -->
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Recent Appointments</h5>
                        <a href="appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Date & Time</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recentAppointments->num_rows > 0): ?>
                                        <?php while ($row = $recentAppointments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($row['appointment_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($row['reason'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $row['status'] == 'Scheduled' ? 'primary' : 
                                                            ($row['status'] == 'Completed' ? 'success' : 'danger'); 
                                                    ?>">
                                                        <?php echo $row['status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($row['status'] == 'Scheduled'): ?>
                                                        <a href="prescriptions.php?patient_id=<?php echo $row['patient_id']; ?>&appointment_id=<?php echo $row['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-prescription"></i> Prescribe
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No recent appointments</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div><!-- End container-fluid -->
        </div><!-- End content -->
    </div><!-- End wrapper -->

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/script.js"></script>
</body>
</html>
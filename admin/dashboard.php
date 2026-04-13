<?php
require_once '../includes/config.php';
requireRole('admin');

// Fetch statistics
$totalPatients = $conn->query("SELECT COUNT(*) AS count FROM patients")->fetch_assoc()['count'];
$totalDoctors = $conn->query("SELECT COUNT(*) AS count FROM doctors")->fetch_assoc()['count'];
$totalAppointments = $conn->query("SELECT COUNT(*) AS count FROM appointments")->fetch_assoc()['count'];
$totalRevenue = $conn->query("SELECT SUM(amount) AS total FROM billing WHERE status='Paid'")->fetch_assoc()['total'] ?? 0;
$lowStockCount = $conn->query("SELECT COUNT(*) AS count FROM drugs WHERE stock_quantity < 50")->fetch_assoc()['count'];
$pendingBills = $conn->query("SELECT COUNT(*) AS count FROM billing WHERE status='Pending'")->fetch_assoc()['count'];

// Recent appointments
$recentAppointments = $conn->query("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    ORDER BY a.appointment_date DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hospital Management</title>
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
        <?php include '../includes/sidebar-admin.php'; ?>

        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <?php include '../includes/navbar.php'; ?>

            <!-- Main Content -->
            <div class="container-fluid p-4">
                <h2 class="mb-4">
                    <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                </h2>

                <!-- Statistics Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Patients</h6>
                                        <h2 class="mb-0"><?php echo $totalPatients; ?></h2>
                                    </div>
                                    <i class="fas fa-users fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Doctors</h6>
                                        <h2 class="mb-0"><?php echo $totalDoctors; ?></h2>
                                    </div>
                                    <i class="fas fa-user-md fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Appointments</h6>
                                        <h2 class="mb-0"><?php echo $totalAppointments; ?></h2>
                                    </div>
                                    <i class="fas fa-calendar-check fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="card stats-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Revenue (Paid)</h6>
                                        <h2 class="mb-0">₹<?php echo number_format($totalRevenue, 2); ?></h2>
                                    </div>
                                    <i class="fas fa-rupee-sign fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Second Row Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card stats-card bg-danger text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Low Stock Alert</h6>
                                        <h2 class="mb-0"><?php echo $lowStockCount; ?></h2>
                                        <small>Drugs below 50 units</small>
                                    </div>
                                    <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card stats-card bg-secondary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Pending Bills</h6>
                                        <h2 class="mb-0"><?php echo $pendingBills; ?></h2>
                                        <small>Awaiting payment</small>
                                    </div>
                                    <i class="fas fa-file-invoice fa-3x opacity-50"></i>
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
                                        <th>Doctor</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recentAppointments->num_rows > 0): ?>
                                        <?php while ($row = $recentAppointments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['doctor_name']); ?></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($row['appointment_date'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $row['status'] == 'Scheduled' ? 'primary' : 
                                                            ($row['status'] == 'Completed' ? 'success' : 'danger'); 
                                                    ?>">
                                                        <?php echo $row['status']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No recent appointments</td>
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
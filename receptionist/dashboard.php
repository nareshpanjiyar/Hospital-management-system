<?php
require_once '../includes/config.php';
requireRole('receptionist');

$totalPatients = $conn->query("SELECT COUNT(*) AS count FROM patients")->fetch_assoc()['count'];
$todayAppointments = $conn->query("SELECT COUNT(*) AS count FROM appointments WHERE DATE(appointment_date) = CURDATE()")->fetch_assoc()['count'];
$pendingBills = $conn->query("SELECT COUNT(*) AS count FROM billing WHERE status='Pending'")->fetch_assoc()['count'];
$admittedPatients = $conn->query("SELECT COUNT(*) AS count FROM patients WHERE status='Admitted'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Receptionist Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-receptionist.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i>Receptionist Dashboard</h2>
            <div class="row g-3">
                <div class="col-md-3"><div class="card stats-card bg-primary text-white"><div class="card-body"><div class="d-flex justify-content-between"><div><h6>Total Patients</h6><h2><?= $totalPatients ?></h2></div><i class="fas fa-users fa-3x opacity-50"></i></div></div></div></div>
                <div class="col-md-3"><div class="card stats-card bg-success text-white"><div class="card-body"><div class="d-flex justify-content-between"><div><h6>Today's Appointments</h6><h2><?= $todayAppointments ?></h2></div><i class="fas fa-calendar-check fa-3x opacity-50"></i></div></div></div></div>
                <div class="col-md-3"><div class="card stats-card bg-warning text-white"><div class="card-body"><div class="d-flex justify-content-between"><div><h6>Pending Bills</h6><h2><?= $pendingBills ?></h2></div><i class="fas fa-file-invoice fa-3x opacity-50"></i></div></div></div></div>
                <div class="col-md-3"><div class="card stats-card bg-info text-white"><div class="card-body"><div class="d-flex justify-content-between"><div><h6>Admitted Patients</h6><h2><?= $admittedPatients ?></h2></div><i class="fas fa-procedures fa-3x opacity-50"></i></div></div></div></div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<nav id="sidebar" class="bg-dark text-white">
    <div class="sidebar-header p-3">
        <h4><i class="fas fa-user-tie me-2"></i>Receptionist</h4>
    </div>
    <ul class="list-unstyled components">
        <li class="<?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>"><a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='register-patient.php'?'active':'' ?>"><a href="register-patient.php"><i class="fas fa-user-plus me-2"></i>Register Patient</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='appointments.php'?'active':'' ?>"><a href="appointments.php"><i class="fas fa-calendar-check me-2"></i>Book Appointment</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='billing.php'?'active':'' ?>"><a href="billing.php"><i class="fas fa-file-invoice-dollar me-2"></i>Generate Bill</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='admissions.php'?'active':'' ?>"><a href="admissions.php"><i class="fas fa-procedures me-2"></i>Admissions/Discharge</a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
    </ul>
</nav>
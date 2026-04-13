<nav id="sidebar" class="bg-dark text-white">
    <div class="sidebar-header p-3"><h4><i class="fas fa-user me-2"></i>Patient Portal</h4></div>
    <ul class="list-unstyled components">
        <li class="<?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>"><a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='appointments.php'?'active':'' ?>"><a href="appointments.php"><i class="fas fa-calendar-check me-2"></i>My Appointments</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='prescriptions.php'?'active':'' ?>"><a href="prescriptions.php"><i class="fas fa-prescription me-2"></i>My Prescriptions</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF'])=='billing.php'?'active':'' ?>"><a href="billing.php"><i class="fas fa-file-invoice-dollar me-2"></i>My Bills</a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
    </ul>
</nav>
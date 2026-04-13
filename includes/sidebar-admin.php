<nav id="sidebar" class="bg-dark text-white">
    <div class="sidebar-header p-3">
        <h4><i class="fas fa-hospital me-2"></i>HMS Admin</h4>
    </div>
    <ul class="list-unstyled components">
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>"><a href="dashboard.php"><i
                    class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'patients.php' ? 'active' : '' ?>"><a href="patients.php"><i
                    class="fas fa-users me-2"></i>Patients</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'doctors.php' ? 'active' : '' ?>"><a href="doctors.php"><i
                    class="fas fa-user-md me-2"></i>Doctors</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : '' ?>"><a href="appointments.php"><i
                    class="fas fa-calendar-check me-2"></i>Appointments</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'drugs.php' ? 'active' : '' ?>"><a href="drugs.php"><i
                    class="fas fa-pills me-2"></i>Drug Inventory</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'prescriptions.php' ? 'active' : '' ?>"><a
                href="prescriptions.php"><i class="fas fa-prescription me-2"></i>Prescriptions</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'billing.php' ? 'active' : '' ?>"><a href="billing.php"><i
                    class="fas fa-file-invoice-dollar me-2"></i>Billing</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'receptionists.php' ? 'active' : '' ?>"><a
                href="receptionists.php"><i class="fas fa-user-tie me-2"></i>Receptionists</a></li>
        <li class="<?= basename($_SERVER['PHP_SELF']) == 'admissions.php' ? 'active' : '' ?>"><a href="admissions.php"><i
                    class="fas fa-procedures me-2"></i>Admissions</a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
    </ul>
</nav>
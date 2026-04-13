<?php
require_once '../includes/config.php';
requireRole('receptionist');
$message = $error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $name = trim($_POST['name']);
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $blood_group = $_POST['blood_group'] ?? null;
    $admission_date = $_POST['admission_date'] ?: null;
    $status = $_POST['status'] ?? null;

    if (empty($username) || empty($password) || empty($name) || empty($phone)) {
        $error = "Required fields missing.";
    } else {
        $stmt = $conn->prepare("INSERT INTO patients (username, password, name, age, gender, phone, email, address, blood_group, admission_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisssssss", $username, $password, $name, $age, $gender, $phone, $email, $address, $blood_group, $admission_date, $status);
        if ($stmt->execute()) {
            $message = "Patient registered successfully. Login: $username / $password";
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Register Patient</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-receptionist.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <h2><i class="fas fa-user-plus me-2"></i>Register New Patient</h2>
            <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <div class="card"><div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6"><label>Username *</label><input type="text" class="form-control" name="username" required></div>
                        <div class="col-md-6"><label>Password *</label><input type="text" class="form-control" name="password" required></div>
                        <div class="col-md-6"><label>Full Name *</label><input type="text" class="form-control" name="name" required></div>
                        <div class="col-md-3"><label>Age *</label><input type="number" class="form-control" name="age" required></div>
                        <div class="col-md-3"><label>Gender</label><select class="form-select" name="gender"><option>Male</option><option>Female</option><option>Other</option></select></div>
                        <div class="col-md-6"><label>Phone *</label><input type="tel" class="form-control" name="phone" required></div>
                        <div class="col-md-6"><label>Email</label><input type="email" class="form-control" name="email"></div>
                        <div class="col-md-12"><label>Address</label><textarea class="form-control" name="address" rows="2"></textarea></div>
                        <div class="col-md-4"><label>Blood Group</label><select class="form-select" name="blood_group"><option value="">Unknown</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>O+</option><option>O-</option><option>AB+</option><option>AB-</option></select></div>
                        <div class="col-md-4"><label>Admission Date</label><input type="date" class="form-control" name="admission_date"></div>
                        <div class="col-md-4"><label>Status</label><select class="form-select" name="status"><option value="">Not Admitted</option><option value="Admitted">Admitted</option><option value="Discharged">Discharged</option></select></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary">Register Patient</button></div>
                    </div>
                </form>
            </div></div>
        </div>
    </div>
</div>
</body>
</html>
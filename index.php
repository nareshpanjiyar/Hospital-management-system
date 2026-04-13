<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            exit();
        case 'doctor':
            header("Location: doctor/dashboard.php");
            exit();
        case 'patient':
            header("Location: patient/dashboard.php");
            exit();
        case 'receptionist':
            header("Location: receptionist/dashboard.php");
            exit();
    }
}

$login_error = '';
$booking_message = $booking_error = '';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login_submit'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($username) || empty($password)) {
        $login_error = 'Please enter username and password.';
    } else {
        $table = '';
        switch ($role) {
            case 'admin':        $table = 'admins'; break;
            case 'doctor':       $table = 'doctors'; break;
            case 'patient':      $table = 'patients'; break;
            case 'receptionist': $table = 'receptionists'; break;
            default:
                $login_error = 'Invalid role selected.';
                break;
        }
        if ($table) {
            $stmt = $conn->prepare("SELECT id, password, name FROM $table WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                if ($password === $user['password']) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $role;

                    switch ($role) {
                        case 'admin':
                            header("Location: admin/dashboard.php");
                            exit();
                        case 'doctor':
                            header("Location: doctor/dashboard.php");
                            exit();
                        case 'patient':
                            header("Location: patient/dashboard.php");
                            exit();
                        case 'receptionist':
                            header("Location: receptionist/dashboard.php");
                            exit();
                    }
                } else {
                    $login_error = 'Invalid username or password.';
                }
            } else {
                $login_error = 'Invalid username or password.';
            }
            $stmt->close();
        }
    }
}

// Handle Appointment Booking
$doctors = $conn->query("SELECT id, name, specialization FROM doctors ORDER BY name");
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $name = trim($_POST['name']);
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];
    $reason = trim($_POST['reason']);

    if (empty($name) || empty($age) || empty($phone) || empty($doctor_id) || empty($appointment_date)) {
        $booking_error = "Please fill all required fields.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM patients WHERE phone = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $patient_id = $result->fetch_assoc()['id'];
        } else {
            $default_pass = $phone;
            $stmt = $conn->prepare("INSERT INTO patients (username, password, name, age, gender, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssisss", $phone, $default_pass, $name, $age, $gender, $phone, $email);
            $stmt->execute();
            $patient_id = $conn->insert_id;
        }
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status) VALUES (?, ?, ?, ?, 'Scheduled')");
        $stmt->bind_param("iiss", $patient_id, $doctor_id, $appointment_date, $reason);
        if ($stmt->execute()) {
            $booking_message = "Appointment booked! Your login: Username = $phone, Password = $phone";
        } else {
            $booking_error = "Booking failed: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMS _MITWPU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f8fafc; }
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 0; }
        .navbar-brand { font-weight: 700; color: #2c3e50 !important; }
        .btn-login { background: linear-gradient(135deg, #3498db, #2c3e50); color: white; border: none; padding: 8px 20px; border-radius: 30px; font-weight: 500; }
        .btn-login:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 5px 15px rgba(52,152,219,0.3); color: white; }
        .hero-section { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 80px 0; border-radius: 0 0 50px 50px; margin-bottom: 50px; }
        .hero-section h1 { font-weight: 700; font-size: 3rem; }
        .service-card { background: white; border-radius: 20px; padding: 30px 20px; text-align: center; box-shadow: 0 5px 20px rgba(0,0,0,0.05); transition: transform 0.3s; height: 100%; }
        .service-card:hover { transform: translateY(-10px); }
        .service-icon { font-size: 3rem; color: #3498db; margin-bottom: 20px; }
        .booking-section { background: white; border-radius: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); padding: 40px; margin: 50px 0; }
        .btn-primary { background: #3498db; border: none; padding: 12px 30px; border-radius: 50px; font-weight: 600; }
        .btn-primary:hover { background: #2c3e50; }
        .modal-content { border-radius: 20px; border: none; }
        .modal-header { background: linear-gradient(135deg, #3498db, #2c3e50); color: white; border-radius: 20px 20px 0 0; }
        .btn-close-white { filter: brightness(0) invert(1); }
        .footer { background: #2c3e50; color: white; padding: 40px 0; margin-top: 80px; }
    </style>
</head>
<body>
    <!-- Sticky Navigation Bar -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-hospital me-2"></i>HMS - MIT WPU</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="#doctors">Doctors</a></li>
                    <li class="nav-item"><a class="nav-link" href="#book">Book Appointment</a></li>
                    <li class="nav-item ms-3">
                        <button class="btn btn-login" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1>Your Health, Our Priority</h1>
            <p class="lead mb-4">Experience world-class healthcare with compassion and expertise.</p>
            <a href="#book" class="btn btn-light btn-lg rounded-pill px-5 py-3 fw-semibold">
                <i class="fas fa-calendar-plus me-2"></i>Book Appointment Now
            </a>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="container py-5">
        <h2 class="text-center fw-bold mb-5">Our Services</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="service-card">
                    <i class="fas fa-ambulance service-icon"></i>
                    <h4>24/7 Emergency</h4>
                    <p class="text-muted">Round-the-clock emergency services with rapid response.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="service-card">
                    <i class="fas fa-user-md service-icon"></i>
                    <h4>Expert Specialists</h4>
                    <p class="text-muted">Consult with top specialists across all medical fields.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="service-card">
                    <i class="fas fa-microscope service-icon"></i>
                    <h4>Advanced Diagnostics</h4>
                    <p class="text-muted">State-of-the-art lab and imaging facilities.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Doctors Preview -->
    <section id="doctors" class="container py-5">
        <h2 class="text-center fw-bold mb-5">Meet Our Doctors</h2>
        <div class="row g-4">
            <?php
            $doc_list = $conn->query("SELECT name, specialization FROM doctors LIMIT 3");
            while ($doc = $doc_list->fetch_assoc()):
            ?>
            <div class="col-md-4">
                <div class="service-card">
                    <i class="fas fa-user-circle fa-4x text-primary mb-3"></i>
                    <h5>Dr. <?php echo htmlspecialchars($doc['name']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($doc['specialization']); ?></p>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </section>

    <!-- Booking Section -->
    <section id="book" class="container">
        <div class="booking-section">
            <h2 class="text-center fw-bold mb-4">Book Your Appointment</h2>
            <p class="text-center text-muted mb-5">Fill your details – we'll create an account automatically.</p>
            <?php if ($booking_message): ?>
                <div class="alert alert-success"><?php echo $booking_message; ?></div>
            <?php endif; ?>
            <?php if ($booking_error): ?>
                <div class="alert alert-danger"><?php echo $booking_error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6"><input type="text" class="form-control" name="name" placeholder="Full Name *" required></div>
                    <div class="col-md-3"><input type="number" class="form-control" name="age" placeholder="Age *" required></div>
                    <div class="col-md-3">
                        <select class="form-select" name="gender">
                            <option>Male</option>
                            <option>Female</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div class="col-md-6"><input type="tel" class="form-control" name="phone" placeholder="Phone *" required></div>
                    <div class="col-md-6"><input type="email" class="form-control" name="email" placeholder="Email (optional)"></div>
                    <div class="col-md-12">
                        <select class="form-select" name="doctor_id" required>
                            <option value="">Select Doctor *</option>
                            <?php while ($d = $doctors->fetch_assoc()): ?>
                                <option value="<?php echo $d['id']; ?>">Dr. <?php echo htmlspecialchars($d['name']); ?> (<?php echo $d['specialization']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <input type="datetime-local" class="form-control" name="appointment_date" required>
                    </div>
                    <div class="col-md-12">
                        <textarea class="form-control" name="reason" rows="3" placeholder="Reason for visit"></textarea>
                    </div>
                    <div class="col-12 text-center">
                        <button type="submit" name="book_appointment" class="btn btn-primary px-5">Confirm Booking</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container text-center">
            <p class="mb-0">&copy; 2026 HMS - MIT-WPU. All rights reserved.</p>
        </div>
    </footer>

    <!-- Login Modal -->
    <div class="modal fade" id="loginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-sign-in-alt me-2"></i>Portal Login</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <?php if ($login_error): ?>
                        <div class="alert alert-danger"><?php echo $login_error; ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Login as</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="role" id="modalAdmin" value="admin" checked>
                                <label class="btn btn-outline-primary" for="modalAdmin">Admin</label>
                                <input type="radio" class="btn-check" name="role" id="modalDoctor" value="doctor">
                                <label class="btn btn-outline-primary" for="modalDoctor">Doctor</label>
                                <input type="radio" class="btn-check" name="role" id="modalPatient" value="patient">
                                <label class="btn btn-outline-primary" for="modalPatient">Patient</label>
                                <input type="radio" class="btn-check" name="role" id="modalReceptionist" value="receptionist">
                                <label class="btn btn-outline-primary" for="modalReceptionist">Receptionist</label>
                            </div>
                        </div>
                        <div class="mb-3"><input type="text" class="form-control" name="username" placeholder="Username" required></div>
                        <div class="mb-3"><input type="password" class="form-control" name="password" placeholder="Password" required></div>
                        <button type="submit" name="login_submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    <div class="mt-3 small text-muted">
                        <strong>Demo:</strong> admin/admin123 | dr.smith/doctor123 | john_doe/patient123 | reception/reception123
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
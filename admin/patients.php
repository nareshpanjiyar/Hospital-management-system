<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Handle Add/Edit Patient
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_patient'])) {
    $patient_id = $_POST['patient_id'] ?? null;
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $name = trim($_POST['name']);
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $blood_group = $_POST['blood_group'] ?? null;

    if (empty($username) || empty($name) || empty($age) || empty($phone)) {
        $error = "Please fill all required fields.";
    } else {
        if ($patient_id) {
            // Update existing patient
            $sql = "UPDATE patients SET username=?, name=?, age=?, gender=?, phone=?, email=?, address=?, blood_group=?";
            $params = [$username, $name, $age, $gender, $phone, $email, $address, $blood_group];
            $types = "ssisssss";
            if (!empty($password)) {
                $sql .= ", password=?";
                $params[] = $password; // Plain text for demo; use password_hash() in production
                $types .= "s";
            }
            $sql .= " WHERE id=?";
            $params[] = $patient_id;
            $types .= "i";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
        } else {
            // Insert new patient
            if (empty($password)) {
                $error = "Password is required for new patient.";
            } else {
                $stmt = $conn->prepare("INSERT INTO patients (username, password, name, age, gender, phone, email, address, blood_group) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssisssss", $username, $password, $name, $age, $gender, $phone, $email, $address, $blood_group);
            }
        }
        if (!isset($error) && $stmt->execute()) {
            $message = $patient_id ? "Patient updated successfully." : "Patient added successfully.";
        } elseif (!isset($error)) {
            $error = "Error: " . $stmt->error;
        }
        if (isset($stmt)) $stmt->close();
    }
}

// Delete Patient
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM patients WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    if ($stmt->execute()) {
        $message = "Patient deleted.";
    } else {
        $error = "Delete failed: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all patients
$patients = $conn->query("SELECT * FROM patients ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients Management - Admin</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .blood-group-badge {
            background-color: #f8d7da;
            color: #721c24;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        .table-actions {
            white-space: nowrap;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-admin.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-users me-2"></i>Patients Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#patientModal" onclick="resetForm()">
                    <i class="fas fa-plus-circle me-2"></i>Add New Patient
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

            <!-- Search & Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search Patients</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by name, phone, email...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-filter me-1"></i>Filter by Gender</label>
                            <select id="genderFilter" class="form-select">
                                <option value="all">All Genders</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold"><i class="fas fa-tint me-1"></i>Blood Group</label>
                            <select id="bloodFilter" class="form-select">
                                <option value="all">All Groups</option>
                                <option value="A+">A+</option><option value="A-">A-</option>
                                <option value="B+">B+</option><option value="B-">B-</option>
                                <option value="O+">O+</option><option value="O-">O-</option>
                                <option value="AB+">AB+</option><option value="AB-">AB-</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Patients Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="patientsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Name</th>
                                    <th>Age</th>
                                    <th>Gender</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Blood</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($patients->num_rows > 0): ?>
                                    <?php while ($row = $patients->fetch_assoc()): ?>
                                        <tr data-gender="<?php echo $row['gender']; ?>" data-blood="<?php echo $row['blood_group'] ?? ''; ?>">
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo $row['age']; ?></td>
                                            <td><?php echo $row['gender']; ?></td>
                                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email'] ?: '—'); ?></td>
                                            <td>
                                                <?php if ($row['blood_group']): ?>
                                                    <span class="blood-group-badge"><?php echo $row['blood_group']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center table-actions">
                                                <button class="btn btn-sm btn-outline-primary edit-btn" 
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($row['username']); ?>"
                                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                    data-age="<?php echo $row['age']; ?>"
                                                    data-gender="<?php echo $row['gender']; ?>"
                                                    data-phone="<?php echo htmlspecialchars($row['phone']); ?>"
                                                    data-email="<?php echo htmlspecialchars($row['email']); ?>"
                                                    data-address="<?php echo htmlspecialchars($row['address']); ?>"
                                                    data-blood="<?php echo $row['blood_group']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Delete this patient? All related appointments and records will also be deleted.')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" class="text-center py-4 text-muted">No patients found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Patient Modal -->
<div class="modal fade" id="patientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitle"><i class="fas fa-user-plus me-2"></i>Add New Patient</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="patient_id" id="patient_id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" id="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password <span class="text-danger" id="passwordReq">*</span></label>
                            <input type="text" class="form-control" name="password" id="password" placeholder="Leave blank to keep unchanged">
                            <small class="text-muted" id="passwordHelp">Required for new patients</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="name" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Age <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="age" id="age" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Gender</label>
                            <select class="form-select" name="gender" id="gender">
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone" id="phone" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" name="email" id="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Blood Group</label>
                            <select class="form-select" name="blood_group" id="blood_group">
                                <option value="">Unknown</option>
                                <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                                <option>O+</option><option>O-</option><option>AB+</option><option>AB-</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Address</label>
                            <textarea class="form-control" name="address" id="address" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_patient" class="btn btn-primary px-4">Save Patient</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Reset form for new patient
function resetForm() {
    document.getElementById('patient_id').value = '';
    document.getElementById('username').value = '';
    document.getElementById('password').value = '';
    document.getElementById('name').value = '';
    document.getElementById('age').value = '';
    document.getElementById('gender').value = 'Male';
    document.getElementById('phone').value = '';
    document.getElementById('email').value = '';
    document.getElementById('address').value = '';
    document.getElementById('blood_group').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus me-2"></i>Add New Patient';
    document.getElementById('passwordReq').style.display = 'inline';
    document.getElementById('passwordHelp').style.display = 'block';
    document.getElementById('password').required = true;
}

// Edit button handler
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('patient_id').value = this.dataset.id;
        document.getElementById('username').value = this.dataset.username;
        document.getElementById('password').value = '';
        document.getElementById('name').value = this.dataset.name;
        document.getElementById('age').value = this.dataset.age;
        document.getElementById('gender').value = this.dataset.gender;
        document.getElementById('phone').value = this.dataset.phone;
        document.getElementById('email').value = this.dataset.email;
        document.getElementById('address').value = this.dataset.address;
        document.getElementById('blood_group').value = this.dataset.blood;
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Patient';
        document.getElementById('passwordReq').style.display = 'none';
        document.getElementById('passwordHelp').style.display = 'none';
        document.getElementById('password').required = false;
        new bootstrap.Modal(document.getElementById('patientModal')).show();
    });
});

// Filter functionality
const searchInput = document.getElementById('searchInput');
const genderFilter = document.getElementById('genderFilter');
const bloodFilter = document.getElementById('bloodFilter');
const tableRows = document.querySelectorAll('#patientsTable tbody tr');

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const genderValue = genderFilter.value;
    const bloodValue = bloodFilter.value;

    tableRows.forEach(row => {
        if (row.cells.length < 9) return;
        const text = row.textContent.toLowerCase();
        const gender = row.dataset.gender;
        const blood = row.dataset.blood;

        let show = true;
        if (searchTerm && !text.includes(searchTerm)) show = false;
        if (genderValue !== 'all' && gender !== genderValue) show = false;
        if (bloodValue !== 'all' && blood !== bloodValue) show = false;

        row.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterTable);
genderFilter.addEventListener('change', filterTable);
bloodFilter.addEventListener('change', filterTable);
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
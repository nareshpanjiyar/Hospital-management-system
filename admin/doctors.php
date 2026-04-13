<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Handle Add/Edit Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_doctor'])) {
    $doctor_id = $_POST['doctor_id'] ?? null;
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $name = trim($_POST['name']);
    $specialization = trim($_POST['specialization']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $license_number = trim($_POST['license_number']);

    if (empty($username) || empty($name) || empty($specialization) || empty($phone)) {
        $error = "Please fill all required fields.";
    } else {
        if ($doctor_id) {
            // Update existing doctor
            $sql = "UPDATE doctors SET username=?, name=?, specialization=?, phone=?, email=?, license_number=?";
            $params = [$username, $name, $specialization, $phone, $email, $license_number];
            $types = "ssssss";
            if (!empty($password)) {
                $sql .= ", password=?";
                $params[] = $password; // Plain text for demo; use password_hash() in production
                $types .= "s";
            }
            $sql .= " WHERE id=?";
            $params[] = $doctor_id;
            $types .= "i";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
        } else {
            // Insert new doctor
            if (empty($password)) {
                $error = "Password is required for new doctor.";
            } else {
                $stmt = $conn->prepare("INSERT INTO doctors (username, password, name, specialization, phone, email, license_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $username, $password, $name, $specialization, $phone, $email, $license_number);
            }
        }
        if (!isset($error) && $stmt->execute()) {
            $message = $doctor_id ? "Doctor updated successfully." : "Doctor added successfully.";
        } elseif (!isset($error)) {
            $error = "Error: " . $stmt->error;
        }
        if (isset($stmt)) $stmt->close();
    }
}

// Delete Doctor
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM doctors WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    if ($stmt->execute()) {
        $message = "Doctor deleted.";
    } else {
        $error = "Delete failed. Doctor may have existing appointments.";
    }
    $stmt->close();
}

// Fetch all doctors
$doctors = $conn->query("SELECT * FROM doctors ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctors Management - Admin</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .specialization-badge {
            background-color: #d4edda;
            color: #155724;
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
                <h2><i class="fas fa-user-md me-2"></i>Doctors Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#doctorModal" onclick="resetForm()">
                    <i class="fas fa-plus-circle me-2"></i>Add New Doctor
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
                            <label class="form-label fw-semibold"><i class="fas fa-search me-1"></i>Search Doctors</label>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by name, specialization, phone...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-stethoscope me-1"></i>Filter by Specialization</label>
                            <select id="specializationFilter" class="form-select">
                                <option value="all">All Specializations</option>
                                <?php
                                $specs = $conn->query("SELECT DISTINCT specialization FROM doctors ORDER BY specialization");
                                while($spec = $specs->fetch_assoc()):
                                ?>
                                    <option value="<?php echo htmlspecialchars($spec['specialization']); ?>">
                                        <?php echo htmlspecialchars($spec['specialization']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Doctors Table -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="doctorsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Name</th>
                                    <th>Specialization</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>License #</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($doctors->num_rows > 0): ?>
                                    <?php while ($row = $doctors->fetch_assoc()): ?>
                                        <tr data-specialization="<?php echo htmlspecialchars($row['specialization']); ?>">
                                            <td>#<?php echo $row['id']; ?></td>
                                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td>
                                                <span class="specialization-badge">
                                                    <?php echo htmlspecialchars($row['specialization']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email'] ?: '—'); ?></td>
                                            <td><?php echo htmlspecialchars($row['license_number'] ?: '—'); ?></td>
                                            <td class="text-center table-actions">
                                                <button class="btn btn-sm btn-outline-primary edit-btn" 
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($row['username']); ?>"
                                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                                    data-specialization="<?php echo htmlspecialchars($row['specialization']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($row['phone']); ?>"
                                                    data-email="<?php echo htmlspecialchars($row['email']); ?>"
                                                    data-license="<?php echo htmlspecialchars($row['license_number']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $row['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Delete this doctor? All related appointments will also be deleted.')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="8" class="text-center py-4 text-muted">No doctors found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Doctor Modal -->
<div class="modal fade" id="doctorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalTitle"><i class="fas fa-user-md me-2"></i>Add New Doctor</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="doctor_id" id="doctor_id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" id="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password <span class="text-danger" id="passwordReq">*</span></label>
                            <input type="text" class="form-control" name="password" id="password" placeholder="Leave blank to keep unchanged">
                            <small class="text-muted" id="passwordHelp">Required for new doctors</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Specialization <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="specialization" id="specialization" required>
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
                            <label class="form-label fw-semibold">License Number</label>
                            <input type="text" class="form-control" name="license_number" id="license_number">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_doctor" class="btn btn-primary px-4">Save Doctor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Reset form for new doctor
function resetForm() {
    document.getElementById('doctor_id').value = '';
    document.getElementById('username').value = '';
    document.getElementById('password').value = '';
    document.getElementById('name').value = '';
    document.getElementById('specialization').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('email').value = '';
    document.getElementById('license_number').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-md me-2"></i>Add New Doctor';
    document.getElementById('passwordReq').style.display = 'inline';
    document.getElementById('passwordHelp').style.display = 'block';
    document.getElementById('password').required = true;
}

// Edit button handler
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('doctor_id').value = this.dataset.id;
        document.getElementById('username').value = this.dataset.username;
        document.getElementById('password').value = '';
        document.getElementById('name').value = this.dataset.name;
        document.getElementById('specialization').value = this.dataset.specialization;
        document.getElementById('phone').value = this.dataset.phone;
        document.getElementById('email').value = this.dataset.email;
        document.getElementById('license_number').value = this.dataset.license;
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Doctor';
        document.getElementById('passwordReq').style.display = 'none';
        document.getElementById('passwordHelp').style.display = 'none';
        document.getElementById('password').required = false;
        new bootstrap.Modal(document.getElementById('doctorModal')).show();
    });
});

// Filter functionality
const searchInput = document.getElementById('searchInput');
const specializationFilter = document.getElementById('specializationFilter');
const tableRows = document.querySelectorAll('#doctorsTable tbody tr');

function filterTable() {
    const searchTerm = searchInput.value.toLowerCase();
    const specValue = specializationFilter.value;

    tableRows.forEach(row => {
        if (row.cells.length < 8) return;
        const text = row.textContent.toLowerCase();
        const specialization = row.dataset.specialization;

        let show = true;
        if (searchTerm && !text.includes(searchTerm)) show = false;
        if (specValue !== 'all' && specialization !== specValue) show = false;

        row.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('keyup', filterTable);
specializationFilter.addEventListener('change', filterTable);
</script>
<script src="../assets/js/script.js"></script>
</body>
</html>
<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Handle Add/Edit Receptionist
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_receptionist'])) {
    $receptionist_id = $_POST['receptionist_id'] ?? null;
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    if (empty($username) || empty($name) || empty($phone)) {
        $error = "Please fill all required fields.";
    } else {
        if ($receptionist_id) {
            $sql = "UPDATE receptionists SET username=?, name=?, phone=?, email=?";
            $params = [$username, $name, $phone, $email];
            $types = "ssss";
            if (!empty($password)) {
                $sql .= ", password=?";
                $params[] = $password;
                $types .= "s";
            }
            $sql .= " WHERE id=?";
            $params[] = $receptionist_id;
            $types .= "i";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
        } else {
            if (empty($password)) $error = "Password is required for new receptionist.";
            else {
                $stmt = $conn->prepare("INSERT INTO receptionists (username, password, name, phone, email) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $username, $password, $name, $phone, $email);
            }
        }
        if (!isset($error) && $stmt->execute()) {
            $message = $receptionist_id ? "Receptionist updated." : "Receptionist added.";
        } elseif (!isset($error)) {
            $error = "Error: " . $stmt->error;
        }
        if (isset($stmt)) $stmt->close();
    }
}

// Delete
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM receptionists WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    if ($stmt->execute()) $message = "Receptionist deleted.";
    else $error = "Delete failed.";
    $stmt->close();
}

$receptionists = $conn->query("SELECT * FROM receptionists ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Receptionists - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-admin.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between mb-4">
                <h2><i class="fas fa-user-tie me-2"></i>Receptionists</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#receptionistModal" onclick="resetForm()">
                    <i class="fas fa-plus me-2"></i>Add Receptionist
                </button>
            </div>
            <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <div class="card">
                <div class="card-body">
                    <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search...">
                    <table class="table table-hover searchable-table">
                        <thead><tr><th>ID</th><th>Username</th><th>Name</th><th>Phone</th><th>Email</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php while($r = $receptionists->fetch_assoc()): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars($r['username']) ?></td>
                                <td><?= htmlspecialchars($r['name']) ?></td>
                                <td><?= htmlspecialchars($r['phone']) ?></td>
                                <td><?= htmlspecialchars($r['email'] ?: '—') ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning edit-btn" 
                                        data-id="<?= $r['id'] ?>"
                                        data-username="<?= $r['username'] ?>"
                                        data-name="<?= $r['name'] ?>"
                                        data-phone="<?= $r['phone'] ?>"
                                        data-email="<?= $r['email'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?delete=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal -->
<div class="modal fade" id="receptionistModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header"><h5 class="modal-title" id="modalTitle">Add Receptionist</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="receptionist_id" id="receptionist_id">
                    <div class="mb-3"><label>Username *</label><input type="text" class="form-control" name="username" id="username" required></div>
                    <div class="mb-3"><label>Password <span id="passReq">*</span></label><input type="text" class="form-control" name="password" id="password"></div>
                    <div class="mb-3"><label>Full Name *</label><input type="text" class="form-control" name="name" id="name" required></div>
                    <div class="mb-3"><label>Phone *</label><input type="tel" class="form-control" name="phone" id="phone" required></div>
                    <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email" id="email"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" name="save_receptionist" class="btn btn-primary">Save</button></div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function resetForm() {
    document.getElementById('receptionist_id').value = '';
    document.getElementById('username').value = '';
    document.getElementById('password').value = '';
    document.getElementById('name').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('email').value = '';
    document.getElementById('modalTitle').textContent = 'Add Receptionist';
    document.getElementById('passReq').style.display = 'inline';
    document.getElementById('password').required = true;
}
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('receptionist_id').value = this.dataset.id;
        document.getElementById('username').value = this.dataset.username;
        document.getElementById('password').value = '';
        document.getElementById('name').value = this.dataset.name;
        document.getElementById('phone').value = this.dataset.phone;
        document.getElementById('email').value = this.dataset.email;
        document.getElementById('modalTitle').textContent = 'Edit Receptionist';
        document.getElementById('passReq').style.display = 'none';
        document.getElementById('password').required = false;
        new bootstrap.Modal(document.getElementById('receptionistModal')).show();
    });
});
document.getElementById('searchInput').addEventListener('keyup', function() {
    const f = this.value.toUpperCase();
    document.querySelectorAll('.searchable-table tbody tr').forEach(r => r.style.display = r.textContent.toUpperCase().includes(f) ? '' : 'none');
});
</script>
</body>
</html>
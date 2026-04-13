<?php
require_once '../includes/config.php';
requireRole('admin');

$message = $error = '';

// Update status (similar to receptionist but admin can also do it)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $patient_id = (int)$_POST['patient_id'];
    $status = $_POST['status'];
    $admission_date = !empty($_POST['admission_date']) ? $_POST['admission_date'] : null;
    $discharge_date = ($status == 'Discharged') ? date('Y-m-d') : null;

    if ($status == 'Admitted' && $admission_date) {
        $stmt = $conn->prepare("UPDATE patients SET status=?, admission_date=?, discharge_date=NULL WHERE id=?");
        $stmt->bind_param("ssi", $status, $admission_date, $patient_id);
    } elseif ($status == 'Discharged') {
        $stmt = $conn->prepare("UPDATE patients SET status=?, discharge_date=? WHERE id=?");
        $stmt->bind_param("ssi", $status, $discharge_date, $patient_id);
    } else {
        $stmt = $conn->prepare("UPDATE patients SET status=?, admission_date=NULL, discharge_date=NULL WHERE id=?");
        $stmt->bind_param("si", $status, $patient_id);
    }
    if ($stmt->execute()) $message = "Status updated.";
    else $error = "Update failed.";
    $stmt->close();
}

$patients = $conn->query("SELECT id, name, phone, age, gender, admission_date, discharge_date, status FROM patients ORDER BY FIELD(status, 'Admitted', 'Discharged', NULL)");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admissions - Admin</title>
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
            <h2 class="mb-4"><i class="fas fa-procedures me-2"></i>Admissions & Discharge</h2>
            <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
            <div class="card">
                <div class="card-body">
                    <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search patient...">
                    <table class="table table-hover searchable-table">
                        <thead><tr><th>ID</th><th>Name</th><th>Age/Gender</th><th>Phone</th><th>Admission Date</th><th>Discharge Date</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php while($p = $patients->fetch_assoc()): $status = $p['status'] ?? 'Not Admitted'; ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><?= htmlspecialchars($p['name']) ?></td>
                                <td><?= $p['age'] ?>/<?= $p['gender'] ?></td>
                                <td><?= htmlspecialchars($p['phone']) ?></td>
                                <td><?= $p['admission_date'] ? date('M d, Y', strtotime($p['admission_date'])) : '—' ?></td>
                                <td><?= $p['discharge_date'] ? date('M d, Y', strtotime($p['discharge_date'])) : '—' ?></td>
                                <td><span class="badge bg-<?= $status=='Admitted'?'warning':($status=='Discharged'?'secondary':'light text-dark') ?>"><?= $status ?></span></td>
                                <td><button class="btn btn-sm btn-outline-primary" onclick="openModal(<?= $p['id'] ?>,'<?= htmlspecialchars($p['name']) ?>','<?= $status ?>','<?= $p['admission_date'] ?? '' ?>')">Update</button></td>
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
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST">
            <div class="modal-header"><h5 class="modal-title">Update Admission Status</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="patient_id" id="modal_patient_id">
                <div class="mb-3"><label>Patient</label><input type="text" class="form-control" id="modal_patient_name" readonly disabled></div>
                <div class="mb-3"><label>New Status</label><select class="form-select" name="status" id="modal_status" onchange="toggleAdmission()">
                    <option value="">Not Admitted</option><option value="Admitted">Admit</option><option value="Discharged">Discharge</option>
                </select></div>
                <div class="mb-3" id="admission_date_group" style="display:none;"><label>Admission Date</label><input type="date" class="form-control" name="admission_date" id="admission_date"></div>
                <div id="discharge_note" style="display:none;" class="alert alert-info small">Discharge date = today.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" name="update_status" class="btn btn-primary">Save</button></div>
        </form>
    </div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openModal(id, name, status, admDate) {
    document.getElementById('modal_patient_id').value = id;
    document.getElementById('modal_patient_name').value = name;
    const sel = document.getElementById('modal_status');
    sel.value = status === 'Not Admitted' ? '' : status;
    document.getElementById('admission_date').value = admDate || new Date().toISOString().split('T')[0];
    toggleAdmission();
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
function toggleAdmission() {
    const s = document.getElementById('modal_status').value;
    document.getElementById('admission_date_group').style.display = s==='Admitted'?'block':'none';
    document.getElementById('discharge_note').style.display = s==='Discharged'?'block':'none';
}
document.getElementById('searchInput').addEventListener('keyup', function() {
    const f = this.value.toUpperCase();
    document.querySelectorAll('.searchable-table tbody tr').forEach(r => r.style.display = r.textContent.toUpperCase().includes(f) ? '' : 'none');
});
</script>
</body>
</html>
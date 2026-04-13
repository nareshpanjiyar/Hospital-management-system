<?php
require_once '../includes/config.php';
requireRole('doctor');

$doctor_id = $_SESSION['user_id'];
$message = '';

// Handle prescription submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_prescription'])) {
    $patient_id = (int)$_POST['patient_id'];
    $appointment_id = !empty($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : NULL;
    $diagnosis = trim($_POST['diagnosis']);
    $notes = trim($_POST['notes']);
    
    // Begin transaction
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, diagnosis, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiss", $patient_id, $doctor_id, $appointment_id, $diagnosis, $notes);
        $stmt->execute();
        $prescription_id = $conn->insert_id;
        
        // Insert prescription items
        if (isset($_POST['drug_id']) && is_array($_POST['drug_id'])) {
            $stmt_item = $conn->prepare("INSERT INTO prescription_items (prescription_id, drug_id, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($_POST['drug_id'] as $index => $drug_id) {
                $dosage = $_POST['dosage'][$index];
                $frequency = $_POST['frequency'][$index];
                $duration = $_POST['duration'][$index];
                $instructions = $_POST['instructions'][$index];
                $stmt_item->bind_param("iissss", $prescription_id, $drug_id, $dosage, $frequency, $duration, $instructions);
                $stmt_item->execute();
            }
        }
        $conn->commit();
        $message = '<div class="alert alert-success">Prescription created successfully.</div>';
    } catch (Exception $e) {
        $conn->rollback();
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Fetch patients and drugs for dropdowns
$patients = $conn->query("SELECT id, name FROM patients ORDER BY name");
$drugs = $conn->query("SELECT id, name, unit_price FROM drugs WHERE stock_quantity > 0 ORDER BY name");
// Fetch existing prescriptions for this doctor
$prescriptions = $conn->query("
    SELECT p.*, pt.name AS patient_name 
    FROM prescriptions p 
    JOIN patients pt ON p.patient_id = pt.id 
    WHERE p.doctor_id = $doctor_id 
    ORDER BY p.prescription_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Prescriptions - Doctor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-doctor.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-prescription-bottle me-2"></i>Prescriptions</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newPrescriptionModal">
                    <i class="fas fa-plus me-2"></i>Write New Prescription
                </button>
            </div>
            <?= $message ?>
            
            <!-- Prescription List -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>ID</th><th>Patient</th><th>Date</th><th>Diagnosis</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php while($row = $prescriptions->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['id'] ?></td>
                                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                                    <td><?= date('M d, Y h:i A', strtotime($row['prescription_date'])) ?></td>
                                    <td><?= htmlspecialchars($row['diagnosis']) ?></td>
                                    <td><span class="badge bg-<?= $row['status']=='Active'?'success':'secondary' ?>"><?= $row['status'] ?></span></td>
                                    <td>
                                        <a href="view-prescription.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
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
</div>

<!-- New Prescription Modal -->
<div class="modal fade" id="newPrescriptionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Write New Prescription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label>Patient *</label>
                            <select class="form-select" name="patient_id" required>
                                <option value="">Select Patient</option>
                                <?php while($p = $patients->fetch_assoc()): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Related Appointment (optional)</label>
                            <select class="form-select" name="appointment_id">
                                <option value="">None</option>
                                <!-- Populate with patient's appointments via JS ideally -->
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Diagnosis</label>
                        <textarea class="form-control" name="diagnosis" rows="2"></textarea>
                    </div>
                    <hr>
                    <h6>Medications</h6>
                    <div id="medication-list">
                        <div class="row medication-item mb-2">
                            <div class="col-md-3">
                                <select class="form-select" name="drug_id[]" required>
                                    <option value="">Select Drug</option>
                                    <?php $drugs->data_seek(0); while($d = $drugs->fetch_assoc()): ?>
                                        <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?> (₹<?= $d['unit_price'] ?>)</option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2"><input type="text" class="form-control" name="dosage[]" placeholder="Dosage" required></div>
                            <div class="col-md-2"><input type="text" class="form-control" name="frequency[]" placeholder="Frequency" required></div>
                            <div class="col-md-2"><input type="text" class="form-control" name="duration[]" placeholder="Duration" required></div>
                            <div class="col-md-3"><input type="text" class="form-control" name="instructions[]" placeholder="Instructions"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addMedicationRow()">
                        <i class="fas fa-plus"></i> Add Another Medication
                    </button>
                    <hr>
                    <div class="mb-3">
                        <label>Additional Notes</label>
                        <textarea class="form-control" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_prescription" class="btn btn-primary">Save Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function addMedicationRow() {
    const container = document.getElementById('medication-list');
    const newRow = document.createElement('div');
    newRow.className = 'row medication-item mb-2';
    newRow.innerHTML = `
        <div class="col-md-3">
            <select class="form-select" name="drug_id[]" required>
                <option value="">Select Drug</option>
                <?php $drugs->data_seek(0); while($d = $drugs->fetch_assoc()): ?>
                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?> (₹<?= $d['unit_price'] ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-2"><input type="text" class="form-control" name="dosage[]" placeholder="Dosage" required></div>
        <div class="col-md-2"><input type="text" class="form-control" name="frequency[]" placeholder="Frequency" required></div>
        <div class="col-md-2"><input type="text" class="form-control" name="duration[]" placeholder="Duration" required></div>
        <div class="col-md-2"><input type="text" class="form-control" name="instructions[]" placeholder="Instructions"></div>
        <div class="col-md-1"><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.medication-item').remove()"><i class="fas fa-times"></i></button></div>
    `;
    container.appendChild(newRow);
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
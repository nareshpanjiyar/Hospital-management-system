<?php
require_once '../includes/config.php';
requireRole('doctor');

$doctor_id = $_SESSION['user_id'];
$selected_patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$patient_info = null;
$appointments = null;
$prescriptions = null;

// Fetch all patients for dropdown
$patients_list = $conn->query("SELECT id, name FROM patients ORDER BY name");

// If patient selected, fetch their details and history
if ($selected_patient_id > 0) {
    // Verify this patient has appointments with this doctor (optional privacy check)
    $patient_info = $conn->query("SELECT * FROM patients WHERE id = $selected_patient_id")->fetch_assoc();
    
    if ($patient_info) {
        // Appointment history
        $appointments = $conn->query("
            SELECT a.*, d.name AS doctor_name 
            FROM appointments a
            JOIN doctors d ON a.doctor_id = d.id
            WHERE a.patient_id = $selected_patient_id
            ORDER BY a.appointment_date DESC
        ");
        
        // Prescription history
        $prescriptions = $conn->query("
            SELECT p.*, d.name AS doctor_name, d.specialization
            FROM prescriptions p
            JOIN doctors d ON p.doctor_id = d.id
            WHERE p.patient_id = $selected_patient_id
            ORDER BY p.prescription_date DESC
        ");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient History - Doctor</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .patient-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .timeline-item {
            border-left: 3px solid #3498db;
            padding-left: 20px;
            margin-bottom: 20px;
            position: relative;
        }
        .timeline-item::before {
            content: '';
            width: 12px;
            height: 12px;
            background: #3498db;
            border-radius: 50%;
            position: absolute;
            left: -7px;
            top: 5px;
        }
        .nav-tabs .nav-link {
            font-weight: 500;
            color: #495057;
        }
        .nav-tabs .nav-link.active {
            color: #3498db;
            font-weight: 600;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php include '../includes/sidebar-doctor.php'; ?>
    <div id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-history me-2"></i>Patient History</h2>
            </div>

            <!-- Patient Selector -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="fas fa-user me-1"></i>Select Patient</label>
                            <select class="form-select" name="patient_id" onchange="this.form.submit()">
                                <option value="">-- Choose a patient --</option>
                                <?php while($p = $patients_list->fetch_assoc()): ?>
                                    <option value="<?php echo $p['id']; ?>" <?php echo $selected_patient_id == $p['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>View History
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($selected_patient_id && $patient_info): ?>
                <!-- Patient Information Header -->
                <div class="patient-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h3 class="mb-2"><?php echo htmlspecialchars($patient_info['name']); ?></h3>
                            <div class="row">
                                <div class="col-md-3"><i class="fas fa-calendar-alt me-2"></i><?php echo $patient_info['age']; ?> years</div>
                                <div class="col-md-3"><i class="fas fa-venus-mars me-2"></i><?php echo $patient_info['gender']; ?></div>
                                <div class="col-md-3"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($patient_info['phone']); ?></div>
                                <div class="col-md-3"><i class="fas fa-tint me-2"></i><?php echo $patient_info['blood_group'] ?: 'Unknown'; ?></div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <a href="prescriptions.php?patient_id=<?php echo $selected_patient_id; ?>" class="btn btn-light">
                                <i class="fas fa-prescription me-1"></i>Write Prescription
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tabs for History Sections -->
                <ul class="nav nav-tabs mb-4" id="historyTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="appointments-tab" data-bs-toggle="tab" data-bs-target="#appointments" type="button" role="tab">
                            <i class="fas fa-calendar-check me-1"></i>Appointment History
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions" type="button" role="tab">
                            <i class="fas fa-prescription-bottle me-1"></i>Prescription History
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="historyTabContent">
                    <!-- Appointments Tab -->
                    <div class="tab-pane fade show active" id="appointments" role="tabpanel">
                        <?php if ($appointments && $appointments->num_rows > 0): ?>
                            <div class="timeline">
                                <?php while($appt = $appointments->fetch_assoc()): ?>
                                    <div class="timeline-item">
                                        <div class="card border-0 shadow-sm mb-3">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h5 class="mb-1"><?php echo date('F j, Y', strtotime($appt['appointment_date'])); ?></h5>
                                                        <p class="text-muted mb-2">
                                                            <i class="far fa-clock me-1"></i><?php echo date('h:i A', strtotime($appt['appointment_date'])); ?>
                                                            <span class="mx-2">|</span>
                                                            <i class="fas fa-user-md me-1"></i><?php echo htmlspecialchars($appt['doctor_name']); ?>
                                                        </p>
                                                        <p class="mb-1"><strong>Reason:</strong> <?php echo htmlspecialchars($appt['reason'] ?: 'Not specified'); ?></p>
                                                    </div>
                                                    <span class="badge bg-<?php 
                                                        echo $appt['status'] == 'Scheduled' ? 'primary' : 
                                                            ($appt['status'] == 'Completed' ? 'success' : 'danger'); 
                                                    ?>">
                                                        <?php echo $appt['status']; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-calendar-times fa-3x mb-3"></i>
                                <p>No appointment history found for this patient.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Prescriptions Tab -->
                    <div class="tab-pane fade" id="prescriptions" role="tabpanel">
                        <?php if ($prescriptions && $prescriptions->num_rows > 0): ?>
                            <?php while($presc = $prescriptions->fetch_assoc()): ?>
                                <div class="card border-0 shadow-sm mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1">Prescription #<?php echo $presc['id']; ?></h5>
                                                <p class="text-muted mb-0">
                                                    <i class="far fa-calendar-alt me-1"></i><?php echo date('F j, Y', strtotime($presc['prescription_date'])); ?>
                                                    <span class="mx-2">|</span>
                                                    <i class="fas fa-user-md me-1"></i>Dr. <?php echo htmlspecialchars($presc['doctor_name']); ?> (<?php echo $presc['specialization']; ?>)
                                                </p>
                                            </div>
                                            <span class="badge bg-<?php echo $presc['status'] == 'Active' ? 'success' : 'secondary'; ?>">
                                                <?php echo $presc['status']; ?>
                                            </span>
                                        </div>
                                        <p><strong>Diagnosis:</strong> <?php echo htmlspecialchars($presc['diagnosis'] ?: 'Not recorded'); ?></p>
                                        <?php if ($presc['notes']): ?>
                                            <p><strong>Notes:</strong> <?php echo htmlspecialchars($presc['notes']); ?></p>
                                        <?php endif; ?>
                                        
                                        <!-- Medications -->
                                        <?php
                                        $items = $conn->query("
                                            SELECT pi.*, d.name AS drug_name 
                                            FROM prescription_items pi
                                            JOIN drugs d ON pi.drug_id = d.id
                                            WHERE pi.prescription_id = {$presc['id']}
                                        ");
                                        if ($items->num_rows > 0):
                                        ?>
                                            <h6 class="mt-3 mb-2"><i class="fas fa-pills me-1"></i>Medications</h6>
                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <thead><tr><th>Drug</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th></tr></thead>
                                                    <tbody>
                                                        <?php while($item = $items->fetch_assoc()): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($item['drug_name']); ?></td>
                                                                <td><?php echo htmlspecialchars($item['dosage']); ?></td>
                                                                <td><?php echo htmlspecialchars($item['frequency']); ?></td>
                                                                <td><?php echo htmlspecialchars($item['duration']); ?></td>
                                                                <td><?php echo htmlspecialchars($item['instructions'] ?: '—'); ?></td>
                                                            </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-prescription fa-3x mb-3"></i>
                                <p>No prescription history found for this patient.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($selected_patient_id && !$patient_info): ?>
                <div class="alert alert-warning">Patient not found.</div>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-users fa-4x mb-3"></i>
                    <h4>Select a patient to view their medical history</h4>
                    <p>Use the dropdown above to choose a patient.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/script.js"></script>
</body>
</html>
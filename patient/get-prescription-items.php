<?php
require_once '../includes/config.php';
requireRole('patient');

if (isset($_GET['id'])) {
    $prescription_id = (int)$_GET['id'];
    $patient_id = $_SESSION['user_id'];
    
    // Verify prescription belongs to this patient
    $check = $conn->query("SELECT id FROM prescriptions WHERE id = $prescription_id AND patient_id = $patient_id");
    if ($check->num_rows > 0) {
        $items = $conn->query("
            SELECT pi.*, d.name AS drug_name 
            FROM prescription_items pi
            JOIN drugs d ON pi.drug_id = d.id
            WHERE pi.prescription_id = $prescription_id
            ORDER BY pi.id
        ");
        $result = [];
        while ($row = $items->fetch_assoc()) {
            $result[] = $row;
        }
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }
}
http_response_code(403);
echo json_encode(['error' => 'Access denied']);
?>
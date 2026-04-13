<?php
require_once '../includes/config.php';
requireRole('admin');

if (isset($_GET['id'])) {
    $prescription_id = (int)$_GET['id'];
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
}
?>
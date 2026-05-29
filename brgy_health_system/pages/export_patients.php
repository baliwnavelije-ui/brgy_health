<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=patients_export_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add headers
fputcsv($output, [
    'Patient ID', 'Full Name', 'Age', 'Gender', 'Birthdate', 
    'Blood Type', 'Contact', 'Emergency Contact', 'Address', 'Registered Date'
]);

// Get data
$patients = $pdo->query("SELECT * FROM patients ORDER BY id DESC")->fetchAll();

// Add rows
foreach($patients as $p) {
    fputcsv($output, [
        $p['patient_id'],
        $p['firstname'] . ' ' . $p['lastname'],
        $p['age'],
        $p['gender'],
        date('Y-m-d', strtotime($p['birthdate'])),
        $p['blood_type'] ?: 'N/A',
        $p['contact'] ?: 'N/A',
        $p['emergency_contact'] ?: 'N/A',
        $p['address'],
        date('Y-m-d', strtotime($p['created_at']))
    ]);
}

fclose($output);
exit();
?>
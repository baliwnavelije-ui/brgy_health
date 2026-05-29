<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=appointments_export_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, [
    'Appointment No', 'Patient Name', 'Patient ID', 'Date', 'Time', 'Reason', 'Status'
]);

$appointments = $pdo->query("SELECT a.*, p.firstname, p.lastname, p.patient_id 
                             FROM appointments a 
                             JOIN patients p ON a.patient_id = p.id 
                             ORDER BY a.appointment_date DESC")->fetchAll();

foreach($appointments as $a) {
    fputcsv($output, [
        $a['appointment_no'],
        $a['firstname'] . ' ' . $a['lastname'],
        $a['patient_id'],
        date('Y-m-d', strtotime($a['appointment_date'])),
        date('h:i A', strtotime($a['appointment_time'])),
        $a['reason'],
        $a['status']
    ]);
}

fclose($output);
exit();
?>
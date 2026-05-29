<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_appointment'])) {
    // Generate unique appointment number
    $appNo = "A-" . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    $sql = "INSERT INTO appointments (appointment_no, patient_id, appointment_date, appointment_time, reason, status) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $appNo,
        $_POST['patient_id'],
        $_POST['appointment_date'],
        $_POST['appointment_time'],
        $_POST['reason'],
        $_POST['status']
    ]);
    
    header("Location: ../pages/appointments.php?msg=added");
    exit();
}
?>
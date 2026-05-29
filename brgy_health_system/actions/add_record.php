<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_record'])) {
    // Generate unique record number
    $recordNo = "R-" . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    $sql = "INSERT INTO medical_records (record_no, patient_id, consultation_date, symptoms, diagnosis, treatment, prescription, doctor_notes, follow_up_date) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $recordNo,
        $_POST['patient_id'],
        $_POST['consultation_date'],
        $_POST['symptoms'],
        $_POST['diagnosis'],
        $_POST['treatment'],
        $_POST['prescription'],
        $_POST['doctor_notes'],
        $_POST['follow_up_date']
    ]);
    
    header("Location: ../pages/medical_records.php?msg=added");
    exit();
}
?>
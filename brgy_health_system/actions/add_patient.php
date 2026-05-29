<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Generate unique patient ID
    $year = date('Y');
    $lastId = $pdo->query("SELECT MAX(id) as last_id FROM patients")->fetch();
    $nextNum = str_pad(($lastId['last_id'] + 1), 4, '0', STR_PAD_LEFT);
    $patientId = "P-$year$nextNum";
    
    // Calculate age from birthdate
    $birthdate = $_POST['birthdate'];
    $age = date_diff(date_create($birthdate), date_create('today'))->y;
    
    // Insert patient
    $stmt = $pdo->prepare("INSERT INTO patients (patient_id, firstname, lastname, birthdate, age, gender, address, contact, emergency_contact, blood_type) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $patientId, 
        $_POST['firstname'], 
        $_POST['lastname'], 
        $birthdate, 
        $age, 
        $_POST['gender'], 
        $_POST['address'], 
        $_POST['contact'], 
        $_POST['emergency_contact'], 
        $_POST['blood_type']
    ]);
    
    header("Location: ../pages/patients.php?msg=added");
    exit();
}
?>
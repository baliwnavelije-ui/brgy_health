<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $birthdate = $_POST['birthdate'];
    $age = date_diff(date_create($birthdate), date_create('today'))->y;
    
    $stmt = $pdo->prepare("UPDATE patients SET firstname=?, lastname=?, birthdate=?, age=?, gender=?, address=?, contact=?, emergency_contact=?, blood_type=? WHERE id=?");
    $stmt->execute([
        $_POST['firstname'], 
        $_POST['lastname'], 
        $birthdate, 
        $age, 
        $_POST['gender'], 
        $_POST['address'], 
        $_POST['contact'], 
        $_POST['emergency_contact'], 
        $_POST['blood_type'], 
        $_POST['id']
    ]);
    
    header("Location: ../pages/patients.php?msg=updated");
    exit();
}
?>
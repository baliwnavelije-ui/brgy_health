<?php
require_once '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medicine'])) {
    try {
        // Auto-generate medicine code if empty
        $medicine_code = $_POST['medicine_code'] ?? '';
        if(empty($medicine_code)) {
            $medicine_code = 'MED-' . strtoupper(uniqid());
        }
        
        $sql = "INSERT INTO medicines (medicine_code, name, category, quantity, unit, price, expiry_date, supplier, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $medicine_code,
            $_POST['name'],
            $_POST['category'],
            $_POST['quantity'],
            $_POST['unit'],
            $_POST['price'],
            $_POST['expiry_date'],
            $_POST['supplier'],
            $_POST['description']
        ]);
        
        header("Location: ../modules/medicines.php?msg=added");
    } catch(PDOException $e) {
        error_log("Error adding medicine: " . $e->getMessage());
        header("Location: ../modules/medicines.php?msg=error");
    }
    exit();
}
?>
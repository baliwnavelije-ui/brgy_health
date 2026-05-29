<?php
require_once '../config/database.php';
session_start();

if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_medicine'])) {
    try {
        $sql = "UPDATE medicines SET 
                name = ?, 
                category = ?, 
                unit = ?, 
                price = ?, 
                expiry_date = ?, 
                supplier = ?, 
                description = ? 
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['name'],
            $_POST['category'],
            $_POST['unit'],
            $_POST['price'],
            $_POST['expiry_date'],
            $_POST['supplier'],
            $_POST['description'],
            $_POST['id']
        ]);
        
        header("Location: ../modules/medicines.php?msg=updated");
    } catch(PDOException $e) {
        error_log("Error updating medicine: " . $e->getMessage());
        header("Location: ../modules/medicines.php?msg=error");
    }
    exit();
}
?>
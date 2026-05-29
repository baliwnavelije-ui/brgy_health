<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if(isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM medical_records WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    
    header("Location: ../pages/medical_records.php?msg=deleted");
    exit();
} else {
    header("Location: ../pages/medical_records.php");
    exit();
}
?>
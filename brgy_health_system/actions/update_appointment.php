<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if(isset($_GET['id']) && isset($_GET['status'])) {
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$_GET['status'], $_GET['id']]);
    
    header("Location: ../pages/appointments.php?msg=updated");
    exit();
} else {
    header("Location: ../pages/appointments.php");
    exit();
}
?>
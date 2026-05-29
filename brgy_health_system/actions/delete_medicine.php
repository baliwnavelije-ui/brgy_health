<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit(); }

if(isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM medicines WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    header("Location: ../pages/medicines.php?msg=deleted");
    exit();
}
?>
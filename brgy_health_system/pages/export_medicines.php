<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=medicines_export_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, [
    'Medicine Code', 'Medicine Name', 'Category', 'Quantity', 'Unit', 
    'Price', 'Supplier', 'Expiry Date', 'Status'
]);

$medicines = $pdo->query("SELECT * FROM medicines ORDER BY name")->fetchAll();

foreach($medicines as $m) {
    $status = $m['quantity'] < 30 ? 'Critical' : ($m['quantity'] < 50 ? 'Low Stock' : 'In Stock');
    fputcsv($output, [
        $m['medicine_code'],
        $m['name'],
        $m['category'] ?: 'N/A',
        $m['quantity'],
        $m['unit'] ?: 'pc(s)',
        number_format($m['price'], 2),
        $m['supplier'] ?: 'N/A',
        date('Y-m-d', strtotime($m['expiry_date'])),
        $status
    ]);
}

fclose($output);
exit();
?>
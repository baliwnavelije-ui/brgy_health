<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Get all statistics
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$totalMales = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'Male'")->fetchColumn();
$totalFemales = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'Female'")->fetchColumn();
$totalConsultations = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$totalAppointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$completedAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'")->fetchColumn();
$totalMedicines = $pdo->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
$totalStockValue = $pdo->query("SELECT SUM(quantity * price) FROM medicines")->fetchColumn();

$commonIllnesses = $pdo->query("SELECT diagnosis, COUNT(*) as count FROM medical_records GROUP BY diagnosis ORDER BY count DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary Report - Barangay Health Center</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #1a1a2e;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .section {
            margin-bottom: 30px;
        }
        .section-title {
            background: #1a1a2e;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #f5f5f5;
        }
        .stat-box {
            display: inline-block;
            width: 30%;
            margin: 1%;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            text-align: center;
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        .footer {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #999;
        }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏥 Barangay Health Center</h1>
        <p>Patient Record and Management System</p>
        <p>Summary Report</p>
        <p>Generated on: <?php echo date('F d, Y h:i A'); ?></p>
    </div>

    <div class="section">
        <div class="section-title">Executive Summary</div>
        <div style="text-align: center;">
            <div class="stat-box">
                <div class="stat-number"><?php echo $totalPatients; ?></div>
                <div>Total Patients</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $totalConsultations; ?></div>
                <div>Total Consultations</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $totalAppointments; ?></div>
                <div>Total Appointments</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $totalMedicines; ?></div>
                <div>Medicine Types</div>
            </div>
            <div class="stat-box">
                <div class="stat-number">₱<?php echo number_format($totalStockValue, 2); ?></div>
                <div>Inventory Value</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?php echo $completedAppointments; ?></div>
                <div>Completed Appointments</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Patient Demographics</div>
        <table>
            <tr><th>Category</th><th>Count</th><th>Percentage</th></tr>
            <tr><td>Male</td><td><?php echo $totalMales; ?></td><td><?php echo $totalPatients > 0 ? round(($totalMales/$totalPatients)*100, 1) : 0; ?>%</td></tr>
            <tr><td>Female</td><td><?php echo $totalFemales; ?></td><td><?php echo $totalPatients > 0 ? round(($totalFemales/$totalPatients)*100, 1) : 0; ?>%</td></tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Top 5 Common Illnesses</div>
        <table>
            <tr><th>Diagnosis</th><th>Number of Cases</th></tr>
            <?php foreach($commonIllnesses as $i): ?>
            <tr><td><?php echo htmlspecialchars($i['diagnosis']); ?></td><td><?php echo $i['count']; ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="footer">
        <p>This is a system-generated report from Barangay Health Center Patient Record and Management System.</p>
        <p>Generated by: <?php echo $_SESSION['fullname']; ?></p>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer;">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            Close
        </button>
    </div>
</body>
</html>
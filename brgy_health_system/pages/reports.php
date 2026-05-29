<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Get all statistics for dashboard
// Patient Statistics
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$totalMales = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'Male'")->fetchColumn();
$totalFemales = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'Female'")->fetchColumn();
$totalChildren = $pdo->query("SELECT COUNT(*) FROM patients WHERE age < 18")->fetchColumn();
$totalAdults = $pdo->query("SELECT COUNT(*) FROM patients WHERE age BETWEEN 18 AND 59")->fetchColumn();
$totalSeniors = $pdo->query("SELECT COUNT(*) FROM patients WHERE age >= 60")->fetchColumn();

// Medical Statistics
$totalConsultations = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$totalAppointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$completedAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'")->fetchColumn();
$scheduledAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Scheduled'")->fetchColumn();

// Inventory Statistics
$totalMedicines = $pdo->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
$totalStockValue = $pdo->query("SELECT SUM(quantity * price) FROM medicines")->fetchColumn();
$lowStockItems = $pdo->query("SELECT COUNT(*) FROM medicines WHERE quantity < 50")->fetchColumn();
$criticalStock = $pdo->query("SELECT COUNT(*) FROM medicines WHERE quantity < 30")->fetchColumn();
$expiringSoon = $pdo->query("SELECT COUNT(*) FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND expiry_date > CURDATE()")->fetchColumn();

// Common Illnesses
$commonIllnesses = $pdo->query("SELECT diagnosis, COUNT(*) as count FROM medical_records GROUP BY diagnosis ORDER BY count DESC LIMIT 5")->fetchAll();

// Monthly Consultations
$monthlyData = $pdo->query("SELECT DATE_FORMAT(consultation_date, '%M') as month, COUNT(*) as count 
                            FROM medical_records 
                            WHERE YEAR(consultation_date) = YEAR(CURDATE()) 
                            GROUP BY MONTH(consultation_date) 
                            ORDER BY MONTH(consultation_date)")->fetchAll();

// Age Group Distribution
$ageGroups = [
    '0-17' => $pdo->query("SELECT COUNT(*) FROM patients WHERE age BETWEEN 0 AND 17")->fetchColumn(),
    '18-35' => $pdo->query("SELECT COUNT(*) FROM patients WHERE age BETWEEN 18 AND 35")->fetchColumn(),
    '36-59' => $pdo->query("SELECT COUNT(*) FROM patients WHERE age BETWEEN 36 AND 59")->fetchColumn(),
    '60+' => $pdo->query("SELECT COUNT(*) FROM patients WHERE age >= 60")->fetchColumn(),
];

// Top Dispensed Medicines
$topMedicines = $pdo->query("SELECT m.name, SUM(md.quantity_given) as total_given 
                             FROM medicine_distribution md 
                             JOIN medicines m ON md.medicine_id = m.id 
                             GROUP BY md.medicine_id 
                             ORDER BY total_given DESC LIMIT 5")->fetchAll();

// Weekly Appointments
$weeklyData = $pdo->query("SELECT DAYNAME(appointment_date) as day, COUNT(*) as count 
                           FROM appointments 
                           WHERE appointment_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND CURDATE()
                           GROUP BY DAYOFWEEK(appointment_date)")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Barangay Health Center</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; }
        
        .sidebar {
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            z-index: 1000;
        }
        .sidebar .brand { padding: 25px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h3 { color: white; font-size: 1.3rem; }
        .sidebar .brand small { color: rgba(255,255,255,0.6); font-size: 0.75rem; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 14px 25px; display: flex; align-items: center; text-decoration: none; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.1); color: white; padding-left: 30px; }
        .sidebar .nav-link i { width: 28px; margin-right: 12px; }
        
        .main-content { margin-left: 280px; padding: 25px; }
        
        .stat-card {
            border-radius: 15px;
            padding: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s;
            cursor: pointer;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 1.8rem; margin-bottom: 5px; }
        .stat-card p { margin: 0; opacity: 0.9; font-size: 0.85rem; }
        .stat-card i { position: absolute; right: 20px; bottom: 20px; font-size: 2.5rem; opacity: 0.2; }
        
        .bg-primary-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .bg-success-gradient { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .bg-warning-gradient { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .bg-danger-gradient { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .bg-info-gradient { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            background: white;
        }
        
        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 15px 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        .report-section {
            margin-bottom: 30px;
        }
        .report-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
            display: inline-block;
        }
        
        @media (max-width: 768px) {
            .sidebar { margin-left: -280px; }
            .main-content { margin-left: 0; }
        }
        
        @media print {
            .sidebar, .top-bar, .btn, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">
        <h3><i class="fas fa-hospital-user"></i> Brgy. Health</h3>
        <small>Patient Record System</small>
    </div>
    <nav>
        <a href="../dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="patients.php" class="nav-link"><i class="fas fa-users"></i> Patient Management</a>
        <a href="medical_records.php" class="nav-link"><i class="fas fa-notes-medical"></i> Medical Records</a>
        <a href="medicines.php" class="nav-link"><i class="fas fa-capsules"></i> Medicine Inventory</a>
        <a href="appointments.php" class="nav-link"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="reports.php" class="nav-link active"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-chart-line text-primary"></i> Reports & Analytics</h4>
            <p class="text-muted mb-0">Comprehensive health center statistics and reports</p>
        </div>
        <div>
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <span class="ms-2 fw-bold">Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</span>
        </div>
    </div>

    <!-- Executive Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-primary-gradient">
                <h3><?php echo $totalPatients; ?></h3>
                <p>Total Patients Registered</p>
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-success-gradient">
                <h3><?php echo $totalConsultations; ?></h3>
                <p>Total Consultations</p>
                <i class="fas fa-notes-medical"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-warning-gradient">
                <h3><?php echo $totalAppointments; ?></h3>
                <p>Total Appointments</p>
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-info-gradient">
                <h3>₱<?php echo number_format($totalStockValue, 2); ?></h3>
                <p>Total Inventory Value</p>
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>

    <!-- Patient Demographics Section -->
    <div class="report-section">
        <h5 class="report-title"><i class="fas fa-users"></i> Patient Demographics</h5>
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Gender Distribution</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="genderChart" height="200"></canvas>
                        <hr>
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="border-end">
                                    <h4 class="text-primary"><?php echo $totalMales; ?></h4>
                                    <small>Male</small>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-primary" style="width: <?php echo $totalPatients > 0 ? ($totalMales/$totalPatients)*100 : 0; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <h4 class="text-danger"><?php echo $totalFemales; ?></h4>
                                <small>Female</small>
                                <div class="progress mt-2" style="height: 5px;">
                                    <div class="progress-bar bg-danger" style="width: <?php echo $totalPatients > 0 ? ($totalFemales/$totalPatients)*100 : 0; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Age Group Distribution</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="ageChart" height="200"></canvas>
                        <hr>
                        <table class="table table-sm">
                            <?php foreach($ageGroups as $group => $count): ?>
                            <tr>
                                <td><?php echo $group; ?> years</td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-info" style="width: <?php echo $totalPatients > 0 ? ($count/$totalPatients)*100 : 0; ?>%">
                                            <?php echo $count; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end"><?php echo $totalPatients > 0 ? round(($count/$totalPatients)*100, 1) : 0; ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Medical Statistics Section -->
    <div class="report-section">
        <h5 class="report-title"><i class="fas fa-notes-medical"></i> Medical Statistics</h5>
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Common Illnesses / Diagnoses</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="illnessChart" height="200"></canvas>
                        <hr>
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Diagnosis</th><th>Cases</th><th>Percentage</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($commonIllnesses as $i): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($i['diagnosis']); ?></td>
                                    <td><?php echo $i['count']; ?></td>
                                    <td><?php echo $totalConsultations > 0 ? round(($i['count']/$totalConsultations)*100, 1) : 0; ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Monthly Consultations (<?php echo date('Y'); ?>)</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Statistics Section -->
    <div class="report-section">
        <h5 class="report-title"><i class="fas fa-capsules"></i> Inventory Statistics</h5>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-capsules fa-3x text-primary mb-3"></i>
                        <h3><?php echo $totalMedicines; ?></h3>
                        <p>Medicine Types</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h3><?php echo $lowStockItems; ?></h3>
                        <p>Low Stock Items (Below 50)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-calendar-exclamation fa-3x text-danger mb-3"></i>
                        <h3><?php echo $expiringSoon; ?></h3>
                        <p>Expiring Within 90 Days</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Top Dispensed Medicines</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="medicineChart" height="150"></canvas>
                        <hr>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr><th>Medicine</th><th>Total Given</th><th>% of Total</th></tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalGiven = array_sum(array_column($topMedicines, 'total_given'));
                                    foreach($topMedicines as $m): 
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($m['name']); ?></td>
                                        <td><?php echo $m['total_given']; ?></td>
                                        <td><?php echo $totalGiven > 0 ? round(($m['total_given']/$totalGiven)*100, 1) : 0; ?>%</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Appointment Statistics Section -->
    <div class="report-section">
        <h5 class="report-title"><i class="fas fa-calendar-check"></i> Appointment Statistics</h5>
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Appointment Status</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="appointmentChart" height="200"></canvas>
                        <hr>
                        <div class="row text-center">
                            <div class="col-4">
                                <h5 class="text-warning"><?php echo $scheduledAppointments; ?></h5>
                                <small>Scheduled</small>
                            </div>
                            <div class="col-4">
                                <h5 class="text-success"><?php echo $completedAppointments; ?></h5>
                                <small>Completed</small>
                            </div>
                            <div class="col-4">
                                <h5 class="text-danger"><?php echo $totalAppointments - $scheduledAppointments - $completedAppointments; ?></h5>
                                <small>Cancelled</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">Appointments by Day of Week</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="weeklyChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Reports Section -->
    <div class="report-section">
        <h5 class="report-title"><i class="fas fa-download"></i> Export Reports</h5>
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="export_patients.php" class="btn btn-primary w-100">
                            <i class="fas fa-file-excel"></i> Export Patients
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="export_medicines.php" class="btn btn-success w-100">
                            <i class="fas fa-file-excel"></i> Export Medicines
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="export_records.php" class="btn btn-info w-100">
                            <i class="fas fa-file-excel"></i> Export Medical Records
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="export_appointments.php" class="btn btn-warning w-100">
                            <i class="fas fa-file-excel"></i> Export Appointments
                        </a>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <button onclick="window.print()" class="btn btn-secondary w-100">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                    <div class="col-md-6 mb-2">
                        <a href="export_summary.php" class="btn btn-danger w-100">
                            <i class="fas fa-file-pdf"></i> Export Summary Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Gender Chart
    new Chart(document.getElementById('genderChart'), {
        type: 'doughnut',
        data: {
            labels: ['Male (<?php echo $totalMales; ?>)', 'Female (<?php echo $totalFemales; ?>)'],
            datasets: [{
                data: [<?php echo $totalMales; ?>, <?php echo $totalFemales; ?>],
                backgroundColor: ['#667eea', '#f5576c']
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
    
    // Age Group Chart
    new Chart(document.getElementById('ageChart'), {
        type: 'bar',
        data: {
            labels: ['0-17', '18-35', '36-59', '60+'],
            datasets: [{
                label: 'Number of Patients',
                data: [<?php echo $ageGroups['0-17']; ?>, <?php echo $ageGroups['18-35']; ?>, <?php echo $ageGroups['36-59']; ?>, <?php echo $ageGroups['60+']; ?>],
                backgroundColor: '#4facfe'
            }]
        },
        options: { responsive: true }
    });
    
    // Illness Chart
    new Chart(document.getElementById('illnessChart'), {
        type: 'bar',
        data: {
            labels: [<?php foreach($commonIllnesses as $i) echo "'" . addslashes($i['diagnosis']) . "',"; ?>],
            datasets: [{
                label: 'Number of Cases',
                data: [<?php foreach($commonIllnesses as $i) echo $i['count'] . ','; ?>],
                backgroundColor: '#667eea'
            }]
        },
        options: { responsive: true }
    });
    
    // Monthly Chart
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: [<?php foreach($monthlyData as $m) echo "'" . $m['month'] . "',"; ?>],
            datasets: [{
                label: 'Consultations',
                data: [<?php foreach($monthlyData as $m) echo $m['count'] . ','; ?>],
                borderColor: '#11998e',
                backgroundColor: 'rgba(17, 153, 142, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: { responsive: true }
    });
    
    // Medicine Chart
    new Chart(document.getElementById('medicineChart'), {
        type: 'pie',
        data: {
            labels: [<?php foreach($topMedicines as $m) echo "'" . addslashes($m['name']) . "',"; ?>],
            datasets: [{
                data: [<?php foreach($topMedicines as $m) echo $m['total_given'] . ','; ?>],
                backgroundColor: ['#667eea', '#764ba2', '#11998e', '#f093fb', '#4facfe']
            }]
        },
        options: { responsive: true }
    });
    
    // Appointment Status Chart
    new Chart(document.getElementById('appointmentChart'), {
        type: 'doughnut',
        data: {
            labels: ['Scheduled (<?php echo $scheduledAppointments; ?>)', 'Completed (<?php echo $completedAppointments; ?>)', 'Cancelled/Other'],
            datasets: [{
                data: [<?php echo $scheduledAppointments; ?>, <?php echo $completedAppointments; ?>, <?php echo $totalAppointments - $scheduledAppointments - $completedAppointments; ?>],
                backgroundColor: ['#ffc107', '#28a745', '#dc3545']
            }]
        },
        options: { responsive: true }
    });
    
    // Weekly Chart
    new Chart(document.getElementById('weeklyChart'), {
        type: 'bar',
        data: {
            labels: [<?php foreach($weeklyData as $w) echo "'" . $w['day'] . "',"; ?>],
            datasets: [{
                label: 'Number of Appointments',
                data: [<?php foreach($weeklyData as $w) echo $w['count'] . ','; ?>],
                backgroundColor: '#667eea'
            }]
        },
        options: { responsive: true }
    });
</script>
</body>
</html>
<?php
require_once 'config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get Statistics
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$totalMedicines = $pdo->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
$totalAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Scheduled'")->fetchColumn();
$totalRecords = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$lowStock = $pdo->query("SELECT COUNT(*) FROM medicines WHERE quantity < 50")->fetchColumn();
$totalValue = $pdo->query("SELECT SUM(quantity * price) FROM medicines")->fetchColumn();

// Get recent patients
$recentPatients = $pdo->query("SELECT * FROM patients ORDER BY id DESC LIMIT 5")->fetchAll();

// Get low stock medicines
$lowStockMeds = $pdo->query("SELECT * FROM medicines WHERE quantity < 50 ORDER BY quantity ASC LIMIT 5")->fetchAll();

// Get today's appointments
$todayAppointments = $pdo->prepare("SELECT a.*, p.firstname, p.lastname FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE a.appointment_date = CURDATE() AND a.status = 'Scheduled'");
$todayAppointments->execute();
$todayAppointments = $todayAppointments->fetchAll();

// Consultation rate
$consultationRate = $totalPatients > 0 ? round(($totalRecords / $totalPatients) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Barangay Health Center</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
        }
        .stat-card h3 { font-size: 2rem; margin-bottom: 5px; }
        .stat-card p { margin: 0; opacity: 0.9; font-size: 0.85rem; }
        .stat-card i { position: absolute; right: 20px; bottom: 20px; font-size: 3rem; opacity: 0.2; }
        .stat-card:hover i { opacity: 0.4; transform: scale(1.1); }
        
        .bg-primary-gradient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .bg-success-gradient { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .bg-warning-gradient { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .bg-info-gradient { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .bg-danger-gradient { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            background: white;
        }
        .card:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0,0,0,0.12); }
        
        .table thead th { background: #1a1a2e; color: white; padding: 12px; border: none; }
        .table tbody tr:hover { background: #f8f9fa; }
        
        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 15px 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        @media (max-width: 768px) {
            .sidebar { margin-left: -280px; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">
        <h3><i class="fas fa-hospital-user"></i> Brgy. Health</h3>
        <small>Medicine Inventory System</small>
    </div>
    <nav>
        <a href="dashboard.php" class="nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="pages/patients.php" class="nav-link"><i class="fas fa-users"></i> Patient Management</a>
        <a href="pages/medical_records.php" class="nav-link"><i class="fas fa-notes-medical"></i> Medical Records</a>
        <a href="pages/medicines.php" class="nav-link"><i class="fas fa-capsules"></i> Medicine Inventory</a>
        <a href="pages/appointments.php" class="nav-link"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="pages/reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-chalkboard-user text-primary"></i> Dashboard</h4>
            <p class="text-muted mb-0">Welcome to Barangay Health Center Management System</p>
        </div>
        <div class="text-end">
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['fullname']); ?></div>
            <small class="text-muted">Administrator</small>
        </div>
    </div>

    <!-- Statistics Cards - CLICKABLE -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <a href="pages/patients.php" class="stat-card bg-primary-gradient">
                <h3><?php echo $totalPatients; ?></h3>
                <p><i class="fas fa-users me-1"></i> Total Patients</p>
                <i class="fas fa-users"></i>
                <div class="mt-2 small opacity-50"><i class="fas fa-arrow-right"></i> Click to view</div>
            </a>
        </div>
        <div class="col-md-3 mb-3">
            <a href="pages/medicines.php" class="stat-card bg-success-gradient">
                <h3><?php echo $totalMedicines; ?></h3>
                <p><i class="fas fa-capsules me-1"></i> Medicine Types</p>
                <i class="fas fa-capsules"></i>
                <div class="mt-2 small opacity-50"><i class="fas fa-arrow-right"></i> Click to view</div>
            </a>
        </div>
        <div class="col-md-3 mb-3">
            <a href="pages/appointments.php?status_filter=Scheduled" class="stat-card bg-warning-gradient">
                <h3><?php echo $totalAppointments; ?></h3>
                <p><i class="fas fa-calendar-check me-1"></i> Scheduled Appointments</p>
                <i class="fas fa-calendar-check"></i>
                <div class="mt-2 small opacity-50"><i class="fas fa-arrow-right"></i> Click to view</div>
            </a>
        </div>
        <div class="col-md-3 mb-3">
            <a href="pages/medical_records.php" class="stat-card bg-info-gradient">
                <h3><?php echo $totalRecords; ?></h3>
                <p><i class="fas fa-notes-medical me-1"></i> Medical Records</p>
                <i class="fas fa-notes-medical"></i>
                <div class="mt-2 small opacity-50"><i class="fas fa-arrow-right"></i> Click to view</div>
            </a>
        </div>
    </div>

    <!-- Second Row -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <a href="pages/medicines.php" class="stat-card bg-danger-gradient">
                <h3><?php echo $lowStock; ?></h3>
                <p><i class="fas fa-exclamation-triangle me-1"></i> Low Stock Alert</p>
                <i class="fas fa-exclamation-triangle"></i>
                <div class="mt-2 small opacity-50"><i class="fas fa-arrow-right"></i> Click to view</div>
            </a>
        </div>
        <div class="col-md-3 mb-3">
            <a href="pages/appointments.php?date_filter=<?php echo date('Y-m-d'); ?>" class="stat-card" style="background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); color: #333;">
                <h3><?php echo count($todayAppointments); ?></h3>
                <p><i class="fas fa-calendar-day me-1"></i> Today's Appointments</p>
                <i class="fas fa-calendar-day"></i>
                <div class="mt-2 small opacity-50"><i class="fas fa-arrow-right"></i> Click to view</div>
            </a>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);">
                <h3>₱<?php echo number_format($totalValue ?: 0, 0); ?></h3>
                <p><i class="fas fa-chart-line me-1"></i> Inventory Value</p>
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #8e2de2 0%, #4a00e0 100%);">
                <h3><?php echo $consultationRate; ?>%</h3>
                <p><i class="fas fa-percent me-1"></i> Consultation Rate</p>
                <i class="fas fa-percent"></i>
            </div>
        </div>
    </div>

    <!-- Recent Patients Table -->
    <div class="row">
        <div class="col-md-7 mb-4">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0"><i class="fas fa-users text-primary"></i> Recent Patients</h5>
                    <a href="pages/patients.php" class="btn btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr><th>Patient ID</th><th>Name</th><th>Contact</th><th>Blood Type</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php if(count($recentPatients) > 0): ?>
                                    <?php foreach($recentPatients as $patient): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?php echo $patient['patient_id']; ?></span></td>
                                        <td><?php echo htmlspecialchars($patient['firstname'] . ' ' . $patient['lastname']); ?></td>
                                        <td><?php echo $patient['contact'] ?: 'N/A'; ?></td>
                                        <td><?php echo $patient['blood_type'] ?: 'N/A'; ?></td>
                                        <td><a href="pages/view_patient.php?id=<?php echo $patient['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No patients found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert Table -->
        <div class="col-md-5 mb-4">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Alert</h5>
                    <a href="pages/medicines.php" class="btn btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr><th>Medicine</th><th>Quantity</th><th>Unit</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if(count($lowStockMeds) > 0): ?>
                                    <?php foreach($lowStockMeds as $med): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($med['name']); ?></td>
                                        <td><span class="fw-bold text-danger"><?php echo $med['quantity']; ?></span></td>
                                        <td><?php echo $med['unit'] ?: 'pc(s)'; ?></td>
                                        <td><span class="badge bg-danger">Low Stock</span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center py-3 text-success"><i class="fas fa-check-circle"></i> All medicines are well-stocked!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Appointments Section -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0"><i class="fas fa-calendar-day text-primary"></i> Today's Appointments</h5>
                    <a href="pages/appointments.php" class="btn btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr><th>Appointment No.</th><th>Patient Name</th><th>Time</th><th>Reason</th><th>Status</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php if(count($todayAppointments) > 0): ?>
                                    <?php foreach($todayAppointments as $app): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary"><?php echo $app['appointment_no']; ?></span></td>
                                        <td><?php echo htmlspecialchars($app['firstname'] . ' ' . $app['lastname']); ?></td>
                                        <td><?php echo date('h:i A', strtotime($app['appointment_time'])); ?></td>
                                        <td><?php echo htmlspecialchars(substr($app['reason'], 0, 50)); ?></td>
                                        <td><span class="badge bg-warning"><?php echo $app['status']; ?></span></td>
                                        <td><a href="pages/appointments.php?update_status=1&status=Completed&id=<?php echo $app['id']; ?>" class="btn btn-sm btn-success">Complete</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-3 text-muted">No appointments scheduled for today.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
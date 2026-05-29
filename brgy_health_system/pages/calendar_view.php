<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Get appointments for current month
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

$start_date = "$year-$month-01";
$end_date = date('Y-m-t', strtotime($start_date));

$stmt = $pdo->prepare("SELECT a.*, p.firstname, p.lastname 
                       FROM appointments a 
                       JOIN patients p ON a.patient_id = p.id 
                       WHERE a.appointment_date BETWEEN ? AND ? 
                       AND a.status = 'Scheduled'
                       ORDER BY a.appointment_date, a.appointment_time");
$stmt->execute([$start_date, $end_date]);
$appointments = $stmt->fetchAll();

// Group appointments by date
$appointments_by_date = [];
foreach($appointments as $app) {
    $appointments_by_date[$app['appointment_date']][] = $app;
}

// Get days in month
$days_in_month = date('t', strtotime($start_date));
$first_day_of_month = date('w', strtotime($start_date));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar View - Barangay Health Center</title>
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
        
        .calendar-day {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 10px;
            min-height: 100px;
            transition: all 0.3s;
        }
        .calendar-day:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        .calendar-day.today {
            background: #667eea20;
            border: 2px solid #667eea;
        }
        .calendar-day-header {
            font-weight: 600;
            margin-bottom: 8px;
            padding-bottom: 5px;
            border-bottom: 1px solid #dee2e6;
        }
        .appointment-badge {
            background: #667eea;
            color: white;
            border-radius: 5px;
            padding: 2px 6px;
            font-size: 0.7rem;
            margin-bottom: 3px;
            cursor: pointer;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
        <small>Patient Record System</small>
    </div>
    <nav>
        <a href="../dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="patients.php" class="nav-link"><i class="fas fa-users"></i> Patient Management</a>
        <a href="medical_records.php" class="nav-link"><i class="fas fa-notes-medical"></i> Medical Records</a>
        <a href="medicines.php" class="nav-link"><i class="fas fa-capsules"></i> Medicine Inventory</a>
        <a href="appointments.php" class="nav-link"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="calendar_view.php" class="nav-link active"><i class="fas fa-calendar-alt"></i> Calendar View</a>
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-calendar-alt text-primary"></i> Calendar View</h4>
            <p class="text-muted mb-0">Visual appointment schedule</p>
        </div>
        <div>
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <span class="ms-2 fw-bold">Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</span>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <a href="?month=<?php echo $month-1 < 1 ? 12 : $month-1; ?>&year=<?php echo $month-1 < 1 ? $year-1 : $year; ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
                <h5 class="mb-0"><?php echo date('F Y', strtotime("$year-$month-01")); ?></h5>
                <a href="?month=<?php echo $month+1 > 12 ? 1 : $month+1; ?>&year=<?php echo $month+1 > 12 ? $year+1 : $year; ?>" class="btn btn-sm btn-primary">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <?php
                $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                foreach($days as $day):
                ?>
                <div class="col text-center fw-bold py-2"><?php echo $day; ?></div>
                <?php endforeach; ?>
            </div>
            <div class="row">
                <?php
                // Empty cells for days before first day of month
                for($i = 0; $i < $first_day_of_month; $i++):
                ?>
                <div class="col mb-2"></div>
                <?php endfor; ?>
                
                <?php for($day = 1; $day <= $days_in_month; $day++): 
                    $current_date = date('Y-m-d', strtotime("$year-$month-$day"));
                    $is_today = ($current_date == date('Y-m-d'));
                    $day_appointments = isset($appointments_by_date[$current_date]) ? $appointments_by_date[$current_date] : [];
                ?>
                <div class="col mb-2">
                    <div class="calendar-day <?php echo $is_today ? 'today' : ''; ?>">
                        <div class="calendar-day-header">
                            <?php echo $day; ?>
                        </div>
                        <?php foreach($day_appointments as $app): ?>
                            <div class="appointment-badge" title="<?php echo htmlspecialchars($app['firstname'] . ' ' . $app['lastname'] . ' - ' . $app['reason']); ?>">
                                <?php echo date('h:i A', strtotime($app['appointment_time'])); ?> - 
                                <?php echo $app['firstname']; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if(empty($day_appointments)): ?>
                            <div class="text-muted small">No appointments</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>
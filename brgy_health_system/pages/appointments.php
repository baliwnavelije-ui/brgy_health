<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Handle Status Update
if(isset($_GET['update_status']) && isset($_GET['status']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$_GET['status'], $_GET['id']]);
    header("Location: appointments.php?msg=updated");
    exit();
}

// Handle Delete
if(isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: appointments.php?msg=deleted");
    exit();
}

// Search and Filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';

$sql = "SELECT a.*, p.firstname, p.lastname, p.patient_id as patient_no, p.contact 
        FROM appointments a 
        JOIN patients p ON a.patient_id = p.id 
        WHERE 1=1";
$params = [];

if($search) {
    $sql .= " AND (p.firstname LIKE ? OR p.lastname LIKE ? OR a.appointment_no LIKE ? OR a.reason LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if($status_filter) {
    $sql .= " AND a.status = ?";
    $params[] = $status_filter;
}

if($date_filter) {
    $sql .= " AND a.appointment_date = ?";
    $params[] = $date_filter;
}

$sql .= " ORDER BY a.appointment_date ASC, a.appointment_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get all patients for dropdown
$patients = $pdo->query("SELECT id, firstname, lastname, patient_id FROM patients ORDER BY firstname")->fetchAll();

// Get statistics
$totalScheduled = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Scheduled'")->fetchColumn();
$totalCompleted = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Completed'")->fetchColumn();
$totalCancelled = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Cancelled'")->fetchColumn();
$todayAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND status = 'Scheduled'")->fetchColumn();

// Get upcoming appointments (next 7 days)
$upcoming = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND status = 'Scheduled'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Barangay Health Center</title>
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
            transition: transform 0.2s;
            cursor: pointer;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 2rem; margin-bottom: 5px; }
        .stat-card p { margin: 0; opacity: 0.9; }
        .stat-card i { position: absolute; right: 20px; bottom: 20px; font-size: 3rem; opacity: 0.2; }
        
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
        .table thead th {
            background: #1a1a2e;
            color: white;
            padding: 12px;
            border: none;
        }
        .table tbody tr:hover { background: #f8f9fa; }
        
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
        
        .search-bar { max-width: 250px; }
        .search-bar input { border-radius: 10px 0 0 10px; border: 1px solid #e0e0e0; padding: 8px 15px; }
        .search-bar button { border-radius: 0 10px 10px 0; }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-scheduled { background: #ffc107; color: #000; }
        .status-completed { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        .status-no-show { background: #6c757d; color: white; }
        
        .appointment-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
            border-left: 4px solid;
        }
        .appointment-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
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
        <a href="appointments.php" class="nav-link active"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-calendar-check text-primary"></i> Appointments</h4>
            <p class="text-muted mb-0">Schedule and manage patient appointments</p>
        </div>
        <div>
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <span class="ms-2 fw-bold">Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</span>
        </div>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> 
            <?php 
                if($_GET['msg'] == 'added') echo "Appointment scheduled successfully!";
                if($_GET['msg'] == 'updated') echo "Appointment status updated successfully!";
                if($_GET['msg'] == 'deleted') echo "Appointment deleted successfully!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-primary-gradient">
                <h3><?php echo $totalScheduled; ?></h3>
                <p>Scheduled</p>
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-success-gradient">
                <h3><?php echo $totalCompleted; ?></h3>
                <p>Completed</p>
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-danger-gradient">
                <h3><?php echo $totalCancelled; ?></h3>
                <p>Cancelled</p>
                <i class="fas fa-times-circle"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-info-gradient">
                <h3><?php echo $todayAppointments; ?> / <?php echo $upcoming; ?></h3>
                <p>Today / Upcoming (7 days)</p>
                <i class="fas fa-calendar-week"></i>
            </div>
        </div>
    </div>

    <!-- Filters and Add Button -->
    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap py-3">
            <h5 class="mb-0"><i class="fas fa-filter"></i> Filters</h5>
            <div class="d-flex gap-2 flex-wrap">
                <form method="GET" class="d-flex search-bar">
                    <input type="text" name="search" class="form-control" placeholder="Search patient, reason..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <select name="status_filter" class="form-select" style="width: 130px;" onchange="location.href='?status_filter='+this.value+'&search=<?php echo urlencode($search); ?>&date_filter=<?php echo urlencode($date_filter); ?>'">
                    <option value="">All Status</option>
                    <option value="Scheduled" <?php echo $status_filter == 'Scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    <option value="Completed" <?php echo $status_filter == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="Cancelled" <?php echo $status_filter == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <input type="date" name="date_filter" class="form-control" style="width: 150px;" value="<?php echo $date_filter; ?>" onchange="location.href='?date_filter='+this.value+'&status_filter=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>'">
                <?php if($search || $status_filter || $date_filter): ?>
                    <a href="appointments.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAppointmentModal">
                    <i class="fas fa-plus"></i> Schedule Appointment
                </button>
            </div>
        </div>
    </div>

    <!-- Appointments List -->
    <div class="card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-list"></i> Appointment List</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Appt No.</th>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($appointments) > 0): ?>
                            <?php foreach($appointments as $a): 
                                $statusClass = '';
                                switch($a['status']) {
                                    case 'Scheduled': $statusClass = 'status-scheduled'; break;
                                    case 'Completed': $statusClass = 'status-completed'; break;
                                    case 'Cancelled': $statusClass = 'status-cancelled'; break;
                                    default: $statusClass = 'status-no-show';
                                }
                            ?>
                            <tr>
                                <td><span class="badge bg-secondary"><?php echo $a['appointment_no']; ?></span></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($a['firstname'] . ' ' . $a['lastname']); ?></strong><br>
                                    <small class="text-muted">ID: <?php echo $a['patient_no']; ?></small><br>
                                    <small class="text-muted"><i class="fas fa-phone"></i> <?php echo $a['contact'] ?: 'N/A'; ?></small>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($a['appointment_date'])); ?>
                                    <?php if($a['appointment_date'] == date('Y-m-d')): ?>
                                        <span class="badge bg-danger">Today</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('h:i A', strtotime($a['appointment_time'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($a['reason'], 0, 50)); ?></td>
                                <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $a['status']; ?></span></td>
                                <td>
                                    <?php if($a['status'] == 'Scheduled'): ?>
                                        <a href="?update_status=1&status=Completed&id=<?php echo $a['id']; ?>" class="btn btn-sm btn-success mb-1" title="Mark as Completed">
                                            <i class="fas fa-check"></i>
                                        </a>
                                        <a href="?update_status=1&status=Cancelled&id=<?php echo $a['id']; ?>" class="btn btn-sm btn-danger mb-1" title="Cancel Appointment">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="?delete=<?php echo $a['id']; ?>" class="btn btn-sm btn-secondary mb-1" onclick="return confirm('Delete this appointment?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <button class="btn btn-sm btn-info mb-1" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $a['id']; ?>" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                 </td>
                             </tr>
                             
                             <!-- View Details Modal -->
                             <div class="modal fade" id="viewModal<?php echo $a['id']; ?>" tabindex="-1">
                                 <div class="modal-dialog">
                                     <div class="modal-content">
                                         <div class="modal-header bg-info text-white">
                                             <h5 class="modal-title"><i class="fas fa-calendar-alt"></i> Appointment Details</h5>
                                             <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                         </div>
                                         <div class="modal-body">
                                             <table class="table table-borderless">
                                                 <tr><th width="40%">Appointment No:</th><td><?php echo $a['appointment_no']; ?></td></tr>
                                                 <tr><th>Patient:</th><td><?php echo htmlspecialchars($a['firstname'] . ' ' . $a['lastname']); ?></td></tr>
                                                 <tr><th>Patient ID:</th><td><?php echo $a['patient_no']; ?></td></tr>
                                                 <tr><th>Date:</th><td><?php echo date('F d, Y', strtotime($a['appointment_date'])); ?></td></tr>
                                                 <tr><th>Time:</th><td><?php echo date('h:i A', strtotime($a['appointment_time'])); ?></td></tr>
                                                 <tr><th>Reason:</th><td><?php echo nl2br(htmlspecialchars($a['reason'])); ?></td></tr>
                                                 <tr><th>Status:</th><td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $a['status']; ?></span></td></tr>
                                                 <tr><th>Created:</th><td><?php echo date('F d, Y h:i A', strtotime($a['created_at'])); ?></td></tr>
                                             </table>
                                         </div>
                                         <div class="modal-footer">
                                             <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3 d-block"></i>
                                    <p class="text-muted">No appointments found.</p>
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAppointmentModal">
                                        <i class="fas fa-plus"></i> Schedule First Appointment
                                    </button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Appointment Modal -->
<div class="modal fade" id="addAppointmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="../actions/add_appointment.php" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Schedule New Appointment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Select Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select" required>
                            <option value="">-- Select Patient --</option>
                            <?php foreach($patients as $p): ?>
                                <option value="<?php echo $p['id']; ?>">
                                    <?php echo htmlspecialchars($p['firstname'] . ' ' . $p['lastname'] . ' (' . $p['patient_id'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Appointment Date <span class="text-danger">*</span></label>
                        <input type="date" name="appointment_date" class="form-control" id="appointment_date" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Appointment Time <span class="text-danger">*</span></label>
                        <select name="appointment_time" class="form-select" required>
                            <option value="">Select Time</option>
                            <option value="08:00:00">8:00 AM</option>
                            <option value="09:00:00">9:00 AM</option>
                            <option value="10:00:00">10:00 AM</option>
                            <option value="11:00:00">11:00 AM</option>
                            <option value="13:00:00">1:00 PM</option>
                            <option value="14:00:00">2:00 PM</option>
                            <option value="15:00:00">3:00 PM</option>
                            <option value="16:00:00">4:00 PM</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Reason for Appointment <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" required placeholder="Describe the reason for appointment..."></textarea>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Scheduled">Scheduled</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_appointment" class="btn btn-primary">Schedule Appointment</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Set min date to today
    document.getElementById('appointment_date').min = new Date().toISOString().split('T')[0];
    
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 3000);
    
    // If patient_id is passed via GET, auto-open modal
    <?php if(isset($_GET['patient_id'])): ?>
        $(document).ready(function() {
            $('#addAppointmentModal').modal('show');
        });
    <?php endif; ?>
</script>
</body>
</html>
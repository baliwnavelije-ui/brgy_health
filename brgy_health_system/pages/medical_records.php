<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$patient_filter = isset($_GET['patient_filter']) ? $_GET['patient_filter'] : '';

$sql = "SELECT mr.*, p.firstname, p.lastname, p.patient_id as patient_no 
        FROM medical_records mr 
        JOIN patients p ON mr.patient_id = p.id 
        WHERE 1=1";

$params = [];

if($search) {
    $sql .= " AND (mr.diagnosis LIKE ? OR mr.treatment LIKE ? OR mr.record_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if($patient_filter) {
    $sql .= " AND mr.patient_id = ?";
    $params[] = $patient_filter;
}

$sql .= " ORDER BY mr.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Get all patients for dropdown
$patients = $pdo->query("SELECT id, firstname, lastname, patient_id FROM patients ORDER BY firstname")->fetchAll();

// Get statistics
$totalRecords = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$totalPatients = $pdo->query("SELECT COUNT(DISTINCT patient_id) FROM medical_records")->fetchColumn();
$commonDiagnosis = $pdo->query("SELECT diagnosis, COUNT(*) as count FROM medical_records GROUP BY diagnosis ORDER BY count DESC LIMIT 1")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records - Barangay Health Center</title>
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
        .bg-info-gradient { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .bg-warning-gradient { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        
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
        
        .search-bar { max-width: 300px; }
        .search-bar input { border-radius: 10px 0 0 10px; border: 1px solid #e0e0e0; padding: 8px 15px; }
        .search-bar button { border-radius: 0 10px 10px 0; }
        
        .record-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .record-card:hover {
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
        <a href="medical_records.php" class="nav-link active"><i class="fas fa-notes-medical"></i> Medical Records</a>
        <a href="medicines.php" class="nav-link"><i class="fas fa-capsules"></i> Medicine Inventory</a>
        <a href="appointments.php" class="nav-link"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-notes-medical text-primary"></i> Medical Records</h4>
            <p class="text-muted mb-0">Manage patient consultation history, diagnoses, and treatments</p>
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
                if($_GET['msg'] == 'added') echo "Medical record added successfully!";
                if($_GET['msg'] == 'deleted') echo "Medical record deleted successfully!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stat-card bg-primary-gradient">
                <h3><?php echo $totalRecords; ?></h3>
                <p>Total Consultations</p>
                <i class="fas fa-notes-medical"></i>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card bg-success-gradient">
                <h3><?php echo $totalPatients; ?></h3>
                <p>Patients Served</p>
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card bg-warning-gradient">
                <h3><?php echo $commonDiagnosis ? $commonDiagnosis['diagnosis'] : 'N/A'; ?></h3>
                <p>Most Common Diagnosis</p>
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>

    <!-- Add Record Button and Filters -->
    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap py-3">
            <h5 class="mb-0"><i class="fas fa-filter"></i> Filters</h5>
            <div class="d-flex gap-2 flex-wrap">
                <form method="GET" class="d-flex search-bar">
                    <input type="text" name="search" class="form-control" placeholder="Search diagnosis, treatment..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <select name="patient_filter" class="form-select" style="width: 200px;" onchange="location.href='?patient_filter='+this.value">
                    <option value="">All Patients</option>
                    <?php foreach($patients as $p): ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $patient_filter == $p['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($p['firstname'] . ' ' . $p['lastname']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if($search || $patient_filter): ?>
                    <a href="medical_records.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRecordModal">
                    <i class="fas fa-plus"></i> Add New Record
                </button>
            </div>
        </div>
    </div>

    <!-- Medical Records List -->
    <div class="card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-list"></i> Consultation Records</h5>
        </div>
        <div class="card-body">
            <?php if(count($records) > 0): ?>
                <div class="row">
                    <?php foreach($records as $r): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="record-card">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <span class="badge bg-secondary"><?php echo $r['record_no']; ?></span>
                                        <h6 class="mt-2 mb-0">
                                            <i class="fas fa-user-circle text-primary"></i>
                                            <?php echo htmlspecialchars($r['firstname'] . ' ' . $r['lastname']); ?>
                                        </h6>
                                        <small class="text-muted">Patient ID: <?php echo $r['patient_no']; ?></small>
                                    </div>
                                    <div>
                                        <a href="../actions/delete_record.php?id=<?php echo $r['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Delete this medical record?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-calendar-alt text-muted me-2"></i>
                                    <strong>Date:</strong> <?php echo date('F d, Y', strtotime($r['consultation_date'])); ?>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-stethoscope text-muted me-2"></i>
                                    <strong>Diagnosis:</strong>
                                    <p class="mb-0 mt-1 small"><?php echo nl2br(htmlspecialchars($r['diagnosis'])); ?></p>
                                </div>
                                
                                <div class="mb-2">
                                    <i class="fas fa-capsules text-muted me-2"></i>
                                    <strong>Treatment:</strong>
                                    <p class="mb-0 mt-1 small"><?php echo nl2br(htmlspecialchars($r['treatment'])); ?></p>
                                </div>
                                
                                <?php if($r['symptoms']): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-head-side-medical text-muted me-2"></i>
                                        <strong>Symptoms:</strong>
                                        <p class="mb-0 mt-1 small"><?php echo nl2br(htmlspecialchars($r['symptoms'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($r['prescription']): ?>
                                    <div class="mb-2">
                                        <i class="fas fa-prescription text-muted me-2"></i>
                                        <strong>Prescription:</strong>
                                        <p class="mb-0 mt-1 small"><?php echo nl2br(htmlspecialchars($r['prescription'])); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($r['follow_up_date']): ?>
                                    <div class="mt-2">
                                        <i class="fas fa-calendar-check text-muted me-2"></i>
                                        <strong>Follow-up:</strong> <?php echo date('F d, Y', strtotime($r['follow_up_date'])); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($r['doctor_notes']): ?>
                                    <div class="mt-2 pt-2 border-top">
                                        <i class="fas fa-user-md text-muted me-2"></i>
                                        <strong>Doctor's Notes:</strong>
                                        <p class="mb-0 mt-1 small text-muted"><?php echo nl2br(htmlspecialchars($r['doctor_notes'])); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-notes-medical fa-4x text-muted mb-3"></i>
                    <p class="text-muted">No medical records found.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRecordModal">
                        <i class="fas fa-plus"></i> Add First Record
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Record Modal -->
<div class="modal fade" id="addRecordModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="../actions/add_record.php" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add Medical Record</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select" required>
                            <option value="">Select Patient</option>
                            <?php foreach($patients as $p): ?>
                                <option value="<?php echo $p['id']; ?>" <?php echo isset($_GET['patient_id']) && $_GET['patient_id'] == $p['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['firstname'] . ' ' . $p['lastname'] . ' (' . $p['patient_id'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Consultation Date <span class="text-danger">*</span></label>
                        <input type="date" name="consultation_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Symptoms / Complaints</label>
                        <textarea name="symptoms" class="form-control" rows="3" placeholder="Describe patient's symptoms..."></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Diagnosis <span class="text-danger">*</span></label>
                        <textarea name="diagnosis" class="form-control" rows="2" required placeholder="Medical diagnosis..."></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Treatment / Procedure <span class="text-danger">*</span></label>
                        <textarea name="treatment" class="form-control" rows="2" required placeholder="Treatment given..."></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Prescription</label>
                        <textarea name="prescription" class="form-control" rows="2" placeholder="Medicines prescribed..."></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Doctor's Notes</label>
                        <textarea name="doctor_notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Follow-up Date</label>
                        <input type="date" name="follow_up_date" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_record" class="btn btn-primary">Save Record</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 3000);
    
    // If patient_id is passed via GET, auto-open modal
    <?php if(isset($_GET['patient_id'])): ?>
        $(document).ready(function() {
            $('#addRecordModal').modal('show');
        });
    <?php endif; ?>
</script>
</body>
</html>
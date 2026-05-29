<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
if($search) {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE firstname LIKE ? OR lastname LIKE ? OR patient_id LIKE ? OR contact LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
    $patients = $stmt->fetchAll();
} else {
    $patients = $pdo->query("SELECT * FROM patients ORDER BY id DESC")->fetchAll();
}

// DEFINE STATISTICS VARIABLES - ADD THIS BLOCK
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$totalMales = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'Male'")->fetchColumn();
$totalFemales = $pdo->query("SELECT COUNT(*) FROM patients WHERE gender = 'Female'")->fetchColumn();

// Set default values if no data exists
if(!$totalPatients) $totalPatients = 0;
if(!$totalMales) $totalMales = 0;
if(!$totalFemales) $totalFemales = 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management - Barangay Health Center</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; }
        
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            z-index: 1000;
            transition: all 0.3s;
        }
        .sidebar .brand { padding: 25px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .brand h3 { color: white; font-size: 1.3rem; }
        .sidebar .brand small { color: rgba(255,255,255,0.6); font-size: 0.75rem; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 14px 25px; display: flex; align-items: center; text-decoration: none; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.1); color: white; padding-left: 30px; }
        .sidebar .nav-link i { width: 28px; margin-right: 12px; }
        
        /* Main Content */
        .main-content { margin-left: 280px; padding: 25px; }
        
        /* Cards */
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
        
        /* Table */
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
        
        /* Top Bar */
        .top-bar {
            background: white;
            border-radius: 15px;
            padding: 15px 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        /* Search Bar */
        .search-bar {
            max-width: 300px;
        }
        .search-bar input {
            border-radius: 10px 0 0 10px;
            border: 1px solid #e0e0e0;
            padding: 8px 15px;
        }
        .search-bar button {
            border-radius: 0 10px 10px 0;
        }
        
        @media (max-width: 768px) {
            .sidebar { margin-left: -280px; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="brand">
        <h3><i class="fas fa-hospital-user"></i> Brgy. Health</h3>
        <small>Patient Record System</small>
    </div>
    <nav>
        <a href="../dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="patients.php" class="nav-link active"><i class="fas fa-users"></i> Patient Management</a>
        <a href="medical_records.php" class="nav-link"><i class="fas fa-notes-medical"></i> Medical Records</a>
        <a href="medicines.php" class="nav-link"><i class="fas fa-capsules"></i> Medicine Inventory</a>
        <a href="appointments.php" class="nav-link"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Bar -->
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-users text-primary"></i> Patient Management</h4>
            <p class="text-muted mb-0">Manage patient records, medical history, and personal information</p>
        </div>
        <div>
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <span class="ms-2 fw-bold">Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</span>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> 
            <?php 
                if($_GET['msg'] == 'added') echo "Patient added successfully!";
                if($_GET['msg'] == 'updated') echo "Patient updated successfully!";
                if($_GET['msg'] == 'deleted') echo "Patient deleted successfully!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stat-card bg-primary-gradient">
                <h3><?php echo $totalPatients; ?></h3>
                <p>Total Patients</p>
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card bg-success-gradient">
                <h3><?php echo $totalMales; ?></h3>
                <p>Male Patients</p>
                <i class="fas fa-mars"></i>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card bg-info-gradient">
                <h3><?php echo $totalFemales; ?></h3>
                <p>Female Patients</p>
                <i class="fas fa-venus"></i>
            </div>
        </div>
    </div>

    <!-- Patient List Card -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap py-3">
            <h5 class="mb-0"><i class="fas fa-list"></i> Patient List</h5>
            <div class="d-flex gap-2">
                <!-- Search Form -->
                <form method="GET" class="d-flex search-bar">
                    <input type="text" name="search" class="form-control" placeholder="Search patient..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    <?php if($search): ?>
                        <a href="patients.php" class="btn btn-secondary ms-2"><i class="fas fa-times"></i> Clear</a>
                    <?php endif; ?>
                </form>
                <!-- Add Button -->
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                    <i class="fas fa-plus"></i> Add New Patient
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient No.</th>
                            <th>Full Name</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Contact</th>
                            <th>Blood Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($patients) > 0): ?>
                            <?php foreach($patients as $p): ?>
                            <tr>
                                <td><?= $p['id'] ?></td>
                                <td><span class="badge bg-secondary"><?= $p['patient_id'] ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars($p['firstname'] . ' ' . $p['lastname']) ?></strong>
                                </td>
                                <td><?= $p['age'] ?> yrs</td>
                                <td>
                                    <?php if($p['gender'] == 'Male'): ?>
                                        <span class="badge bg-info"><i class="fas fa-mars"></i> Male</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="fas fa-venus"></i> Female</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $p['contact'] ?: 'N/A' ?></td>
                                <td><span class="badge bg-warning"><?= $p['blood_type'] ?: 'N/A' ?></span></td>
                                <td>
                                    <a href="view_patient.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-info" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit_patient.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../actions/delete_patient.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this patient? This will also delete all their medical records!')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-users fa-3x text-muted mb-3 d-block"></i>
                                    <p class="text-muted">No patients found.</p>
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                                        <i class="fas fa-plus"></i> Add Your First Patient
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

<!-- Add Patient Modal -->
<div class="modal fade" id="addPatientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="../actions/add_patient.php" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Patient</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="firstname" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="lastname" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Birthdate <span class="text-danger">*</span></label>
                        <input type="date" name="birthdate" class="form-control" id="birthdate" required onchange="calculateAge()">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Age</label>
                        <input type="text" id="age_display" class="form-control" readonly placeholder="Auto-calculated">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Gender <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select" required>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Blood Type</label>
                        <select name="blood_type" class="form-select">
                            <option value="">Select Blood Type</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Address <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact" class="form-control" placeholder="09123456789">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="form-control" placeholder="09123456789">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Patient</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function calculateAge() {
        var birthdate = document.getElementById('birthdate').value;
        if(birthdate) {
            var today = new Date();
            var birthDate = new Date(birthdate);
            var age = today.getFullYear() - birthDate.getFullYear();
            var m = today.getMonth() - birthDate.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            document.getElementById('age_display').value = age + ' years old';
        }
    }
    
    // Auto-hide alerts after 3 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 3000);
</script>
</body>
</html>
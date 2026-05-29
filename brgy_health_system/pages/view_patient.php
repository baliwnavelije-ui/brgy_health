<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get patient details
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$id]);
$patient = $stmt->fetch();

if(!$patient) {
    header("Location: patients.php");
    exit();
}

// Get medical records
$records = $pdo->prepare("SELECT * FROM medical_records WHERE patient_id = ? ORDER BY consultation_date DESC");
$records->execute([$id]);
$medicalRecords = $records->fetchAll();

// Get appointments
$appointments = $pdo->prepare("SELECT * FROM appointments WHERE patient_id = ? ORDER BY appointment_date DESC");
$appointments->execute([$id]);
$patientAppointments = $appointments->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Patient - Barangay Health Center</title>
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
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 14px 25px; display: flex; align-items: center; text-decoration: none; transition: 0.3s; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.1); color: white; }
        .sidebar .nav-link i { width: 28px; margin-right: 12px; }
        
        .main-content { margin-left: 280px; padding: 25px; }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            background: white;
        }
        
        .info-row {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .info-label {
            font-weight: 600;
            color: #555;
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
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="fas fa-user-circle text-primary"></i> Patient Profile</h4>
        <div>
            <a href="edit_patient.php?id=<?= $patient['id'] ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
            <a href="patients.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row">
        <!-- Personal Information Card -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <i class="fas fa-user-circle fa-5x text-primary"></i>
                        <h4 class="mt-2"><?= htmlspecialchars($patient['firstname'] . ' ' . $patient['lastname']) ?></h4>
                        <span class="badge bg-secondary"><?= $patient['patient_id'] ?></span>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Patient ID:</div>
                        <div><?= $patient['patient_id'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Full Name:</div>
                        <div><?= htmlspecialchars($patient['firstname'] . ' ' . $patient['lastname']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Age:</div>
                        <div><?= $patient['age'] ?> years old</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Gender:</div>
                        <div><?= $patient['gender'] ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Blood Type:</div>
                        <div><?= $patient['blood_type'] ?: 'N/A' ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Birthdate:</div>
                        <div><?= date('F d, Y', strtotime($patient['birthdate'])) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Address:</div>
                        <div><?= htmlspecialchars($patient['address']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Contact:</div>
                        <div><?= $patient['contact'] ?: 'N/A' ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Emergency Contact:</div>
                        <div><?= $patient['emergency_contact'] ?: 'N/A' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Medical Records Card -->
        <div class="col-md-8 mb-4">
            <div class="card">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-notes-medical"></i> Medical Records</h5>
                    <a href="medical_records.php?patient_id=<?= $patient['id'] ?>" class="btn btn-sm btn-light">Add Record</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Diagnosis</th>
                                    <th>Treatment</th>
                                    <th>Prescription</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($medicalRecords) > 0): ?>
                                    <?php foreach($medicalRecords as $record): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($record['consultation_date'])) ?></td>
                                        <td><?= htmlspecialchars($record['diagnosis']) ?></td>
                                        <td><?= htmlspecialchars($record['treatment']) ?></td>
                                        <td><?= htmlspecialchars($record['prescription']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">No medical records found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Appointments Card -->
            <div class="card mt-4">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-calendar-check"></i> Appointment History</h5>
                    <a href="appointments.php?patient_id=<?= $patient['id'] ?>" class="btn btn-sm btn-light">Schedule</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($patientAppointments) > 0): ?>
                                    <?php foreach($patientAppointments as $app): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($app['appointment_date'])) ?></td>
                                        <td><?= date('h:i A', strtotime($app['appointment_time'])) ?></td>
                                        <td><?= htmlspecialchars($app['reason']) ?></td>
                                        <td>
                                            <?php if($app['status'] == 'Scheduled'): ?>
                                                <span class="badge bg-warning">Scheduled</span>
                                            <?php elseif($app['status'] == 'Completed'): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Cancelled</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">No appointments found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
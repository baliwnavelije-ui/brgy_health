<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$id = isset($_GET['id']) ? $_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$id]);
$patient = $stmt->fetch();

if(!$patient) {
    header("Location: patients.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Patient - Barangay Health Center</title>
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
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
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
        <h4><i class="fas fa-edit text-primary"></i> Edit Patient</h4>
        <a href="patients.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="../actions/update_patient.php">
                <input type="hidden" name="id" value="<?= $patient['id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="firstname" class="form-control" value="<?= htmlspecialchars($patient['firstname']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="lastname" class="form-control" value="<?= htmlspecialchars($patient['lastname']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Birthdate <span class="text-danger">*</span></label>
                        <input type="date" name="birthdate" class="form-control" value="<?= $patient['birthdate'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="Male" <?= $patient['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= $patient['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= $patient['gender'] == 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Blood Type</label>
                        <select name="blood_type" class="form-select">
                            <option value="">Select Blood Type</option>
                            <option value="A+" <?= $patient['blood_type'] == 'A+' ? 'selected' : '' ?>>A+</option>
                            <option value="A-" <?= $patient['blood_type'] == 'A-' ? 'selected' : '' ?>>A-</option>
                            <option value="B+" <?= $patient['blood_type'] == 'B+' ? 'selected' : '' ?>>B+</option>
                            <option value="B-" <?= $patient['blood_type'] == 'B-' ? 'selected' : '' ?>>B-</option>
                            <option value="AB+" <?= $patient['blood_type'] == 'AB+' ? 'selected' : '' ?>>AB+</option>
                            <option value="AB-" <?= $patient['blood_type'] == 'AB-' ? 'selected' : '' ?>>AB-</option>
                            <option value="O+" <?= $patient['blood_type'] == 'O+' ? 'selected' : '' ?>>O+</option>
                            <option value="O-" <?= $patient['blood_type'] == 'O-' ? 'selected' : '' ?>>O-</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Address <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="2" required><?= htmlspecialchars($patient['address']) ?></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact" class="form-control" value="<?= $patient['contact'] ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="form-control" value="<?= $patient['emergency_contact'] ?>">
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Patient</button>
                    <a href="patients.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once '../config/database.php';
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Handle Distribution
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['distribute'])) {
    // Check if enough stock
    $check = $pdo->prepare("SELECT quantity FROM medicines WHERE id = ?");
    $check->execute([$_POST['medicine_id']]);
    $currentStock = $check->fetch();
    
    if($currentStock['quantity'] >= $_POST['quantity_given']) {
        // Record distribution
        $stmt = $pdo->prepare("INSERT INTO medicine_distribution (patient_id, medicine_id, quantity_given, date_given, prescribed_by, notes) 
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['patient_id'],
            $_POST['medicine_id'],
            $_POST['quantity_given'],
            $_POST['date_given'],
            $_POST['prescribed_by'],
            $_POST['notes']
        ]);
        
        // Update stock (deduct)
        $update = $pdo->prepare("UPDATE medicines SET quantity = quantity - ? WHERE id = ?");
        $update->execute([$_POST['quantity_given'], $_POST['medicine_id']]);
        
        header("Location: distribute_medicine.php?msg=success");
        exit();
    } else {
        header("Location: distribute_medicine.php?msg=error");
        exit();
    }
}

// Get data for dropdowns
$patients = $pdo->query("SELECT id, firstname, lastname, patient_id FROM patients ORDER BY firstname")->fetchAll();
$medicines = $pdo->query("SELECT id, name, quantity, unit FROM medicines WHERE quantity > 0 ORDER BY name")->fetchAll();
$distributions = $pdo->query("SELECT md.*, p.firstname, p.lastname, m.name as medicine_name 
                              FROM medicine_distribution md 
                              JOIN patients p ON md.patient_id = p.id 
                              JOIN medicines m ON md.medicine_id = m.id 
                              ORDER BY md.date_given DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distribute Medicine - Barangay Health Center</title>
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
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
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
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-hand-holding-medical text-primary"></i> Distribute Medicine</h4>
            <p class="text-muted mb-0">Record medicine distribution to patients</p>
        </div>
        <div>
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <span class="ms-2 fw-bold">Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</span>
        </div>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> Medicine distributed successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif(isset($_GET['msg']) && $_GET['msg'] == 'error'): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> Insufficient stock! Cannot distribute.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Distribution Form -->
        <div class="col-md-5 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-prescription"></i> Distribute Medicine</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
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
                        
                        <div class="mb-3">
                            <label class="form-label">Select Medicine <span class="text-danger">*</span></label>
                            <select name="medicine_id" class="form-select" id="medicine_select" required>
                                <option value="">-- Select Medicine --</option>
                                <?php foreach($medicines as $m): ?>
                                    <option value="<?php echo $m['id']; ?>" data-stock="<?php echo $m['quantity']; ?>" data-unit="<?php echo $m['unit']; ?>">
                                        <?php echo htmlspecialchars($m['name'] . ' - Available: ' . $m['quantity'] . ' ' . $m['unit']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Quantity to Give <span class="text-danger">*</span></label>
                                <input type="number" name="quantity_given" class="form-control" id="quantity" required>
                                <small class="text-muted" id="stock_warning"></small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date Given <span class="text-danger">*</span></label>
                                <input type="date" name="date_given" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Prescribed By</label>
                            <input type="text" name="prescribed_by" class="form-control" placeholder="Doctor's name">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes / Instructions</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Dosage instructions..."></textarea>
                        </div>
                        
                        <button type="submit" name="distribute" class="btn btn-primary w-100">
                            <i class="fas fa-check-circle"></i> Confirm Distribution
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Distribution History -->
        <div class="col-md-7 mb-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Distribution History</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Patient</th>
                                    <th>Medicine</th>
                                    <th>Quantity</th>
                                    <th>Prescribed By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($distributions) > 0): ?>
                                    <?php foreach($distributions as $d): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($d['date_given'])); ?></td>
                                        <td><?php echo htmlspecialchars($d['firstname'] . ' ' . $d['lastname']); ?></td>
                                        <td><?php echo htmlspecialchars($d['medicine_name']); ?></td>
                                        <td><?php echo $d['quantity_given']; ?></td>
                                        <td><?php echo $d['prescribed_by'] ?: 'N/A'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <i class="fas fa-box-open fa-3x text-muted mb-3 d-block"></i>
                                            <p class="text-muted">No distribution records yet.</p>
                                        </td>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Stock validation
    $('#medicine_select').change(function() {
        var stock = $(this).find(':selected').data('stock');
        var unit = $(this).find(':selected').data('unit');
        $('#stock_warning').html('Maximum available: ' + stock + ' ' + unit);
        $('#quantity').attr('max', stock);
    });
    
    $('#quantity').on('input', function() {
        var max = parseInt($(this).attr('max'));
        var val = parseInt($(this).val());
        if(val > max) {
            $(this).val(max);
            $('#stock_warning').addClass('text-danger').html('Cannot exceed available stock!');
        } else {
            $('#stock_warning').removeClass('text-danger');
        }
    });
    
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 3000);
</script>
</body>
</html>
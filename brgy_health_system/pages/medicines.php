<?php
require_once '../config/database.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Initialize $pdo if not set
if (!isset($pdo)) {
    die("Database connection error. Please check config/database.php");
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';

// Build query with error handling
try {
    $sql = "SELECT * FROM medicines WHERE 1=1";
    $params = [];

    if($search) {
        $sql .= " AND (name LIKE ? OR medicine_code LIKE ? OR supplier LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if($category_filter) {
        $sql .= " AND category = ?";
        $params[] = $category_filter;
    }

    $sql .= " ORDER BY 
                CASE 
                    WHEN quantity < 30 THEN 1 
                    WHEN quantity < 50 THEN 2 
                    ELSE 3 
                END, 
                name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $medicines = $stmt->fetchAll();
} catch (PDOException $e) {
    $medicines = [];
    error_log("Error fetching medicines: " . $e->getMessage());
}

// Get statistics with error handling
try {
    $totalMedicines = $pdo->query("SELECT COUNT(*) FROM medicines")->fetchColumn();
    if ($totalMedicines === false) $totalMedicines = 0;
    
    $totalStock = $pdo->query("SELECT COALESCE(SUM(quantity), 0) FROM medicines")->fetchColumn();
    if ($totalStock === false) $totalStock = 0;
    
    $lowStockCount = $pdo->query("SELECT COUNT(*) FROM medicines WHERE quantity < 50")->fetchColumn();
    if ($lowStockCount === false) $lowStockCount = 0;
    
    $criticalStockCount = $pdo->query("SELECT COUNT(*) FROM medicines WHERE quantity < 30")->fetchColumn();
    if ($criticalStockCount === false) $criticalStockCount = 0;
    
    $expiringSoon = $pdo->query("SELECT COUNT(*) FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND expiry_date > CURDATE()")->fetchColumn();
    if ($expiringSoon === false) $expiringSoon = 0;
} catch (PDOException $e) {
    $totalMedicines = $totalStock = $lowStockCount = $criticalStockCount = $expiringSoon = 0;
    error_log("Error fetching statistics: " . $e->getMessage());
}

// Get categories for filter with error handling
try {
    $categories = $pdo->query("SELECT DISTINCT category FROM medicines WHERE category IS NOT NULL AND category != '' ORDER BY category")->fetchAll();
    if ($categories === false) $categories = [];
} catch (PDOException $e) {
    $categories = [];
    error_log("Error fetching categories: " . $e->getMessage());
}

// Handle Stock Update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_stock'])) {
    try {
        $stock_adjust = filter_input(INPUT_POST, 'stock_adjust', FILTER_VALIDATE_INT);
        $med_id = filter_input(INPUT_POST, 'med_id', FILTER_VALIDATE_INT);
        
        if ($stock_adjust !== false && $med_id !== false) {
            $stmt = $pdo->prepare("UPDATE medicines SET quantity = quantity + ? WHERE id = ?");
            $stmt->execute([$stock_adjust, $med_id]);
            header("Location: medicines.php?msg=stock_updated");
            exit();
        }
    } catch (PDOException $e) {
        error_log("Error updating stock: " . $e->getMessage());
        header("Location: medicines.php?msg=error");
        exit();
    }
}

// Handle Delete
if(isset($_GET['delete'])) {
    try {
        $delete_id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
        if ($delete_id !== false) {
            $stmt = $pdo->prepare("DELETE FROM medicines WHERE id = ?");
            $stmt->execute([$delete_id]);
            header("Location: medicines.php?msg=deleted");
            exit();
        }
    } catch (PDOException $e) {
        error_log("Error deleting medicine: " . $e->getMessage());
        header("Location: medicines.php?msg=error");
        exit();
    }
}
// ========== HANDLE ADD MEDICINE ==========
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medicine'])) {
    try {
        $medicine_code = !empty($_POST['medicine_code']) ? $_POST['medicine_code'] : 'MED-' . strtoupper(uniqid());
        $sql = "INSERT INTO medicines (medicine_code, name, category, quantity, unit, price, expiry_date, supplier, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $medicine_code,
            $_POST['name'],
            $_POST['category'],
            $_POST['quantity'],
            $_POST['unit'],
            $_POST['price'],
            $_POST['expiry_date'],
            $_POST['supplier'],
            $_POST['description']
        ]);
        header("Location: medicines.php?msg=added");
        exit();
    } catch(PDOException $e) {
        header("Location: medicines.php?msg=error");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicine Inventory - Barangay Health Center</title>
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
        
        .search-bar { max-width: 300px; }
        .search-bar input { border-radius: 10px 0 0 10px; border: 1px solid #e0e0e0; padding: 8px 15px; }
        .search-bar button { border-radius: 0 10px 10px 0; }
        
        .stock-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        .stock-critical { background: #dc3545; color: white; }
        .stock-low { background: #ffc107; color: #000; }
        .stock-normal { background: #28a745; color: white; }
        
        @media (max-width: 768px) {
            .sidebar { margin-left: -280px; }
            .main-content { margin-left: 0; }
        }
        
        .text-justify { text-align: justify; }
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
        <a href="medicines.php" class="nav-link active"><i class="fas fa-capsules"></i> Medicine Inventory</a>
        <a href="appointments.php" class="nav-link"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i> Reports</a>
        <hr style="margin: 15px 20px; border-color: rgba(255,255,255,0.1);">
        <a href="../actions/logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <div class="top-bar d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="mb-0"><i class="fas fa-capsules text-primary"></i> Medicine Inventory</h4>
            <p class="text-muted mb-0">Manage medicine stocks, track inventory, and monitor expiry dates</p>
        </div>
        <div>
            <i class="fas fa-user-circle fa-2x text-primary"></i>
            <span class="ms-2 fw-bold">Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?>!</span>
        </div>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-<?php echo $_GET['msg'] == 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
            <i class="fas <?php echo $_GET['msg'] == 'error' ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>"></i> 
            <?php 
                if($_GET['msg'] == 'added') echo "Medicine added successfully!";
                elseif($_GET['msg'] == 'updated') echo "Medicine updated successfully!";
                elseif($_GET['msg'] == 'deleted') echo "Medicine deleted successfully!";
                elseif($_GET['msg'] == 'stock_updated') echo "Stock updated successfully!";
                elseif($_GET['msg'] == 'error') echo "An error occurred. Please try again.";
                else echo "Operation successful!";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-primary-gradient">
                <h3><?php echo number_format($totalMedicines); ?></h3>
                <p>Medicine Types</p>
                <i class="fas fa-capsules"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-success-gradient">
                <h3><?php echo number_format($totalStock); ?></h3>
                <p>Total Items in Stock</p>
                <i class="fas fa-boxes"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-warning-gradient">
                <h3><?php echo number_format($lowStockCount); ?></h3>
                <p>Low Stock Items (&lt;50)</p>
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card bg-danger-gradient">
                <h3><?php echo number_format($criticalStockCount); ?></h3>
                <p>Critical Stock (&lt;30)</p>
                <i class="fas fa-bell"></i>
            </div>
        </div>
    </div>

    <!-- Add Medicine Button and Filters -->
    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap py-3">
            <h5 class="mb-0"><i class="fas fa-filter"></i> Filters & Actions</h5>
            <div class="d-flex gap-2 flex-wrap">
                <form method="GET" class="d-flex search-bar" id="searchForm">
                    <input type="text" name="search" class="form-control" placeholder="Search medicine..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                </form>
                <select name="category" class="form-select" style="width: 180px;" id="categoryFilter" onchange="updateFilters()">
                    <option value="">All Categories</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category_filter == $cat['category'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if($search || $category_filter): ?>
                    <a href="medicines.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear Filters</a>
                <?php endif; ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMedicineModal">
                    <i class="fas fa-plus"></i> Add New Medicine
                </button>
                <a href="distribute_medicine.php" class="btn btn-success">
                    <i class="fas fa-hand-holding-medical"></i> Distribute Medicine
                </a>
            </div>
        </div>
    </div>

    <!-- Medicine Inventory Table -->
    <div class="card">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-list"></i> Medicine Inventory List</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Medicine Name</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Unit</th>
                            <th>Price</th>
                            <th>Supplier</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($medicines) > 0): ?>
                            <?php foreach($medicines as $m): 
                                // Determine stock status
                                if($m['quantity'] < 30) {
                                    $statusClass = 'stock-critical';
                                    $statusText = 'CRITICAL';
                                } elseif($m['quantity'] < 50) {
                                    $statusClass = 'stock-low';
                                    $statusText = 'LOW';
                                } else {
                                    $statusClass = 'stock-normal';
                                    $statusText = 'IN STOCK';
                                }
                                
                                // Check expiry
                                $expiryClass = '';
                                $expiryWarning = '';
                                $expiryDate = $m['expiry_date'];
                                if($expiryDate && $expiryDate != '0000-00-00') {
                                    $expiryTimestamp = strtotime($expiryDate);
                                    if($expiryTimestamp !== false) {
                                        $daysUntilExpiry = ($expiryTimestamp - time()) / (60 * 60 * 24);
                                        if($daysUntilExpiry < 0) {
                                            $expiryClass = 'bg-danger text-white';
                                            $expiryWarning = 'EXPIRED';
                                        } elseif($daysUntilExpiry < 90) {
                                            $expiryClass = 'bg-warning text-dark';
                                            $expiryWarning = 'Expiring soon';
                                        }
                                    }
                                }
                            ?>
                            <tr>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($m['medicine_code'] ?? 'N/A'); ?></span></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($m['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($m['description'] ?? ''); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($m['category'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="fw-bold <?php echo $m['quantity'] < 30 ? 'text-danger' : ($m['quantity'] < 50 ? 'text-warning' : 'text-success'); ?>">
                                        <?php echo number_format($m['quantity']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($m['unit'] ?? 'pc(s)'); ?></td>
                                <td>₱<?php echo number_format($m['price'] ?? 0, 2); ?></td>
                                <td><?php echo htmlspecialchars($m['supplier'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if($expiryDate && $expiryDate != '0000-00-00'): ?>
                                        <span class="badge <?php echo $expiryClass; ?> p-2">
                                            <?php echo date('M d, Y', strtotime($expiryDate)); ?>
                                            <?php if($expiryWarning): ?>
                                                <br><small><?php echo $expiryWarning; ?></small>
                                            <?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="stock-badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                <td>
                                    <button class="btn btn-sm btn-info mb-1" data-bs-toggle="modal" data-bs-target="#stockModal<?php echo $m['id']; ?>" title="Update Stock">
                                        <i class="fas fa-boxes"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning mb-1" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $m['id']; ?>" title="Edit Medicine">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?delete=<?php echo $m['id']; ?>" class="btn btn-sm btn-danger mb-1" onclick="return confirm('Are you sure you want to delete this medicine? This action cannot be undone.')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            
                            <!-- Stock Update Modal -->
                            <div class="modal fade" id="stockModal<?php echo $m['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <div class="modal-header bg-info text-white">
                                            <h5 class="modal-title"><i class="fas fa-boxes"></i> Update Stock: <?php echo htmlspecialchars($m['name']); ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="alert alert-info">
                                                <strong>Current Stock:</strong> <?php echo number_format($m['quantity']); ?> <?php echo htmlspecialchars($m['unit'] ?? 'pc(s)'); ?>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Adjust Quantity</label>
                                                <input type="number" name="stock_adjust" class="form-control" placeholder="+ for add, - for remove" required>
                                                <small class="text-muted">Example: +50 to add, -10 to remove</small>
                                            </div>
                                            <input type="hidden" name="med_id" value="<?php echo $m['id']; ?>">
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_stock" class="btn btn-primary">Update Stock</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <!-- Edit Medicine Modal -->
                            <div class="modal fade" id="editModal<?php echo $m['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <form method="POST" action="" class="modal-content">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Medicine: <?php echo htmlspecialchars($m['name']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="id" value="<?php echo $m['id']; ?>">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Medicine Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($m['name']); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Category</label>
                                                    <select name="category" class="form-select">
                                                        <option value="">Select Category</option>
                                                        <option value="Analgesic" <?php echo ($m['category'] ?? '') == 'Analgesic' ? 'selected' : ''; ?>>Analgesic</option>
                                                        <option value="Antibiotic" <?php echo ($m['category'] ?? '') == 'Antibiotic' ? 'selected' : ''; ?>>Antibiotic</option>
                                                        <option value="Antihypertensive" <?php echo ($m['category'] ?? '') == 'Antihypertensive' ? 'selected' : ''; ?>>Antihypertensive</option>
                                                        <option value="Antidiabetic" <?php echo ($m['category'] ?? '') == 'Antidiabetic' ? 'selected' : ''; ?>>Antidiabetic</option>
                                                        <option value="Antihistamine" <?php echo ($m['category'] ?? '') == 'Antihistamine' ? 'selected' : ''; ?>>Antihistamine</option>
                                                        <option value="Vitamin" <?php echo ($m['category'] ?? '') == 'Vitamin' ? 'selected' : ''; ?>>Vitamin</option>
                                                        <option value="Other" <?php echo ($m['category'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">Unit</label>
                                                    <select name="unit" class="form-select">
                                                        <option value="tablet" <?php echo ($m['unit'] ?? '') == 'tablet' ? 'selected' : ''; ?>>Tablet(s)</option>
                                                        <option value="capsule" <?php echo ($m['unit'] ?? '') == 'capsule' ? 'selected' : ''; ?>>Capsule(s)</option>
                                                        <option value="bottle" <?php echo ($m['unit'] ?? '') == 'bottle' ? 'selected' : ''; ?>>Bottle(s)</option>
                                                        <option value="ampule" <?php echo ($m['unit'] ?? '') == 'ampule' ? 'selected' : ''; ?>>Ampule(s)</option>
                                                        <option value="vial" <?php echo ($m['unit'] ?? '') == 'vial' ? 'selected' : ''; ?>>Vial(s)</option>
                                                        <option value="ml" <?php echo ($m['unit'] ?? '') == 'ml' ? 'selected' : ''; ?>>ml</option>
                                                        <option value="mg" <?php echo ($m['unit'] ?? '') == 'mg' ? 'selected' : ''; ?>>mg</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">Price (₱)</label>
                                                    <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $m['price'] ?? 0; ?>">
                                                </div>
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">Expiry Date</label>
                                                    <input type="date" name="expiry_date" class="form-control" value="<?php echo ($m['expiry_date'] && $m['expiry_date'] != '0000-00-00') ? $m['expiry_date'] : ''; ?>">
                                                </div>
                                                <div class="col-md-12 mb-3">
                                                    <label class="form-label">Supplier</label>
                                                    <input type="text" name="supplier" class="form-control" value="<?php echo htmlspecialchars($m['supplier'] ?? ''); ?>">
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <label class="form-label">Description</label>
                                                    <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($m['description'] ?? ''); ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_medicine" class="btn btn-primary">Update Medicine</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <i class="fas fa-capsules fa-4x text-muted mb-3 d-block"></i>
                                    <h5 class="text-muted">No medicines found</h5>
                                    <p class="text-muted">Click the button below to add your first medicine</p>
                                    <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addMedicineModal">
                                        <i class="fas fa-plus"></i> Add New Medicine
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

<!-- Add Medicine Modal -->
<div class="modal fade" id="addMedicineModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Medicine</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Medicine Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Medicine Code</label>
                        <input type="text" name="medicine_code" class="form-control" placeholder="Auto-generated if left empty">
                        <small class="text-muted">Leave empty to auto-generate</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">Select Category</option>
                            <option value="Analgesic">Analgesic (Pain Reliever)</option>
                            <option value="Antibiotic">Antibiotic</option>
                            <option value="Antihypertensive">Antihypertensive (Blood Pressure)</option>
                            <option value="Antidiabetic">Antidiabetic (Diabetes)</option>
                            <option value="Antihistamine">Antihistamine (Allergy)</option>
                            <option value="Vitamin">Vitamin / Supplement</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Initial Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" value="0" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Unit</label>
                        <select name="unit" class="form-select">
                            <option value="tablet">Tablet(s)</option>
                            <option value="capsule">Capsule(s)</option>
                            <option value="bottle">Bottle(s)</option>
                            <option value="ampule">Ampule(s)</option>
                            <option value="vial">Vial(s)</option>
                            <option value="ml">ml</option>
                            <option value="mg">mg</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Price (₱)</label>
                        <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" value="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Supplier</label>
                        <input type="text" name="supplier" class="form-control" placeholder="Supplier name">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Description, dosage, instructions..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_medicine" class="btn btn-primary">Save Medicine</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Auto-hide alerts after 3 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 3000);
    
    // Function to update filters
    function updateFilters() {
        var category = document.getElementById('categoryFilter').value;
        var search = document.querySelector('input[name="search"]').value;
        var url = 'medicines.php?';
        if (category) url += 'category=' + encodeURIComponent(category) + '&';
        if (search) url += 'search=' + encodeURIComponent(search);
        window.location.href = url;
    }
    
    // Prevent form submission if search is empty
    document.getElementById('searchForm')?.addEventListener('submit', function(e) {
        var searchInput = this.querySelector('input[name="search"]');
        if (searchInput.value.trim() === '') {
            e.preventDefault();
            window.location.href = 'medicines.php';
        }
    });
    
    // Add confirmation for delete buttons
    document.querySelectorAll('a[href*="delete="]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this medicine? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });
</script>
</body>
</html>
<?php
session_start();
include('db_connect.php');
include('db_helper.php');
include('auth.php');
checkRole(['Admin', 'Manager']);

// Fetch all logs
$logs = $conn->query("SELECT * FROM transaction_logs ORDER BY log_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Transactions | Inventory MS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f4f7f6; }
        .sidebar { height: 100vh; width: 250px; position: fixed; top: 0; left: 0; background-color: #2c3e50; padding-top: 20px; color: white; z-index: 1000; }
        .sidebar a { padding: 15px 25px; text-decoration: none; font-size: 16px; color: #bdc3c7; display: block; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: #34495e; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        .badge-sale { background-color: #2ecc71; color: white; }
        .badge-purchase { background-color: #3498db; color: white; }
        .badge-expense { background-color: #e74c3c; color: white; }
    </style>
</head>
<body>

<div class="sidebar shadow">
    <div class="px-4 mb-4">
        <h4><i class="bi bi-box-fill text-primary"></i> Inventory</h4>
    </div>
    <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <a href="products.php"><i class="bi bi-box-seam me-2"></i> Products</a>
    <a href="categories.php"><i class="bi bi-tags me-2"></i> Categories</a>
    <a href="customers.php"><i class="bi bi-people me-2"></i> Customers</a>
    <a href="suppliers.php"><i class="bi bi-truck me-2"></i> Suppliers</a>
    <a href="sales.php"><i class="bi bi-cart-check me-2"></i> Sales</a>
    <a href="transactions.php" class="active"><i class="bi bi-list-check me-2"></i> Transactions</a>
    <a href="users.php"><i class="bi bi-person-gear me-2"></i> Users</a>
    <hr class="mx-3 border-secondary">
    <a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
</div>

<div class="main-content">
    <div class="container-fluid text-dark">
        <h2 class="fw-bold mb-4">Transaction Logs</h2>
        
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Product / Entry</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $logs->fetch_assoc()): 
                            $badge_class = 'badge-sale';
                            if ($row['transaction_type'] == 'Purchase') $badge_class = 'badge-purchase';
                            if ($row['transaction_type'] == 'Expense') $badge_class = 'badge-expense';
                        ?>
                        <tr>
                            <td class="ps-4"><?= date('d M, Y H:i', strtotime($row['transaction_date'])) ?></td>
                            <td class="fw-bold"><?= $row['product_name'] ?? 'N/A' ?></td>
                            <td>$<?= number_format($row['amount'], 2) ?></td>
                            <td><?= $row['transaction_type'] ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $badge_class ?> px-3">
                                    <i class="bi <?= $row['transaction_type'] == 'Sale' ? 'bi-graph-up' : ($row['transaction_type'] == 'Purchase' ? 'bi-cart-plus' : 'bi-cash-stack') ?> me-1"></i>
                                    <?= $row['transaction_type'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

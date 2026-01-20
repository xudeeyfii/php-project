<?php
session_start();

// Haddii uusan jirin Session, qofka dib ugu celi Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>


<?php 
include('db_connect.php');
include('db_helper.php');
include('auth.php'); 
// Kaliya Admin, Manager, iyo Staff ayaa arki kara Dashboard-ka
checkRole(['Admin', 'Manager', 'Staff']); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Pro | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --sidebar-width: 250px; }
        body { background: #f4f7f6; overflow-x: hidden; }
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; background: #2c3e50; color: white; padding-top: 20px; overflow-y: auto; }
        .sidebar a { color: #bdc3c7; text-decoration: none; padding: 15px 25px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: #34495e; color: white; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; }
        .stat-card { border: none; border-radius: 10px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        /* Style-ka cusub ee User Info */
        .user-profile { background: #1a252f; padding: 15px; margin-bottom: 20px; border-left: 4px solid #3498db; }
    </style>
</head>
<body>

<div class="sidebar shadow">
    <div class="px-4 mb-2">
        <h4><i class="bi bi-box-fill text-primary"></i> Inventory</h4>
    </div>

    <div class="user-profile mx-2 rounded">
        <div class="d-flex align-items-center">
            <i class="bi bi-person-circle fs-3 me-2 text-primary"></i>
            <div>
                <h6 class="mb-0 text-white small fw-bold"><?= $_SESSION['username'] ?></h6>
                <span class="badge bg-primary style" style="font-size: 10px;"><?= $_SESSION['role'] ?></span>
            </div>
        </div>
    </div>

    <a href="dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <a href="products.php"><i class="bi bi-box-seam me-2"></i> Products</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="categories.php"><i class="bi bi-tags me-2"></i> Categories</a>
    <?php endif; ?>
    
    <a href="customers.php"><i class="bi bi-people me-2"></i> Customers</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="suppliers.php"><i class="bi bi-truck me-2"></i> Suppliers</a>
    <?php endif; ?>
    
    <a href="sales.php"><i class="bi bi-cart-check me-2"></i> Sales</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="transactions.php"><i class="bi bi-list-check me-2"></i> Transactions</a>
    <?php endif; ?>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="users.php"><i class="bi bi-person-gear me-2"></i> Users</a>
    <?php endif; ?>

    <hr class="mx-3 border-secondary">
    <a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
</div>

<div class="main-content text-dark">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>System Overview</h4>
        <div class="d-flex align-items-center">
             <span class="me-3 text-muted small"><i class="bi bi-clock"></i> <?= date('d M, Y') ?></span>
             <a href="sales.php?action=new_sale" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Transaction</a>
        </div>
    </div>

    <div class="row g-3">
        <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
        <div class="col-md-3">
            <div class="card stat-card bg-white p-3 shadow-sm border-start border-primary border-4 text-dark">
                <small class="text-muted fw-bold">TOTAL INVESTMENT (STOCK)</small>
                <?php 
                $investment = $conn->query("SELECT SUM(buying_price * current_stock) FROM products")->fetch_row()[0];
                ?>
                <h4 class="mb-0 text-primary">$<?= number_format($investment, 2) ?></h4>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-md-3">
            <div class="card stat-card bg-white p-3 shadow-sm border-start border-success border-4 text-dark">
                <small class="text-muted fw-bold">TOTAL REVENUE (NET)</small>
                <?php 
                // Revenue is now Profit: (Selling Price - Buying Price) * Quantity
                $revenue_res = $conn->query("SELECT SUM((price - buying_price) * quantity) as net_revenue FROM sales");
                $revenue = $revenue_res->fetch_assoc()['net_revenue'] ?? 0;
                ?>
                <h4 class="mb-0 text-success">$<?= number_format($revenue, 2) ?></h4>
            </div>
        </div>

        <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
        <div class="col-md-3">
            <div class="card stat-card bg-white p-3 shadow-sm border-start border-info border-4 text-dark">
                <small class="text-muted fw-bold">GROSS SALES</small>
                <?php 
                $gross = $conn->query("SELECT SUM(total_amount) FROM sales")->fetch_row()[0] ?? 0;
                ?>
                <h4 class="mb-0 text-info">$<?= number_format($gross, 2) ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-white p-3 shadow-sm border-start border-warning border-4 text-dark">
                <small class="text-muted fw-bold">PROFIT PERCENTAGE</small>
                <?php 
                $costs_res = $conn->query("SELECT SUM(buying_price * quantity) as total_cost FROM sales");
                $total_cost = $costs_res->fetch_assoc()['total_cost'] ?? 0;
                $percentage = ($total_cost > 0) ? ($revenue / $total_cost) * 100 : 0;
                ?>
                <h4 class="mb-0 text-warning"><?= number_format($percentage, 1) ?>%</h4>
            </div>
        </div>
        <?php else: ?>
        <div class="col-md-3">
            <div class="card stat-card bg-white p-3 shadow-sm border-start border-warning border-4 text-dark">
                <small class="text-muted fw-bold">LOW STOCK ITEMS</small>
                <?php 
                $low_stock = $conn->query("SELECT COUNT(*) FROM products WHERE current_stock <= minimum_stock")->fetch_row()[0];
                ?>
                <h4 class="mb-0 text-warning"><?= $low_stock ?> Items</h4>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card stat-card bg-white p-3 shadow-sm border-start border-info border-4 text-dark">
                <small class="text-muted fw-bold">MY SALES TODAY</small>
                <?php 
                $my_id = $_SESSION['user_id'];
                $today = date('Y-m-d');
                // Note: We need to make sure sales table has a user_id or we just show total for now
                // For now, let's show total items sold today
                $today_qty = $conn->query("SELECT SUM(quantity) FROM sales WHERE sale_date = '$today'")->fetch_row()[0] ?? 0;
                ?>
                <h4 class="mb-0 text-info"><?= $today_qty ?> Units</h4>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row mt-4">
        <div class="col-md-8 text-dark">
            <div class="card p-4 shadow-sm h-100">
                <h5>Sales & Purchases Overview</h5>
                <canvas id="salesChart" height="150"></canvas>
            </div>
        </div>
        <div class="col-md-4 text-dark">
            <div class="card p-4 shadow-sm h-100">
                <h5>Stock by Category</h5>
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6 text-dark">
            <div class="card p-4 shadow-sm">
                <h5>Recent Sales Transactions</h5>
                <table class="table table-striped table-hover small">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Net Rev</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sales = $conn->query("SELECT c.customer_name, p.product_name, s.quantity, s.price, s.buying_price 
                                              FROM sales s 
                                              JOIN customers c ON s.customer_id = c.customer_id 
                                              JOIN products p ON s.product_id = p.product_id 
                                              ORDER BY s.sale_id DESC LIMIT 5");
                        while($row = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['customer_name'] ?></td>
                            <td><?= $row['product_name'] ?></td>
                            <td><?= $row['quantity'] ?></td>
                            <td class="fw-bold text-success">$<?= number_format(($row['price'] - $row['buying_price']) * $row['quantity'], 2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-md-6 text-dark">
            <div class="card p-4 shadow-sm">
                <h5>Recent Purchases from Suppliers</h5>
                <table class="table table-striped table-hover small">
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $purchases = $conn->query("SELECT s.supplier_name, p.product_name, pr.quantity, pr.total_amount 
                                                  FROM purchases pr 
                                                  LEFT JOIN suppliers s ON pr.supplier_id = s.supplier_id 
                                                  JOIN products p ON pr.product_id = p.product_id 
                                                  ORDER BY pr.purchase_id DESC LIMIT 5");
                        while($row = $purchases->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['supplier_name'] ?? 'Initial Stock' ?></td>
                            <td><?= $row['product_name'] ?></td>
                            <td><?= $row['quantity'] ?></td>
                            <td class="fw-bold">$<?= number_format($row['total_amount'], 2) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Chart 1: Sales Line Chart
const salesCtx = document.getElementById('salesChart').getContext('2d');
new Chart(salesCtx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Sales Revenue',
            data: [1200, 1900, 3000, 2500, 4000, 3500],
            borderColor: '#2ecc71',
            tension: 0.4,
            fill: true,
            backgroundColor: 'rgba(46, 204, 113, 0.1)'
        }]
    }
});

// Chart 2: Category Pie Chart
const catCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(catCtx, {
    type: 'doughnut',
    data: {
        labels: ['Electronics', 'Food', 'Clothes'],
        datasets: [{
            data: [30, 50, 20],
            backgroundColor: ['#3498db', '#e74c3c', '#f1c40f']
        }]
    }
});
</script>

</body>
</html>
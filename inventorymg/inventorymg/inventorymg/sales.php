<?php
session_start();

// Haddii uusan jirin Session, qofka dib ugu celi Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>


<?php 
// 1. Isku xirka Database-ka
include('db_connect.php');
include('db_helper.php');
include('auth.php');
checkRole(['Admin', 'Manager', 'Staff']);

// 2. In la tirtiro Sale (Delete)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM sales WHERE sale_id = $id");
    $_SESSION['success_msg'] = 'Diiwaangelinta iibka waa la tirtiray.';
    header("Location: sales.php");
    exit();
}

// 3. In la daro Sale cusub (Create)
if (isset($_POST['add_sale'])) {
    $cust_name = !empty($_POST['customer_name']) ? $conn->real_escape_string($_POST['customer_name']) : 'Walking Customer';
    
    // Check if customer exists, if not create them
    $check_cust = $conn->query("SELECT customer_id FROM customers WHERE customer_name = '$cust_name'");
    if ($check_cust->num_rows > 0) {
        $cust_id = $check_cust->fetch_assoc()['customer_id'];
    } else {
        // Create new customer with generic phone (user can edit later)
        $conn->query("INSERT INTO customers (customer_name, phone) VALUES ('$cust_name', '00000000')");
        $cust_id = $conn->insert_id;
    }

    $prod_id = $_POST['product_id'];
    $qty = $_POST['quantity'];
    $price = $_POST['price'];
    $total = $qty * $price; // Xisaabinta Total Amount
    $date = date('Y-m-d');

    // Hubi haddii Stock-ka uu ku filan yahay
    $stock_res = $conn->query("SELECT current_stock, buying_price FROM products WHERE product_id = $prod_id");
    $prod_data = $stock_res->fetch_assoc();
    $current_stock = $prod_data['current_stock'];
    $buying_price = $prod_data['buying_price'];

    if ($qty > $current_stock) {
        echo "<script>alert('Ma heeysatid alaab kugu filan'); window.location='sales.php';</script>";
        exit();
    }

    $sql = "INSERT INTO sales (customer_id, product_id, buying_price, quantity, price, total_amount, sale_date) 
            VALUES ($cust_id, '$prod_id', '$buying_price', '$qty', '$price', '$total', '$date')";
    
    if($conn->query($sql)) {
        // Waxaan dhimaynaa Stock-ka alaabta la iibiyay
        $conn->query("UPDATE products SET current_stock = current_stock - $qty WHERE product_id = $prod_id");
        
        $prod_res = $conn->query("SELECT product_name FROM products WHERE product_id = $prod_id");
        $prod_name = $prod_res->fetch_assoc()['product_name'];
        logTransaction($prod_name, $total, 'Sale');
        $_SESSION['success_msg'] = 'Diiwaangelinta iibka si guul leh ayaa loo dhamaystiray.';
        header("Location: sales.php");
        exit();
    }
}

// 4. In la beddelo Sale (Update logic)
if (isset($_POST['update_sale_action'])) {
    $id = $_POST['sale_id'];
    $cust_name = !empty($_POST['customer_name']) ? $conn->real_escape_string($_POST['customer_name']) : 'Walking Customer';
    
    // Check if customer exists, if not create them
    $check_cust = $conn->query("SELECT customer_id FROM customers WHERE customer_name = '$cust_name'");
    if ($check_cust->num_rows > 0) {
        $cust_id = $check_cust->fetch_assoc()['customer_id'];
    } else {
        $conn->query("INSERT INTO customers (customer_name, phone) VALUES ('$cust_name', '00000000')");
        $cust_id = $conn->insert_id;
    }

    $prod_id = $_POST['product_id'];
    $qty = $_POST['quantity'];
    $price = $_POST['price'];
    $total = $qty * $price;

    $sql = "UPDATE sales SET 
            customer_id='$cust_id', product_id='$prod_id', 
            quantity='$qty', price='$price', total_amount='$total' 
            WHERE sale_id=$id";
    $conn->query($sql);
    header("Location: sales.php");
}

// 5. Soo akhrinta xogta Sale-ka la edit-gareynayo
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $id = $_GET['edit_id'];
    $res = $conn->query("SELECT s.*, c.customer_name FROM sales s LEFT JOIN customers c ON s.customer_id = c.customer_id WHERE s.sale_id = $id");
    $edit_data = $res->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Management | Inventory MS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: #f4f7f6; }
        .sidebar { height: 100vh; width: 250px; position: fixed; top: 0; left: 0; background-color: #2c3e50; padding-top: 20px; color: white; z-index: 1000; overflow-y: auto; }
        .sidebar a { padding: 15px 25px; text-decoration: none; font-size: 16px; color: #bdc3c7; display: block; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background-color: #34495e; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        .card { border: none; border-radius: 10px; }
    </style>
</head>
<body>
<div class="sidebar shadow">
    <div class="px-4 mb-4">
        <h4><i class="bi bi-box-fill text-primary"></i> Inventory</h4>
    </div>
    <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <a href="products.php"><i class="bi bi-box-seam me-2"></i> Products</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="categories.php"><i class="bi bi-tags me-2"></i> Categories</a>
    <?php endif; ?>
    
    <a href="customers.php"><i class="bi bi-people me-2"></i> Customers</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="suppliers.php"><i class="bi bi-truck me-2"></i> Suppliers</a>
    <?php endif; ?>
    
    <a href="sales.php" class="active"><i class="bi bi-cart-check me-2"></i> Sales</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="transactions.php"><i class="bi bi-list-check me-2"></i> Transactions</a>
    <?php endif; ?>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="users.php"><i class="bi bi-person-gear me-2"></i> Users</a>
    <?php endif; ?>

    <hr class="mx-3 border-secondary">
    <a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
</div>

<div class="main-content">
    <div class="container-fluid text-dark">
        
        <?php if($edit_data): ?>
        <div class="card shadow mb-4 border-start border-info border-4">
            <div class="card-header bg-white fw-bold text-info">Edit Transaction #<?= $edit_data['sale_id'] ?></div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="sale_id" value="<?= $edit_data['sale_id'] ?>">
                    <div class="col-md-3">
                        <label class="small fw-bold">Customer Name</label>
                        <input type="text" name="customer_name" class="form-control" list="customerList" value="<?= $edit_data['customer_name'] ?? 'Walking Customer' ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Product</label>
                        <select name="product_id" class="form-select">
                            <?php 
                            $p = $conn->query("SELECT * FROM products");
                            while($pr = $p->fetch_assoc()) echo "<option value='".$pr['product_id']."' ".($pr['product_id']==$edit_data['product_id']?'selected':'').">".$pr['product_name']."</option>";
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Qty</label>
                        <input type="number" name="quantity" class="form-control" value="<?= $edit_data['quantity'] ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Price</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="<?= $edit_data['price'] ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" name="update_sale_action" class="btn btn-info text-white w-100">Update</button>
                        <a href="sales.php" class="btn btn-secondary">X</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Sales Transactions</h2>
            <button class="btn btn-success px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSaleModal">
                <i class="bi bi-cart-plus"></i> Process New Sale
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small fw-bold">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Revenue</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $res = $conn->query("SELECT s.*, c.customer_name, p.product_name 
                                            FROM sales s
                                            LEFT JOIN customers c ON s.customer_id = c.customer_id
                                            JOIN products p ON s.product_id = p.product_id
                                            ORDER BY s.sale_id DESC");
                        while($row = $res->fetch_assoc()): 
                        ?>
                        <tr>
                            <td class="ps-4 text-muted">#<?= $row['sale_id'] ?></td>
                            <td><?= date('d M, Y', strtotime($row['sale_date'])) ?></td>
                            <td class="fw-bold"><?= $row['customer_name'] ?? 'Walking Customer' ?></td>
                            <td><?= $row['product_name'] ?></td>
                            <td><?= $row['quantity'] ?></td>
                            <td>$<?= number_format($row['price'], 2) ?></td>
                            <td class="text-primary fw-bold">$<?= number_format(($row['price'] - $row['buying_price']) * $row['quantity'], 2) ?></td>
                            <td class="text-end pe-4">
                                <a href="sales.php?edit_id=<?= $row['sale_id'] ?>" class="btn btn-sm btn-light border text-primary"><i class="bi bi-pencil"></i></a>
                                <a href="javascript:void(0)" 
                                   class="btn btn-sm btn-light border text-danger" 
                                   onclick="confirmDelete(<?= $row['sale_id'] ?>)">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addSaleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">New Sale Transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-dark">
                <div class="mb-3">
                    <label class="form-label fw-bold">Customer Name (Type to add/find)</label>
                    <input type="text" name="customer_name" class="form-control" list="customerList" placeholder="e.g. Ali Ahmed" required>
                    <datalist id="customerList">
                        <?php 
                        $customers = $conn->query("SELECT customer_name FROM customers");
                        while($c = $customers->fetch_assoc()) echo "<option value='".$c['customer_name']."'>";
                        ?>
                    </datalist>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Select Product</label>
                    <select name="product_id" id="productSelect" class="form-select" required onchange="calculateProfit()">
                        <option value="">-- Choose Product --</option>
                        <?php 
                        $products = $conn->query("SELECT * FROM products WHERE status = 'Active'");
                        while($p = $products->fetch_assoc()): ?>
                            <option value="<?= $p['product_id'] ?>" data-buying="<?= $p['buying_price'] ?>">
                                <?= $p['product_name'] ?> (Stock: <?= $p['current_stock'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Selling Price ($)</label>
                        <input type="number" step="0.01" name="price" id="sellingPrice" class="form-control" required oninput="calculateProfit()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Quantity</label>
                        <input type="number" name="quantity" id="saleQty" class="form-control" min="1" required oninput="calculateProfit()">
                    </div>
                </div>
                <div id="profitCalc" class="alert alert-secondary py-2 small mb-0 d-none">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Total Cost:</span>
                        <span id="totalCost" class="fw-bold text-dark">$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Potential Profit/Loss:</span>
                        <span id="pnlValue" class="fw-bold">$0.00</span>
                    </div>
                </div>
                <div class="mt-2 p-3 bg-light rounded text-center">
                    <h5 class="mb-0 text-muted">Total Revenue: <span id="live_total" class="text-primary fw-bold">$0.00</span></h5>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="submit" name="add_sale" class="btn btn-success px-4">Complete Sale</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Total Calculation
    const qtyInput = document.getElementById('saleQty');
    const priceInput = document.getElementById('sellingPrice');
    const totalDisplay = document.getElementById('live_total');

    function calculateTotal() {
        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        const total = qty * price;
        totalDisplay.innerText = '$' + total.toFixed(2);
    }

    qtyInput.addEventListener('input', calculateTotal);
    priceInput.addEventListener('input', calculateTotal);

    function calculateProfit() {
        const productSelect = document.getElementById('productSelect');
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            document.getElementById('profitCalc').classList.add('d-none');
            return;
        }
        
        const buyingPrice = parseFloat(selectedOption.getAttribute('data-buying')) || 0;
        const sellingPrice = parseFloat(document.getElementById('sellingPrice').value) || 0;
        const qty = parseInt(document.getElementById('saleQty').value) || 0;
        
        if (sellingPrice > 0 && qty > 0) {
            const totalSelling = sellingPrice * qty;
            const totalBuying = buyingPrice * qty;
            const profit = totalSelling - totalBuying;
            
            document.getElementById('profitCalc').classList.remove('d-none');
            document.getElementById('totalCost').innerText = '$' + totalBuying.toFixed(2);
            
            const pnlSpan = document.getElementById('pnlValue');
            pnlSpan.innerText = '$' + Math.abs(profit).toFixed(2);
            
            if (profit >= 0) {
                pnlSpan.className = 'fw-bold text-success';
                pnlSpan.innerText += ' (Profit)';
            } else {
                pnlSpan.className = 'fw-bold text-danger';
                pnlSpan.innerText += ' (Loss)';
            }
        } else {
            document.getElementById('profitCalc').classList.add('d-none');
        }
    }

    function confirmDelete(id) {
        Swal.fire({
            title: 'Ma hubtaa?',
            text: "Xogtan iibka ah waa la tirtiri doonaa!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Haa, tirtir!',
            cancelButtonText: 'Iska daa'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'sales.php?delete=' + id;
            }
        })
    }

    <?php if (isset($_SESSION['success_msg'])): ?>
    Swal.fire({
        title: 'Guul!',
        text: '<?= $_SESSION['success_msg'] ?>',
        icon: 'success'
    });
    <?php unset($_SESSION['success_msg']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_msg'])): ?>
    Swal.fire({
        title: 'Khalad!',
        text: '<?= $_SESSION['error_msg'] ?>',
        icon: 'error'
    });
    <?php unset($_SESSION['error_msg']); ?>
    <?php endif; ?>

    // Auto-open modal if coming from dashboard
    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'new_sale') {
            const addSaleModal = new bootstrap.Modal(document.getElementById('addSaleModal'));
            addSaleModal.show();
        }
    });
</script>
</body>
</html>
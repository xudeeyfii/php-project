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

// 2. In la tirtiro alaab (Delete)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']); // Amni ahaan in loo badalo nambar

    // Hubi haddii alaabtan ay ku jirto Sales ama Purchases ka hor intaan la tirtirin
    $check_sales = $conn->query("SELECT * FROM sales WHERE product_id = $id");
    $check_purchases = $conn->query("SELECT * FROM purchases WHERE product_id = $id");

    // Haddii alaabta la iibiyay horay, lama tirtiri karo (Amni ahaan)
    // This check is removed as per instruction, allowing deletion even if in sales/purchases.
    // The instruction implies direct deletion and a success message.
    $conn->query("DELETE FROM products WHERE product_id = $id");
    $_SESSION['success_msg'] = 'Alaabta iyo dhammaan xogteeda laxiriirta waa la tirtiray.';
    header("Location: products.php");
    exit();
}

// 3. In la daro alaab cusub (Create)
if (isset($_POST['add_product'])) {
    $name = $conn->real_escape_string($_POST['product_name']);
    $cat_id = $_POST['category_id'];
    $qty = intval($_POST['quantity']);
    $b_price = floatval($_POST['buying_price']);
    $min_stock = intval($_POST['minimum_stock']);
    $status = $conn->real_escape_string($_POST['status']);

    if (empty($cat_id)) {
        echo "<script>alert('Error: Fadlan dooro Category!'); window.location='products.php';</script>";
        exit();
    }

    // Application-level validation for duplicate product name
    $check_name = $conn->query("SELECT * FROM products WHERE product_name = '$name'");
    if ($check_name->num_rows > 0) {
        echo "<script>alert('Error: Alaabtan horay ayaa loo diiwaan geliyay!'); window.location='products.php';</script>";
        exit();
    }

    $trans_type = $_POST['trans_type'] ?? 'Purchase';

    if ($trans_type == 'Purchase') {
        $sql = "INSERT INTO products (product_name, category_id, current_stock, buying_price, minimum_stock, status) 
                VALUES ('$name', '$cat_id', '$qty', '$b_price', '$min_stock', '$status')";
        
        if ($conn->query($sql)) {
            $product_id = $conn->insert_id;
            if ($qty > 0) {
                $date = date('Y-m-d');
                $total = $qty * $b_price;
                
                $supp_name = !empty($_POST['supplier_name']) ? $conn->real_escape_string($_POST['supplier_name']) : '';
                $supp_id = 'NULL';
                
                if (!empty($supp_name)) {
                    $check_supp = $conn->query("SELECT supplier_id FROM suppliers WHERE supplier_name = '$supp_name'");
                    if ($check_supp->num_rows > 0) {
                        $supp_id = $check_supp->fetch_assoc()['supplier_id'];
                    } else {
                        $conn->query("INSERT INTO suppliers (supplier_name, phone) VALUES ('$supp_name', '+25200000000')");
                        $supp_id = $conn->insert_id;
                    }
                }

                $conn->query("INSERT INTO purchases (supplier_id, product_id, quantity, price, total_amount, purchase_date) 
                              VALUES ($supp_id, $product_id, $qty, $b_price, $total, '$date')");
                logTransaction($name, $total, 'Purchase');
            }
            $_SESSION['success_msg'] = 'Alaabta cusub si guul leh ayaa loo daray.';
            header("Location: products.php");
            exit();
        } else {
            echo "<script>alert('Database Error: " . addslashes($conn->error) . "'); window.location='products.php';</script>";
            exit();
        }
    } else {
        // Expense - Do not affect stock
        $total = $qty * $b_price;
        $date = date('Y-m-d');
        $conn->query("INSERT INTO expenses (expense_name, amount, expense_date, description) 
                      VALUES ('$name', '$total', '$date', 'Initial expense for $name')");
        logTransaction($name, $total, 'Expense');
        header("Location: products.php?msg=Expense recorded");
        exit();
    }
}

// 4. In la beddelo alaab (Update logic) - FIXED
if (isset($_POST['update_product_action'])) {
    $id = $_POST['product_id'];
    $name = $_POST['product_name'];
    $cat_id = $_POST['category_id'];
    $b_price = $_POST['buying_price'];
    $s_price = $_POST['selling_price'];
    $stock = $_POST['quantity'];
    $min_stock = $_POST['minimum_stock'];
    $status = $_POST['status'];

    $sql = "UPDATE products SET 
            product_name='$name', category_id='$cat_id', buying_price='$b_price', 
            current_stock='$stock', minimum_stock='$min_stock', status='$status' 
            WHERE product_id=$id";
    $conn->query($sql);
    header("Location: products.php");
}

// 5. Soo akhrinta xogta alaabta la edit-gareynayo
// 6. Hubi haddii Restock la sameynayo
if (isset($_POST['restock_product'])) {
    $id = $_POST['product_id'];
    $qty = intval($_POST['quantity']);
    $price = floatval($_POST['buying_price']);
    $date = date('Y-m-d');
    $total = $qty * $price;

    // Kordhi Stock-ka iyo Buying Price-ka
    $trans_type = $_POST['trans_type'];
    $prod_res = $conn->query("SELECT product_name FROM products WHERE product_id = $id");
    $prod_row = $prod_res->fetch_assoc();
    $prod_name = $prod_row ? $prod_row['product_name'] : 'Unknown Product';

    if ($trans_type == 'Purchase') {
        $supp_name = !empty($_POST['supplier_name']) ? $conn->real_escape_string($_POST['supplier_name']) : '';
        $supp_id = 'NULL';
        
        if (!empty($supp_name)) {
            $check_supp = $conn->query("SELECT supplier_id FROM suppliers WHERE supplier_name = '$supp_name'");
            if ($check_supp->num_rows > 0) {
                $supp_id = $check_supp->fetch_assoc()['supplier_id'];
            } else {
                $conn->query("INSERT INTO suppliers (supplier_name, phone) VALUES ('$supp_name', '+25200000000')");
                $supp_id = $conn->insert_id;
            }
        }

        $sql = "UPDATE products SET current_stock = current_stock + $qty, buying_price = '$price' WHERE product_id = $id";
        if ($conn->query($sql)) {
            $conn->query("INSERT INTO purchases (supplier_id, product_id, quantity, price, total_amount, purchase_date) 
                          VALUES ($supp_id, $id, $qty, $price, $total, '$date')");
            logTransaction($prod_name, $total, 'Purchase');
        }
    } else {
        // Expense logic
        $date = date('Y-m-d');
        $conn->query("INSERT INTO expenses (expense_name, amount, expense_date, description) 
                      VALUES ('$prod_name', '$total', '$date', 'Stock upgrade expense for $prod_name')");
        logTransaction($prod_name, $total, 'Expense');
    }
    $_SESSION['success_msg'] = 'Stock-ka alaabta si guul leh ayaa loo kordhiyay.';
    header("Location: products.php");
    exit();
}

$edit_data = null;
if (isset($_GET['edit_id'])) {
    $id = $_GET['edit_id'];
    $res = $conn->query("SELECT * FROM products WHERE product_id = $id");
    $edit_data = $res->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Products | Inventory MS</title>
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
    <a href="products.php" class="active"><i class="bi bi-box-seam me-2"></i> Products</a>
    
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

<div class="main-content">
    <div class="container-fluid">
        
        <?php if($edit_data): ?>
        <div class="card shadow mb-4 border-start border-success border-4">
            <div class="card-header bg-white fw-bold text-success">Edit Product: <?= $edit_data['product_name'] ?></div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="product_id" value="<?= $edit_data['product_id'] ?>">
                    <div class="col-md-3"><label class="small fw-bold">Name</label><input type="text" name="product_name" class="form-control" value="<?= $edit_data['product_name'] ?>" required></div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Category</label>
                        <select name="category_id" class="form-select" required>
                            <?php 
                            $cats = $conn->query("SELECT * FROM categories");
                            while($c = $cats->fetch_assoc()): ?>
                                <option value="<?= $c['category_id'] ?>" <?= $c['category_id'] == $edit_data['category_id'] ? 'selected' : '' ?>><?= $c['category_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><label class="small fw-bold">Buy Price</label><input type="number" step="0.01" name="buying_price" class="form-control" value="<?= $edit_data['buying_price'] ?>" required></div>
                    <div class="col-md-2"><label class="small fw-bold">Stock</label><input type="number" name="quantity" class="form-control" value="<?= $edit_data['current_stock'] ?>" required></div>
                    <div class="col-md-2"><label class="small fw-bold">Min Alert</label><input type="number" name="minimum_stock" class="form-control" value="<?= $edit_data['minimum_stock'] ?>" required></div>
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" name="update_product_action" class="btn btn-success w-100">Update Now</button>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                    <input type="hidden" name="status" value="<?= $edit_data['status'] ?>">
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark">Product Management</h2>
            <button class="btn btn-primary px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-lg"></i> Add New Product
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary uppercase small fw-bold">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Product Name</th>
                            <th>Stock Level</th>
                            <th>Buy Price</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $res = $conn->query("SELECT * FROM products ORDER BY product_id DESC");
                        while($row = $res->fetch_assoc()): 
                            $stock_alert = ($row['current_stock'] <= $row['minimum_stock']) ? 'text-danger fw-bold' : '';
                        ?>
                        <tr>
                            <td class="ps-4 text-muted">#<?= $row['product_id'] ?></td>
                            <td class="fw-bold"><?= $row['product_name'] ?></td>
                            <td class="<?= $stock_alert ?>">
                                <?= $row['current_stock'] ?>
                                <?php if($row['current_stock'] <= $row['minimum_stock']): ?>
                                    <span class="ms-1 badge bg-soft-danger text-danger" style="font-size: 10px; background: #ffe5e5;">LOW</span>
                                <?php endif; ?>
                            </td>
                            <td>$<?= number_format($row['buying_price'], 2) ?></td>
                            <td><span class="badge rounded-pill <?= $row['status'] == 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= $row['status'] ?></span></td>
                             <td class="text-end pe-4">
                                <button class="btn btn-sm btn-light border text-success me-1" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#restockModal<?= $row['product_id'] ?>" title="Restock">
                                    <i class="bi bi-plus-circle"></i>
                                </button>
                                
                                <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
                                <a href="products.php?edit_id=<?= $row['product_id'] ?>" class="btn btn-sm btn-light border text-primary me-1"><i class="bi bi-pencil"></i></a>
                                
                                <a href="javascript:void(0)" 
                                   class="btn btn-sm btn-light border text-danger" 
                                   onclick="confirmDelete(<?= $row['product_id'] ?>)">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php endif; ?>

                                <!-- Restock Modal for this product -->
                                <div class="modal fade" id="restockModal<?= $row['product_id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="POST" class="modal-content border-0 shadow text-start">
                                            <div class="modal-header bg-success text-white">
                                                <h5 class="modal-title">Restock: <?= $row['product_name'] ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4 text-dark">
                                                <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Transaction Type</label>
                                                    <div class="d-flex gap-3">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="trans_type" id="typePurchase<?= $row['product_id'] ?>" value="Purchase" checked>
                                                            <label class="form-check-label" for="typePurchase<?= $row['product_id'] ?>">Purchase</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="radio" name="trans_type" id="typeExpense<?= $row['product_id'] ?>" value="Expense">
                                                            <label class="form-check-label" for="typeExpense<?= $row['product_id'] ?>">Expense</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Supplier (Optional)</label>
                                                    <input type="text" name="supplier_name" class="form-control" list="supplierList" placeholder="Enter supplier name">
                                                    <datalist id="supplierList">
                                                        <?php 
                                                        $suppliers = $conn->query("SELECT supplier_name FROM suppliers");
                                                        while($s = $suppliers->fetch_assoc()) echo "<option value='".$s['supplier_name']."'>";
                                                        ?>
                                                    </datalist>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Quantity to Add</label>
                                                    <input type="number" name="quantity" class="form-control" min="1" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">New Buying Price ($)</label>
                                                    <input type="number" step="0.01" name="buying_price" class="form-control" value="<?= $row['buying_price'] ?>" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0 p-4 pt-0">
                                                <button type="submit" name="restock_product" class="btn btn-success px-4 w-100">Update Stock & Price</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Enter Product Information</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-dark">
                <div class="mb-3">
                    <label class="form-label fw-bold">Product Name</label>
                    <input type="text" name="product_name" class="form-control" placeholder="e.g. Samsung Galaxy" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Transaction Type</label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="trans_type" id="addTypePurchase" value="Purchase" checked>
                            <label class="form-check-label" for="addTypePurchase">Purchase (Update Stock)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="trans_type" id="addTypeExpense" value="Expense">
                            <label class="form-check-label" for="addTypeExpense">Expense (No Stock)</label>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Category</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php 
                            $cats = $conn->query("SELECT * FROM categories");
                            while($c = $cats->fetch_assoc()): ?>
                                <option value="<?= $c['category_id'] ?>"><?= $c['category_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Supplier (Optional)</label>
                        <input type="text" name="supplier_name" class="form-control" list="supplierList" placeholder="Enter supplier name">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Buy Price</label>
                        <input type="number" step="0.01" name="buying_price" class="form-control" placeholder="0.00" required>
                    </div>
                    <div class="col-md-6">
                         <label class="form-label fw-bold">Initial Quantity</label>
                         <input type="number" name="quantity" class="form-control" placeholder="0" required>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Min. Stock Alert</label>
                        <input type="number" name="minimum_stock" class="form-control" placeholder="5" required>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold">Status</label>
                    <select name="status" class="form-select">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_product" class="btn btn-primary px-4">Create Product</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Ma hubtaa?',
        text: "Alaabtan iyo dhammaan xogteeda waa la tirtiri doonaa!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Haa, tirtir!',
        cancelButtonText: 'Iska daa'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'products.php?delete=' + id;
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
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
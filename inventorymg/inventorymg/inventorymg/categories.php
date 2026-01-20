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
include('auth.php');
checkRole(['Admin', 'Manager']);

// 2. In la tirtiro Category (Delete)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM categories WHERE category_id = $id");
    $_SESSION['success_msg'] = 'Category waa la tirtiray.';
    header("Location: categories.php");
    exit();
}

// 3. In la daro Category cusub (Create)
if (isset($_POST['add_category'])) {
    $name = $conn->real_escape_string($_POST['category_name']);
    $desc = $conn->real_escape_string($_POST['description']);

    // Check for duplicate category name
    $check_name = $conn->query("SELECT * FROM categories WHERE category_name = '$name'");
    if ($check_name->num_rows > 0) {
        $_SESSION['error_msg'] = 'Category-gan horay ayaa loo diiwaan geliyay!';
        header("Location: categories.php");
        exit();
    }

    $sql = "INSERT INTO categories (category_name, description) VALUES ('$name', '$desc')";
    $conn->query($sql);
    $_SESSION['success_msg'] = 'Category cusub ayaa lagu daray.';
    header("Location: categories.php");
    exit();
}

// 4. In la beddelo Category (Update logic)
if (isset($_POST['update_category_action'])) {
    $id = intval($_POST['category_id']);
    $name = $conn->real_escape_string($_POST['category_name']);
    $desc = $conn->real_escape_string($_POST['description']);

    // Check for duplicate category name (excluding current category)
    $check_name = $conn->query("SELECT * FROM categories WHERE category_name = '$name' AND category_id != $id");
    if ($check_name->num_rows > 0) {
        $_SESSION['error_msg'] = 'Category-gan horay ayaa loo diiwaan geliyay!';
        header("Location: categories.php");
        exit();
    }

    $sql = "UPDATE categories SET category_name='$name', description='$desc' WHERE category_id=$id";
    $conn->query($sql);
    $_SESSION['success_msg'] = 'Category waa la cusboonaysiiyay.';
    header("Location: categories.php");
    exit();
}

// 5. Soo akhrinta xogta category-ga la edit-gareynayo
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $id = $_GET['edit_id'];
    $res = $conn->query("SELECT * FROM categories WHERE category_id = $id");
    $edit_data = $res->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories | Inventory MS</title>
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
    <a href="categories.php" class="active"><i class="bi bi-tags me-2"></i> Categories</a>
    <?php endif; ?>
    
    <a href="customers.php"><i class="bi bi-people me-2"></i> Customers</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="suppliers.php"><i class="bi bi-truck me-2"></i> Suppliers</a>
    <?php endif; ?>
    
    <a href="sales.php"><i class="bi bi-cart-check me-2"></i> Sales</a>
    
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
            <div class="card-header bg-white fw-bold text-success">Edit Category: <?= $edit_data['category_name'] ?></div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="category_id" value="<?= $edit_data['category_id'] ?>">
                    <div class="col-md-4">
                        <label class="small fw-bold text-dark">Category Name</label>
                        <input type="text" name="category_name" class="form-control" value="<?= $edit_data['category_name'] ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="small fw-bold text-dark">Description</label>
                        <input type="text" name="description" class="form-control" value="<?= $edit_data['description'] ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" name="update_category_action" class="btn btn-success w-100">Update Now</button>
                        <a href="categories.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-dark">Category Management</h2>
            <button class="btn btn-primary px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addCatModal">
                <i class="bi bi-plus-lg"></i> Add New Category
            </button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0 text-dark">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary uppercase small fw-bold">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $res = $conn->query("SELECT * FROM categories ORDER BY category_id DESC");
                        while($row = $res->fetch_assoc()): 
                        ?>
                        <tr>
                            <td class="ps-4 text-muted">#<?= $row['category_id'] ?></td>
                            <td class="fw-bold"><?= $row['category_name'] ?></td>
                            <td class="text-muted"><?= $row['description'] ?></td>
                            <td class="text-end pe-4">
                                <a href="categories.php?edit_id=<?= $row['category_id'] ?>" class="btn btn-sm btn-light border text-primary me-1"><i class="bi bi-pencil"></i></a>
                                <a href="javascript:void(0)" 
                                   class="btn btn-sm btn-light border text-danger" 
                                   onclick="confirmDelete(<?= $row['category_id'] ?>)">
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

<div class="modal fade" id="addCatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">New Category Information</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-dark">
                <div class="mb-3">
                    <label class="form-label fw-bold">Category Name</label>
                    <input type="text" name="category_name" class="form-control" placeholder="e.g. Electronics" required>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Category details..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_category" class="btn btn-primary px-4">Save Category</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Ma hubtaa?',
        text: "Category-gan waa la tirtiri doonaa!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Haa, tirtir!',
        cancelButtonText: 'Iska daa'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'categories.php?delete=' + id;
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
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
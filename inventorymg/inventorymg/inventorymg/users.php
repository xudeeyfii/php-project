<?php
session_start();
include('db_connect.php');
include('auth.php');

// Only Admin and Manager can access this page
checkRole(['Admin', 'Manager']);

// Handle user deletion
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM users WHERE user_id = $id");
    header("Location: users.php");
    exit();
}

// Handle role update
if (isset($_POST['update_role'])) {
    $id = intval($_POST['user_id']);
    $role = $conn->real_escape_string($_POST['role']);
    $conn->query("UPDATE users SET role = '$role' WHERE user_id = $id");
    header("Location: users.php");
    exit();
}

$users = $conn->query("SELECT * FROM users ORDER BY user_id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management | Inventory system</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 250px; }
        body { background: #f4f7f6; overflow-x: hidden; }
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; background: #2c3e50; color: white; padding-top: 20px; overflow-y: auto; }
        .sidebar a { color: #bdc3c7; text-decoration: none; padding: 15px 25px; display: block; transition: 0.3s; }
        .sidebar a:hover { background: #34495e; color: white; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; }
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
                <span class="badge bg-primary" style="font-size: 10px;"><?= $_SESSION['role'] ?></span>
            </div>
        </div>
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
    
    <a href="sales.php"><i class="bi bi-cart-check me-2"></i> Sales</a>
    
    <?php if($_SESSION['role'] == 'Admin' || $_SESSION['role'] == 'Manager'): ?>
    <a href="users.php" class="active"><i class="bi bi-person-gear me-2"></i> Users</a>
    <?php endif; ?>

    <hr class="mx-3 border-secondary">
    <a href="logout.php" class="text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Users Management</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus"></i> Add New User
        </button>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $user['user_id'] ?></td>
                            <td class="fw-bold"><?= $user['username'] ?></td>
                            <td>
                                <span class="badge <?= $user['role'] == 'Admin' ? 'bg-danger' : ($user['role'] == 'Manager' ? 'bg-warning' : 'bg-info') ?>">
                                    <?= $user['role'] ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary me-1" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editRoleModal<?= $user['user_id'] ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if($user['user_id'] != $_SESSION['user_id']): ?>
                                <a href="users.php?delete=<?= $user['user_id'] ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Are you sure you want to delete this user?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <!-- Edit Role Modal -->
                        <div class="modal fade" id="editRoleModal<?= $user['user_id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit User Role: <?= $user['username'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Select Role</label>
                                                <select name="role" class="form-select">
                                                    <option value="Admin" <?= $user['role'] == 'Admin' ? 'selected' : '' ?>>Admin</option>
                                                    <option value="Manager" <?= $user['role'] == 'Manager' ? 'selected' : '' ?>>Manager</option>
                                                    <option value="Staff" <?= $user['role'] == 'Staff' ? 'selected' : '' ?>>Staff</option>
                                                    <option value="User" <?= $user['role'] == 'User' ? 'selected' : '' ?>>User</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" name="update_role" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="register.php" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="Staff" selected>Staff</option>
                            <?php if($_SESSION['role'] == 'Admin'): ?>
                            <option value="Admin">Admin</option>
                            <?php endif; ?>
                            <option value="Manager">Manager</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="register" class="btn btn-primary">Create User</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

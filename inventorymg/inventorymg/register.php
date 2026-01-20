<?php
session_start();
include('db_connect.php');

if (isset($_POST['register'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Default role is 'Staff' for public registrations
    $role = 'Staff';
    
    // If an Admin/Manager is adding the user, allow role selection
    if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['Admin', 'Manager']) && isset($_POST['role'])) {
        $role = $conn->real_escape_string($_POST['role']);
    }

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Check if username already exists
        $check_sql = "SELECT * FROM users WHERE username = '$username'";
        $check_result = $conn->query($check_sql);

        if ($check_result->num_rows > 0) {
            $error = "Username already exists!";
        } else {
            // Insert user (using plain text as per user request to not change it much)
            $sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$password', '$role')";
            if ($conn->query($sql)) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Registration failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #2c3e50; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
        .login-card { width: 100%; max-width: 400px; border: none; border-radius: 15px; }
        .card-header { border-radius: 15px 15px 0 0; }
    </style>
</head>
<body>

<div class="card login-card shadow-lg">
    <div class="card-header bg-success text-white text-center py-4">
        <h3 class="mb-0"><i class="bi bi-person-plus-fill"></i> Create Account</h3>
        <p class="small mb-0 mt-2 text-white-50">Join the Inventory Management System</p>
    </div>
    <div class="card-body p-4">
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>

        <?php if(isset($success)): ?>
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <div><?= $success ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label fw-bold text-dark">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" name="username" class="form-control text-dark" 
                           placeholder="Enter username" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold text-dark">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key text-muted"></i></span>
                    <input type="password" name="password" class="form-control text-dark" 
                           placeholder="Enter password" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold text-dark">Confirm Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key-fill text-muted"></i></span>
                    <input type="password" name="confirm_password" class="form-control text-dark" 
                           placeholder="Confirm password" required>
                </div>
            </div>
            
            <button type="submit" name="register" class="btn btn-success w-100 py-2 fw-bold shadow-sm mb-3">
                REGISTER <i class="bi bi-person-plus-fill ms-1"></i>
            </button>
            <div class="text-center">
                <a href="login.php" class="text-decoration-none small text-primary fw-bold">Already have an account? Login</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
session_start();

// Connection-ka soo aqri
include('db_connect.php');

if (isset($_POST['login'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password']; // Password-ka qofku hadda soo qoray

    // 2. Ka soo aqri xogta miiska 'users'
    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // 3. Hubinta Password-ka (Plain Text Comparison)
        // Halkan waxaan ku barbardhigaynaa password-ka uu qoray iyo midka table-ka ku jira
        if ($password == $user['password']) {
            
            // Abuur Session-ka
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Cookie "Remember Me"
            if (isset($_POST['remember'])) {
                setcookie("user_login", $username, time() + (86400 * 30), "/"); 
            } else {
                setcookie("user_login", "", time() - 3600, "/");
            }

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Password-ka aad gelisay waa khalad!";
        }
    } else {
        $error = "Username-kan laguma helin nidaamka!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Inventory System</title>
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
    <div class="card-header bg-primary text-white text-center py-4">
        <h3 class="mb-0"><i class="bi bi-shield-lock-fill"></i> Inventory Login</h3>
        <p class="small mb-0 mt-2 text-white-50">Log in using Plain Text Password</p>
    </div>
    <div class="card-body p-4">
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label fw-bold text-dark">Username</label>
                <div class="input-group text-dark">
                    <span class="input-group-text"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" name="username" class="form-control text-dark" 
                           value="<?= $_COOKIE['user_login'] ?? '' ?>" 
                           placeholder="Geli magacaaga" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold text-dark">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key text-muted"></i></span>
                    <input type="password" name="password" class="form-control text-dark" 
                           placeholder="Geli password-ka" required>
                </div>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" name="remember" class="form-check-input" id="rem" <?= isset($_COOKIE['user_login']) ? 'checked' : '' ?>>
                <label class="form-check-label text-muted" for="rem">I xasuuso</label>
            </div>
            
            <button type="submit" name="login" class="btn btn-primary w-100 py-2 fw-bold shadow-sm mb-3">
                LOGIN <i class="bi bi-box-arrow-in-right ms-1"></i>
            </button>
            <div class="text-center">
                <a href="register.php" class="text-decoration-none small text-primary fw-bold">Don't have an account? Register</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
if (!session_id()) {
    session_start();
}

// 5-minute session timeout
$timeout_duration = 300; // 300 seconds = 5 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_duration)) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

// Hubi haddii uusan qofku Login ahayn
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Isticmaal function_exists si uusan qalad u dhicin haddii mar kale la yeero
if (!function_exists('checkRole')) {
    function checkRole($allowed_roles) {
        if (!in_array($_SESSION['role'], $allowed_roles)) {
            echo "<div style='color:red; text-align:center; margin-top:50px;'>
                    <h1>403 - Access Denied</h1>
                    <p>Ma haysatid ogolaansho aad ku gasho boggan.</p>
                    <a href='logout.php' class='btn btn-danger'>Ka bax (Logout)</a>
                  </div>";
            exit();
        }
    }
}
?>
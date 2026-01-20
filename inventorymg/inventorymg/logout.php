<?php
// 1. Bilow session-ka si aan u helno xogta hadda jirta
session_start();

// 2. Ka tirtir dhamaan xogta ku jirta Session-ka
$_SESSION = array();

// 3. Haddii uu jiro Cookie "Remember Me", halkan ku tirtir
if (isset($_COOKIE['user_login'])) {
    // Si cookie loo tirtiro, waxaa la siiyaa taariikh hore (Expiray in the past)
    setcookie("user_login", "", time() - 3600, "/");
}

// 4. Burburi session-ka gabi ahaanba
session_destroy();

// 5. Qofka dib ugu celi bogga Login-ka
header("Location: login.php");
exit();
?>
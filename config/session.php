<?php
session_start();

// SESSION TIMEOUT (30 mins)
if(isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)){
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

// CHECK LOGIN
if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit();
}
?>
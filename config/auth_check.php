<?php
include("session.php");

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../student/dashboard.php");
    exit();
}
?>
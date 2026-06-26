<?php
$conn = new mysqli(
    "sql306.infinityfree.com",
    "if0_41810774",
    "man03698",
    "if0_41810774_ub_admission_system_v2"
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
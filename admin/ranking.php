<?php
include("../config/auth_check.php");
include("../config/db.php");
?>

<link rel="stylesheet" href="../assets/style.css">

<div class="container">
<img src="../assets/logo.png" class="logo">

<h2>Ranking</h2>

<?php
$result = $conn->query("SELECT * FROM applications ORDER BY bgcse_points DESC");

while($row = $result->fetch_assoc()){
    echo "<p>User ".$row['user_id']." - ".$row['bgcse_points']."</p>";
}
?>
</div>
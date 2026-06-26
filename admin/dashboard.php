<?php
include("../config/session.php");
include("../config/db.php");

// only admin
if($_SESSION['role'] != 'admin'){
    header("Location: ../student/dashboard.php");
    exit();
}

$result = $conn->query("SELECT * FROM applications");
?>

<link rel="stylesheet" href="../assets/style.css">

<div class="container">
<h2>Admin Dashboard</h2>

<table border="1" width="100%">
<tr>
<th>ID</th>
<th>User</th>
<th>Programme</th>
<th>Points</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php while($row = $result->fetch_assoc()){ ?>
<tr>
<td><?php echo $row['id']; ?></td>
<td><?php echo $row['user_id']; ?></td>
<td><?php echo $row['program']; ?></td>
<td><?php echo $row['total_points']; ?></td>
<td><?php echo $row['status']; ?></td>

<td>
<form method="POST">
<input type="hidden" name="id" value="<?php echo $row['id']; ?>">

<button name="approve">Approve</button>
<button name="reject">Reject</button>
</form>
</td>
</tr>
<?php } ?>

</table>
</div>

<?php
if(isset($_POST['approve'])){
    $id=$_POST['id'];
    $conn->query("UPDATE applications SET status='Approved' WHERE id='$id'");
    header("Location: dashboard.php");
}

if(isset($_POST['reject'])){
    $id=$_POST['id'];
    $conn->query("UPDATE applications SET status='Rejected' WHERE id='$id'");
    header("Location: dashboard.php");
}
?>
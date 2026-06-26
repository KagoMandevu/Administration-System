<?php
include("../config/session.php");
include("../config/db.php");

$uid = $_SESSION['user_id'];

$app = $conn->query("SELECT * FROM applications WHERE user_id='$uid'")->fetch_assoc();

$status = "No Application";

if($app){
    $status = $app['status'];
}

/* DELETE APPLICATION */
if(isset($_POST['delete_app'])){
    $conn->query("DELETE FROM applications WHERE user_id='$uid'");
    $conn->query("DELETE FROM subjects WHERE user_id='$uid'");

    echo "<script>alert('Application deleted successfully'); window.location='dashboard.php';</script>";
    exit();
}
?>

<link rel="stylesheet" href="../assets/style.css">

<!-- NAVBAR -->
<div class="header">
<img src="../assets/logo.png">

<div style="display:flex; gap:10px;">
<a href="dashboard.php"><button>🏠 Home</button></a>
<a href="../auth/logout.php"><button>Logout</button></a>
</div>
</div>

<!-- CONTENT -->
<div class="container">

<h2>Student Dashboard</h2>

<p><strong>Application Status:</strong> <?php echo $status; ?></p>

<?php if(!$app){ ?>
    <a href="apply.php"><button>Start Application</button></a>
<?php } ?>

<?php if($status == "Incomplete"){ ?>
    <a href="apply.php"><button>Continue Application</button></a>

    <form method="POST" onsubmit="return confirm('Are you sure you want to delete your application?');">
        <button name="delete_app" style="background:red;">🗑 Delete Application</button>
    </form>
<?php } ?>

<?php if($status == "Submitted" || $status == "Approved"){ ?>
    <a href="preview.php"><button>Preview Application</button></a>
<?php } ?>

</div>
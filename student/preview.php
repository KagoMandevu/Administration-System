<?php
include("../config/session.php");
include("../config/db.php");

$uid=$_SESSION['user_id'];

$user=$conn->query("SELECT * FROM users WHERE id='$uid'")->fetch_assoc();
$app=$conn->query("SELECT * FROM applications WHERE user_id='$uid'")->fetch_assoc();
$subjects=$conn->query("SELECT * FROM subjects WHERE user_id='$uid'");

$form = $_SESSION['form'] ?? [];
?>

<link rel="stylesheet" href="../assets/style.css">

<div class="header">
<img src="../assets/logo.png">
<a href="dashboard.php"><button>🏠 Home</button></a>
</div>

<div class="container">

<h2>Application Preview</h2>

<p><strong>Name:</strong> <?php echo $user['name']; ?></p>
<p><strong>Email:</strong> <?php echo $user['email']; ?></p>
<p><strong>Programme:</strong> <?php echo $app['program'] ?? ''; ?></p>
<p><strong>Phone:</strong> <?php echo $form['mobile_phone'] ?? ''; ?></p>
<p><strong>Residence:</strong> <?php echo $form['city'] ?? ''; ?></p>

<h3>Subjects</h3>

<?php while($row=$subjects->fetch_assoc()){ ?>
<p><?php echo $row['subject']; ?> - <?php echo $row['grade']; ?></p>
<?php } ?>

</div>
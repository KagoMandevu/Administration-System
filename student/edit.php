<?php
include("../config/session.php");
include("../config/db.php");

$user_id = $_SESSION['user_id'];
$app = $conn->query("SELECT * FROM applications WHERE user_id=$user_id")->fetch_assoc();

?>

<link rel="stylesheet" href="../assets/style.css">

<div class="container">
<img src="../assets/logo.png" class="logo">

<h2>Edit Profile</h2>

<form method="POST">
    <textarea name="qualification"><?php echo $app['qualification']; ?></textarea>

    <?php if(!$app['submitted']){ ?>
        <input type="number" name="points" value="<?php echo $app['bgcse_points']; ?>">
    <?php } else { echo "<p class='error'>Academic data locked</p>"; } ?>

    <button name="update">Update</button>
</form>

<?php
if(isset($_POST['update'])){
    $qual = $_POST['qualification'];

    if(!$app['submitted']){
        $points = $_POST['points'];
        $conn->query("UPDATE applications SET qualification='$qual', bgcse_points='$points' WHERE user_id=$user_id");
    } else {
        $conn->query("UPDATE applications SET qualification='$qual' WHERE user_id=$user_id");
    }

    echo "<p class='success'>Updated</p>";
}
?>
</div>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../config/db.php");
session_start();

$error="";

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if(empty($email) || empty($password)){
        $error = "All fields are required";
    } else {

        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $stmt->store_result();

        if($stmt->num_rows > 0){

            $stmt->bind_result($id, $hashed_password, $role);
            $stmt->fetch();

            if(password_verify($password, $hashed_password)){

                session_regenerate_id(true);

                $_SESSION['user_id'] = $id;
                $_SESSION['role'] = $role;

                if($role == "admin"){
                    header("Location: ../admin/dashboard.php");
                } else {
                    header("Location: ../student/dashboard.php");
                }

                exit();

            } else {
                $error = "Invalid email or password";
            }

        } else {
            $error = "Invalid email or password";
        }
    }
}
?>

<link rel="stylesheet" href="../assets/style.css">

<div class="header">
<img src="/ub_admission_system/assets/logo.png">

<div>
<a href="../index.php"><button>⬅ Previous</button></a>
</div>
</div>

<div class="container">

<h2>Login</h2>

<?php if($error) echo "<p class='error'>$error</p>"; ?>

<form method="POST">

<label>Email</label>
<input type="email" name="email" required>

<label>Password</label>
<input type="password" name="password" required>

<button name="login">Login</button>

</form>
</div>
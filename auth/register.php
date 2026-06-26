<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../config/db.php");

$error = "";

if(isset($_POST['register'])){

    // CLEAN INPUT
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // VALIDATION
    if(empty($name) || empty($email) || empty($password)){
        $error = "All fields are required";
    }

    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email format";
    }

    elseif(!preg_match("/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$/", $password)){
        $error = "Password must be at least 6 characters and include letters + numbers";
    }

    else{

        // CHECK IF EMAIL EXISTS
        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $error = "Email already registered";
        } else {

            // HASH PASSWORD
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // INSERT USER
            $stmt = $conn->prepare("INSERT INTO users(name,email,password) VALUES(?,?,?)");
            $stmt->bind_param("sss", $name, $email, $hashed_password);
            $stmt->execute();

            header("Location: login.php");
            exit();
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

<h2>Register</h2>

<?php if($error) echo "<p class='error'>$error</p>"; ?>

<form method="POST">

<label>Full Name</label>
<input name="name" required>

<label>Email</label>
<input 
    type="email" 
    name="email" 
    required 
    placeholder="example@gmail.com"
    pattern="^[^\s@]+@[^\s@]+\.[^\s@]+$"
    title="Enter a valid email address"
>

<label>Password</label>
<input 
    type="password" 
    name="password" 
    required 
    minlength="6"
    pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{6,}$"
    title="At least 6 characters, include letters and numbers"
>

<button name="register">Register</button>

</form>
</div>
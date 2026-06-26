<?php
// No auto redirect — user chooses what to do
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University of Botswana - Admissions Portal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<!-- HEADER -->
<div class="header">
    <div style="display:flex; align-items:center;">
        <img src="/ub_admission_system/assets/logo.png">
        <h3 style="margin-left:10px;">University of Botswana</h3>
    </div>

    <div>
        <a href="auth/login.php">
            <button style="background:white; color:#8b0000;">Login</button>
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">

    <h2>Online Admissions Portal</h2>

    <p style="color:gray; font-size:14px;">
        Apply for undergraduate programmes at the University of Botswana.  
        Complete your application step-by-step and track your progress.
    </p>

    <br>

    <!-- ACTION BUTTONS -->
    <a href="auth/register.php">
        <button style="font-size:16px;">Start Application</button>
    </a>

    <br><br>

    <a href="auth/login.php">
        <button style="background:#555;">Already Applied? Login</button>
    </a>

</div>

<!-- FOOTER -->
<div style="text-align:center; margin-top:30px; color:gray; font-size:12px;">
    © <?php echo date("Y"); ?> University of Botswana Admissions System
</div>

</body>
</html>
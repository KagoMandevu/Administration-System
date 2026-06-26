<?php
include("../config/session.php");
include("../config/db.php");

if(!isset($_SESSION['step'])) $_SESSION['step']=1;
if(!isset($_SESSION['form'])) $_SESSION['form']=[];

if(isset($_POST['current_step'])){
    $_SESSION['step'] = $_POST['current_step'];
}

$form = &$_SESSION['form'];

$success="";
$error="";

function points($g){
    return ['A*'=>10,'A'=>9,'B'=>8,'C'=>7,'D'=>6,'E'=>5,'F'=>0][$g] ?? 0;
}

/* DELETE APPLICATION */
if(isset($_POST['delete'])){
    $uid=$_SESSION['user_id'];

    $conn->query("DELETE FROM applications WHERE user_id='$uid'");
    $conn->query("DELETE FROM subjects WHERE user_id='$uid'");

    $_SESSION['form']=[];
    $_SESSION['step']=1;

    $success="Application deleted. You can start again.";
}

/* SAVE */
if(isset($_POST['save'])){

    foreach($_POST as $k => $v){

        if(in_array($k, ['save','next','prev','submit','delete','go_to_step','current_step'])) continue;

        // HANDLE ARRAYS PROPERLY
        if(is_array($v)){
            $form[$k] = $v;
        } else {
            $form[$k] = trim($v);
        }
    }

    $success = "Progress saved successfully!";

    if(isset($_FILES)){

    $uploadDir = "../uploads/";
    if(!isset($form['docs'])) $form['docs'] = [];

    foreach(['nid','birth','bgcse','reference','other'] as $fileKey){

        if(isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] == 0){

            $ext = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
            $newName = uniqid() . "." . $ext;

            move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $newName);

            $form['docs'][$fileKey] = $newName;
        }
    }
}
}

/* NEXT */
if(isset($_POST['next'])){

    foreach($_POST as $k => $v){

        if(in_array($k, ['next','go_to_step','current_step'])) continue;

        if(is_array($v)){
            $form[$k] = $v;
        } else {
            $form[$k] = trim($v);
        }
    }

    $_SESSION['step']++;
}

/* PREVIOUS */
if(isset($_POST['prev'])){
    $_SESSION['step']--;
}

/* SIDEBAR NAV SAVE */
if(!empty($_POST['go_to_step'])){
    foreach($_POST as $k=>$v){
        if(!in_array($k,['go_to_step'])){
            $form[$k]=$v;
        }
    }
    $_SESSION['step'] = $_POST['go_to_step'];
}

/* SUBMIT */
if(isset($_POST['submit'])){

    $uid = $_SESSION['user_id'];
    $total = 0;

    // CALCULATE POINTS + SAVE SUBJECTS
    $conn->query("DELETE FROM subjects WHERE user_id='$uid'");

    if(isset($form['grade'])){
        foreach($form['grade'] as $i=>$g){
            $p = points($g);
            $total += $p;

            $conn->query("INSERT INTO subjects(user_id,subject,grade,points)
            VALUES('$uid','".$form['subject'][$i]."','$g','$p')");
        }
    }

    // CHECK QUALIFICATION
    if($total < 35){
        $error = "You do not qualify for admission at the University of Botswana";
    } else {

        // BUILD FULL NAME PROPERLY
        $fullname = ($form['firstname'] ?? '') . " " . ($form['lastname'] ?? '');

        // COLLECT ALL DATA FROM SESSION
        $program = $form['program'] ?? '';
        $email = $form['email'] ?? '';
        $phone = $form['mobile_phone'] ?? '';
        $residence = $form['city'] ?? '';
        $gender = $form['gender'] ?? '';
        $nok = $form['nok_name'] ?? '';
        $em = $form['em_name'] ?? '';
        $sponsored = $form['sponsored'] ?? '';
        $accommodation = $form['accommodation'] ?? '';

        // CHECK IF APPLICATION EXISTS
        $exists = $conn->query("SELECT * FROM applications WHERE user_id='$uid'")->fetch_assoc();

        if($exists){

            // UPDATE
            $conn->query("UPDATE applications SET
                total_points='$total',
                status='Submitted',
                fullname='$fullname',
                program='$program',
                email='$email',
                phone='$phone',
                residence='$residence',
                gender='$gender',
                nok_name='$nok',
                em_name='$em',
                sponsored='$sponsored',
                accommodation='$accommodation'
                WHERE user_id='$uid'
            ");

        } else {

            // INSERT
            $conn->query("INSERT INTO applications
            (user_id,total_points,status,fullname,program,email,phone,residence,gender,nok_name,em_name,sponsored,accommodation)
            VALUES
            ('$uid','$total','Submitted','$fullname','$program','$email','$phone','$residence','$gender','$nok','$em','$sponsored','$accommodation')
            ");
        }

        // DO NOT DELETE SESSION (needed for preview)
        // $_SESSION['form']=[];

        $_SESSION['step'] = 1;

        header("Location: dashboard.php");
        exit();
    }
}

$step=$_SESSION['step'];
?>

<?php
function isStepComplete($step, $form){
    switch($step){
        case 1: return !empty($form['firstname']) && !empty($form['lastname']);
        case 2: return !empty($form['program']);
        case 3: return !empty($form['email']);
        case 4: return !empty($form['gender']);
        case 5: return !empty($form['nok_name']);
        case 6: return !empty($form['em_name']);
        case 7: return !empty($form['grade']);
        case 8: return !empty($form['sponsored']);
        case 9: return isset($form['employment']);
        case 10: return !empty($form['accommodation']);
        case 11: return true;
        case 12: return isset($form['declaration']);
        default: return false;
    }
}
?>

<link rel="stylesheet" href="../assets/style.css">

<!-- HEADER (ONLY ONE) -->
<div class="header">
    <img src="../assets/logo.png">

    <div style="display:flex; gap:10px;">
        <a href="dashboard.php"><button>🏠 Home</button></a>

        <div style="display:flex; gap:10px;">
            <?php if($step>1){ ?><button type="submit" form="mainForm" name="prev">⬅ Prev</button><?php } ?>
            <?php if($step<12){ ?><button type="submit" form="mainForm" name="next">Next ➡</button><?php } ?>
        </div>

        <a href="../auth/logout.php"><button>Logout</button></a>
    </div>
</div>

<!-- MAIN LAYOUT -->
<div class="layout">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h3>Steps</h3>

        <?php
        $steps = [
        1=>"Personal Information",
        2=>"Study Choice",
        3=>"Contact Information",
        4=>"Demographics Details",
        5=>"Next of Kin",
        6=>"Emergency Contact",
        7=>"Tertiary Education",
        8=>"Financial Information",
        9=>"Employment",
        10=>"Additional Information",
        11=>"Documentation",
        12=>"Declaration"
        ];

        foreach($steps as $num=>$name){
            $active = ($step==$num) ? "active" : "";
            $check = isStepComplete($num, $form) ? "✔ " : "";
            $disabled = ($num != 1 && !isStepComplete($num-1, $form)) ? "disabled" : "";

            echo "<button class='$active' $disabled onclick='goStep($num)'>
            $check $name
            </button>";
        }
        ?>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <div class="container">

        <h2>Application Step <?php echo $step; ?></h2>

        <?php if($success) echo "<p class='success'>$success</p>"; ?>
        <?php if($error) echo "<p class='error'>$error</p>"; ?>

        <form method="POST" enctype="multipart/form-data" id="mainForm" >
            <input type="hidden" name="current_step" value="<?php echo $step; ?>">

        <input type="hidden" name="go_to_step" id="go_to_step">

<h2>Step <?php echo $step; ?></h2>

<!-- STEP 1 -->
<?php if($step==1){ ?>
<h3>Personal Information</h3>

<label>Last Name</label>
<input name="lastname" value="<?php echo $form['lastname'] ?? ''; ?>">

<label>First Name</label>
<input name="firstname" value="<?php echo $form['firstname'] ?? ''; ?>">

<label>Middle Name</label>
<input name="middlename" value="<?php echo $form['middlename'] ?? ''; ?>">

<label>Date of Birth</label>
<input type="date" name="dob" value="<?php echo $form['dob'] ?? ''; ?>">

<label>National ID type</label>
<input name="national_id_type" value="<?php echo $form['national_id_type'] ?? ''; ?>">

<label>National ID Number</label>
<input name="national_id" value="<?php echo $form['national_id'] ?? ''; ?>">
<?php } ?>

<?php if($step==2){ ?>
<h3>Study Choice</h3>

<label>Level of Study</label>
<select name="level" onchange="toggleLevel(this.value)">
<option value="">Select Level</option>
<option value="Undergraduate" <?php if(($form['level'] ?? '')=="Undergraduate") echo "selected"; ?>>Undergraduate</option>
<option value="Postgraduate" <?php if(($form['level'] ?? '')=="Postgraduate") echo "selected"; ?>>Postgraduate</option>
</select>

<label>Mode of Study</label>
<select name="mode">
<option value="">-- Select Mode --</option>
<option value="Full Time" <?php if(($form['mode'] ?? '')=="Full Time") echo "selected"; ?>>Full Time</option>
<option value="Part Time" <?php if(($form['mode'] ?? '')=="Part Time") echo "selected"; ?>>Part Time</option>
<option value="Distant" <?php if(($form['mode'] ?? '')=="Distant") echo "selected"; ?>>Distant</option>
</select>

<label>Campus Location</label>
<select name="campus">
<option value="">-- Select Campus --</option>
<option value="Gaborone" <?php if(($form['campus'] ?? '')=="Gaborone") echo "selected"; ?>>Gaborone</option>
<option value="Francistown" <?php if(($form['campus'] ?? '')=="Francistown") echo "selected"; ?>>Francistown</option>
<option value="Maun" <?php if(($form['campus'] ?? '')=="Maun") echo "selected"; ?>>Maun</option>
</select>

<!-- UNDERGRAD -->
<div id="undergrad" style="display:<?php echo (($form['level'] ?? '')=='Undergraduate') ? 'block' : 'none'; ?>;">
<select name="program">

<optgroup label="Faculty of Business">
<option value="Bachelor of Accountancy" <?php if(($form['program'] ?? '')=="Bachelor of Accountancy") echo "selected"; ?>>Bachelor of Accountancy</option>
<option value="Bachelor of Business Administration (Marketing)" <?php if(($form['program'] ?? '')=="Bachelor of Business Administration (Marketing)") echo "selected"; ?>>BBA Marketing</option>
<option value="Bachelor of Business Administration (Management)" <?php if(($form['program'] ?? '')=="Bachelor of Business Administration (Management)") echo "selected"; ?>>BBA Management</option>
<option value="Bachelor of Finance" <?php if(($form['program'] ?? '')=="Bachelor of Finance") echo "selected"; ?>>Bachelor of Finance</option>
<option value="Bachelor of Information Systems" <?php if(($form['program'] ?? '')=="Bachelor of Information Systems") echo "selected"; ?>>Bachelor of Information Systems</option>
</optgroup>

<optgroup label="Faculty of Education">
<option value="Bachelor of Education (Science)" <?php if(($form['program'] ?? '')=="Bachelor of Education (Science)") echo "selected"; ?>>BEd Science</option>
<option value="Bachelor of Education (Primary)" <?php if(($form['program'] ?? '')=="Bachelor of Education (Primary)") echo "selected"; ?>>BEd Primary</option>
<option value="Bachelor of Education (Special Education)" <?php if(($form['program'] ?? '')=="Bachelor of Education (Special Education)") echo "selected"; ?>>BEd Special Education</option>
</optgroup>

<optgroup label="Faculty of Engineering & Technology">
<option value="Bachelor of Engineering Civil" <?php if(($form['program'] ?? '')=="Bachelor of Engineering Civil") echo "selected"; ?>>Engineering Civil</option>
<option value="Bachelor of Engineering Mechanical" <?php if(($form['program'] ?? '')=="Bachelor of Engineering Mechanical") echo "selected"; ?>>Engineering Mechanical</option>
<option value="Bachelor of Architecture" <?php if(($form['program'] ?? '')=="Bachelor of Architecture") echo "selected"; ?>>Bachelor of Architecture</option>
<option value="Bachelor of Geomatics" <?php if(($form['program'] ?? '')=="Bachelor of Geomatics") echo "selected"; ?>>Geomatics</option>
</optgroup>

<optgroup label="Faculty of Health Sciences">
<option value="Bachelor of Nursing Science" <?php if(($form['program'] ?? '')=="Bachelor of Nursing Science") echo "selected"; ?>>Nursing</option>
<option value="Bachelor of Science (Medical Laboratory Sciences)" <?php if(($form['program'] ?? '')=="Bachelor of Science (Medical Laboratory Sciences)") echo "selected"; ?>>Medical Lab Science</option>
<option value="Bachelor of Pharmacy" <?php if(($form['program'] ?? '')=="Bachelor of Pharmacy") echo "selected"; ?>>Pharmacy</option>
</optgroup>

<optgroup label="Faculty of Humanities">
<option value="Bachelor of Arts" <?php if(($form['program'] ?? '')=="Bachelor of Arts") echo "selected"; ?>>Bachelor of Arts</option>
<option value="Bachelor of Media Studies" <?php if(($form['program'] ?? '')=="Bachelor of Media Studies") echo "selected"; ?>>Media Studies</option>
</optgroup>

<optgroup label="Faculty of Science">
<option value="BSc General" <?php if(($form['program'] ?? '')=="BSc General") echo "selected"; ?>>BSc General</option>
<option value="BSc Computer Science" <?php if(($form['program'] ?? '')=="BSc Computer Science") echo "selected"; ?>>BSc Computer Science</option>
<option value="BSc Information Technology" <?php if(($form['program'] ?? '')=="BSc Information Technology") echo "selected"; ?>>BSc IT</option>
</optgroup>

<optgroup label="Faculty of Social Sciences">
<option value="Bachelor of Social Work" <?php if(($form['program'] ?? '')=="Bachelor of Social Work") echo "selected"; ?>>Social Work</option>
<option value="Bachelor of Psychology" <?php if(($form['program'] ?? '')=="Bachelor of Psychology") echo "selected"; ?>>Psychology</option>
<option value="Bachelor of Laws" <?php if(($form['program'] ?? '')=="Bachelor of Laws") echo "selected"; ?>>Law</option>
</optgroup>

</select>
</div>


<!-- POSTGRAD -->
<div id="postgrad" style="display:<?php echo (($form['level'] ?? '')=='Postgraduate') ? 'block' : 'none'; ?>;">
<select name="program">

<optgroup label="Faculty of Business">
<option value="Master of Business Administration" <?php if(($form['program'] ?? '')=="Master of Business Administration") echo "selected"; ?>>MBA</option>
<option value="Executive Master in Entrepreneurship" <?php if(($form['program'] ?? '')=="Executive Master in Entrepreneurship") echo "selected"; ?>>Entrepreneurship</option>
</optgroup>

<optgroup label="Faculty of Education">
<option value="MEd Adult Education" <?php if(($form['program'] ?? '')=="MEd Adult Education") echo "selected"; ?>>MEd Adult Education</option>
<option value="MEd Counselling and Human Services" <?php if(($form['program'] ?? '')=="MEd Counselling and Human Services") echo "selected"; ?>>MEd Counselling</option>
<option value="MEd Curriculum & Instruction" <?php if(($form['program'] ?? '')=="MEd Curriculum & Instruction") echo "selected"; ?>>MEd Curriculum</option>
</optgroup>

<optgroup label="Faculty of Engineering & Technology">
<option value="MSc Civil Engineering" <?php if(($form['program'] ?? '')=="MSc Civil Engineering") echo "selected"; ?>>MSc Civil</option>
<option value="MSc Mechanical Engineering" <?php if(($form['program'] ?? '')=="MSc Mechanical Engineering") echo "selected"; ?>>MSc Mechanical</option>
<option value="Master of Project Management" <?php if(($form['program'] ?? '')=="Master of Project Management") echo "selected"; ?>>Project Management</option>
</optgroup>

<optgroup label="Faculty of Science">
<option value="MSc Computer Science" <?php if(($form['program'] ?? '')=="MSc Computer Science") echo "selected"; ?>>MSc CS</option>
<option value="MSc Applied Microbiology" <?php if(($form['program'] ?? '')=="MSc Applied Microbiology") echo "selected"; ?>>Microbiology</option>
<option value="MSc Chemistry" <?php if(($form['program'] ?? '')=="MSc Chemistry") echo "selected"; ?>>Chemistry</option>
</optgroup>

<optgroup label="Faculty of Social Sciences">
<option value="MA Economics" <?php if(($form['program'] ?? '')=="MA Economics") echo "selected"; ?>>MA Economics</option>
<option value="MA Sociology" <?php if(($form['program'] ?? '')=="MA Sociology") echo "selected"; ?>>MA Sociology</option>
<option value="Master of Laws (LLM)" <?php if(($form['program'] ?? '')=="Master of Laws (LLM)") echo "selected"; ?>>LLM</option>
</optgroup>

</select>
</div>

<script>
function toggleLevel(val){
    document.getElementById("undergrad").style.display = val==="Undergraduate" ? "block" : "none";
    document.getElementById("postgrad").style.display = val==="Postgraduate" ? "block" : "none";
}

function filterPrograms(){
    let input = document.getElementById("search").value.toLowerCase();

    let lists = [document.getElementById("undergradList"), document.getElementById("postgradList")];

    lists.forEach(list=>{
        if(!list) return;
        let options = list.options;

        for(let i=0;i<options.length;i++){
            let txt = options[i].text.toLowerCase();
            options[i].style.display = txt.includes(input) ? "" : "none";
        }
    });
}
</script>

<?php } ?>

<!-- STEP 3 -->
<?php if($step==3){ ?>
<h3>Contact Information</h3>

<label>Country</label>
<input name="country" value="<?php echo $form['country'] ?? ''; ?>">

<label>Address line 1</label>
<input name="address1" value="<?php echo $form['address1'] ?? ''; ?>">

<label>Address line 2</label>
<input name="address2" value="<?php echo $form['address2'] ?? ''; ?>">

<label>City/ Town/ Village</label>
<input name="city" value="<?php echo $form['city'] ?? ''; ?>">

<label>Home Village</label>
<input name="home_village" value="<?php echo $form['home_village'] ?? ''; ?>">

<label>district /Province</label>
<select name="district">
<option value="">Select District</option>

<option value="South-East District" <?php if(($form['district'] ?? '')=="South-East District") echo "selected"; ?>>South-East District</option>
<option value="Central District" <?php if(($form['district'] ?? '')=="Central District") echo "selected"; ?>>Central District</option>
<option value="North-West District" <?php if(($form['district'] ?? '')=="North-West District") echo "selected"; ?>>North-West District</option>
<option value="Ghanzi District" <?php if(($form['district'] ?? '')=="Ghanzi District") echo "selected"; ?>>Ghanzi District</option>
<option value="Kgalagadi District" <?php if(($form['district'] ?? '')=="Kgalagadi District") echo "selected"; ?>>Kgalagadi District</option>
<option value="Kgatleng District" <?php if(($form['district'] ?? '')=="Kgatleng District") echo "selected"; ?>>Kgatleng District</option>
<option value="Kweneng District" <?php if(($form['district'] ?? '')=="Kweneng District") echo "selected"; ?>>Kweneng District</option>
<option value="Chobe District" <?php if(($form['district'] ?? '')=="Chobe District") echo "selected"; ?>>Chobe District</option>
<option value="North-East District" <?php if(($form['district'] ?? '')=="North-East District") echo "selected"; ?>>North-East District</option>
<option value="Southern District" <?php if(($form['district'] ?? '')=="Southern District") echo "selected"; ?>>Southern District</option>
</select>

<label>Email <address></address></label>
<input name="email" value="<?php echo $form['email'] ?? ''; ?>">

<label>Mobile Phone</label>
<input name="mobile_phone" value="<?php echo $form['mobile_phone'] ?? ''; ?>">

<label>Home Phone</label>
<input name="home_phone" value="<?php echo $form['home_phone'] ?? ''; ?>">

<label>Work Phone</label>
<input name="work_phone" value="<?php echo $form['work_phone'] ?? ''; ?>">
<?php } ?>

<!-- STEP 4 -->
<?php if($step==4){ ?>
<h3>Demographic Details</h3>

<label>Gender</label>
<select name="gender">
<option value="">Select Gender</option>
<option value="Male" <?php if(($form['gender'] ?? '')=="Male") echo "selected"; ?>>Male</option>
<option value="Female" <?php if(($form['gender'] ?? '')=="Female") echo "selected"; ?>>Female</option>
</select>

<label>Marital Status</label>
<select name="marital_status">
<option value="">Select Status</option>
<option value="Single" <?php if(($form['marital_status'] ?? '')=="Single") echo "selected"; ?>>Single</option>
<option value="Married" <?php if(($form['marital_status'] ?? '')=="Married") echo "selected"; ?>>Married</option>
</select>

<label>Do you have a disability?</label>
<select name="disability">
<option value="">Select</option>
<option value="Yes" <?php if(($form['disability'] ?? '')=="Yes") echo "selected"; ?>>Yes</option>
<option value="No" <?php if(($form['disability'] ?? '')=="No") echo "selected"; ?>>No</option>
</select>
<?php } ?>

<!-- STEP 5 -->
<?php if($step==5){ ?>
<h3>Next of Kin</h3>

<label>Name</label>
<input name="nok_name" value="<?php echo $form['nok_name'] ?? ''; ?>">

<label>Phone</label>
<input name="nok_phone" value="<?php echo $form['nok_phone'] ?? ''; ?>">

<label>Address</label>
<input name="nok_address" value="<?php echo $form['nok_address'] ?? ''; ?>">

<?php } ?>

<!-- STEP 6 -->
<?php if($step==6){ ?>
<h3>Emergency Contact</h3>

<label>Name</label>
<input name="em_name" value="<?php echo $form['em_name'] ?? ''; ?>">

<label>Phone</label>
<input name="em_phone" value="<?php echo $form['em_phone'] ?? ''; ?>">

<label>Address</label>
<input name="em_address" value="<?php echo $form['em_address'] ?? ''; ?>">

<?php } ?>

<!-- STEP 7 -->
<?php if($step==7){ ?>
<h3>Terinary Education</h3>

<?php 
for($i=0;$i<8;$i++){
$sub = $form['subject'][$i] ?? '';
$grade = $form['grade'][$i] ?? '';
?>

<select name="subject[]">
<option value="">Select Subject</option>
<option value="Mathematics" <?php if($sub=="Mathematics") echo "selected"; ?>>Mathematics</option>
<option value="English" <?php if($sub=="English") echo "selected"; ?>>English</option>
<option value="Setswana" <?php if($sub=="Setswana") echo "selected"; ?>>Setswana</option>
<option value="Geography" <?php if($sub=="Geography") echo "selected"; ?>>Geography</option>
<option value="French" <?php if($sub=="French") echo "selected"; ?>>French</option>
<option value="Accounting" <?php if($sub=="Accounting") echo "selected"; ?>>Accounting</option>
<option value="English Literature" <?php if($sub=="English Literature") echo "selected"; ?>>English Literature</option>
<option value="Chemistry" <?php if($sub=="Chemistry") echo "selected"; ?>>Chemistry</option>
<option value="Physics" <?php if($sub=="Physics") echo "selected"; ?>>Physics</option>
<option value="Computer Science" <?php if($sub=="Computer Science") echo "selected"; ?>>Computer Science</option>
<option value="Biology" <?php if($sub=="Biology") echo "selected"; ?>>Biology</option>
</select>

<select name="grade[]">
<option value="">-- Select Grade --</option>
<option value="A*" <?php if($grade=="A*") echo "selected"; ?>>A*</option>
<option value="A" <?php if($grade=="A") echo "selected"; ?>>A</option>
<option value="B" <?php if($grade=="B") echo "selected"; ?>>B</option>
<option value="C" <?php if($grade=="C") echo "selected"; ?>>C</option>
<option value="D" <?php if($grade=="D") echo "selected"; ?>>D</option>
<option value="E" <?php if($grade=="E") echo "selected"; ?>>E</option>
<option value="F" <?php if($grade=="F") echo "selected"; ?>>F</option>
</select>
<br><br>
<?php } ?>
<?php } ?>

<!-- STEP 8 -->
<?php if($step==8){ ?>
<h3>Financial Information</h3>

<label>Are you sponsored?</label>
<select name="sponsored" onchange="toggleSponsor(this.value)">
<option value="">Select</option>
<option value="Yes" <?php if(($form['sponsored'] ?? '')=="Yes") echo "selected"; ?>>Yes</option>
<option value="No" <?php if(($form['sponsored'] ?? '')=="No") echo "selected"; ?>>No</option>
</select>

<div id="sponsorDetails" style="display:<?php echo (($form['sponsored'] ?? '')=='Yes') ? 'block' : 'none'; ?>;">

<label>Select Sponsor</label>
<select name="sponsor_name">
<option value="">-- Select Sponsor --</option>

<option value="Government of Botswana" <?php if(($form['sponsor_name'] ?? '')=="Government of Botswana") echo "selected"; ?>>Government of Botswana</option>

<option value="Private Sponsor" <?php if(($form['sponsor_name'] ?? '')=="Private Sponsor") echo "selected"; ?>>Private Sponsor</option>

<option value="Company Sponsor" <?php if(($form['sponsor_name'] ?? '')=="Company Sponsor") echo "selected"; ?>>Company Sponsor</option>

<option value="Other" <?php if(($form['sponsor_name'] ?? '')=="Other") echo "selected"; ?>>Other</option>
</select>

<br><br>

<a href="#" onclick="showManualSponsor(); return false;">
My sponsor does not appear in the list – enter manually
</a>

<div id="manualSponsor" style="display:<?php echo (($form['manual_sponsor'] ?? '')!='') ? 'block' : 'none'; ?>; margin-top:10px;">

<label>Sponsor Name</label>
<input name="manual_sponsor" value="<?php echo $form['manual_sponsor'] ?? ''; ?>">

<label>Contact Info</label>
<input name="sponsor_contact" value="<?php echo $form['sponsor_contact'] ?? ''; ?>">

</div>

</div>

<script>
function toggleSponsor(val){
    document.getElementById("sponsorDetails").style.display = (val === "Yes") ? "block" : "none";
}

function showManualSponsor(){
    document.getElementById("manualSponsor").style.display = "block";
}
</script>

<?php } ?>

<!-- STEP 9 -->
<?php if($step==9){ ?>
<h3>Employment</h3>

<label>Do you have work experience?</label>
<select name="employment" onchange="toggleEmployment(this.value)">
<option value="">Select</option>
<option value="Yes" <?php if(($form['employment'] ?? '')=="Yes") echo "selected"; ?>>Yes</option>
<option value="No" <?php if(($form['employment'] ?? '')=="No") echo "selected"; ?>>No</option>
</select>

<div id="employmentDetails" style="display:<?php echo (($form['employment'] ?? '')=='Yes') ? 'block' : 'none'; ?>;">

<button type="button" onclick="addJob()">+ Add Employment</button>

<div id="jobs">

<?php 
$companies = $form['company'] ?? [];
$positions = $form['position'] ?? [];
$years     = $form['years'] ?? [];

if(!empty($companies)){
    foreach($companies as $i => $c){
?>

<div>
    <label>Company Name</label>
    <input name="company[]" value="<?php echo $c; ?>">

    <label>Position</label>
    <input name="position[]" value="<?php echo $positions[$i] ?? ''; ?>">

    <label>Years Worked</label>
    <input name="years[]" value="<?php echo $years[$i] ?? ''; ?>">

    <button type="button" onclick="this.parentElement.remove()">Remove</button>
    <hr>
</div>

<?php 
    }
}
?>

</div>
</div>

<script>
function toggleEmployment(val){
    document.getElementById("employmentDetails").style.display = (val === "Yes") ? "block" : "none";
}

function addJob(){
    let div = document.createElement("div");

    div.innerHTML = `
        <label>Company Name</label>
        <input name="company[]">

        <label>Position</label>
        <input name="position[]">

        <label>Years Worked</label>
        <input name="years[]">

        <button type="button" onclick="this.parentElement.remove()">Remove</button>
        <hr>
    `;

    document.getElementById("jobs").appendChild(div);
}
</script>

<?php } ?>

<!-- STEP 10 -->
 <?php if($step==10){ ?>
<h3>Additional Information</h3>

<label>Are you interested in university accommodation?</label>
<select name="accommodation">
<option value="">Select</option>
<option value="Yes" <?php if(($form['accommodation'] ?? '')=="Yes") echo "selected"; ?>>Yes</option>
<option value="No" <?php if(($form['accommodation'] ?? '')=="No") echo "selected"; ?>>No</option>
</select>

<?php } ?>

<!-- STEP 11 -->
<?php if($step==11){ ?>
<h3>Documentation</h3>

<?php
$docs = $form['docs'] ?? [];
?>

<label>National ID / Passport</label>
<input type="file" name="nid">
<?php if(!empty($docs['nid'])){ ?>
<p class="success">Uploaded: <?php echo $docs['nid']; ?></p>
<?php } ?>

<label>Birth Certificate</label>
<input type="file" name="birth">
<?php if(!empty($docs['birth'])){ ?>
<p class="success">Uploaded: <?php echo $docs['birth']; ?></p>
<?php } ?>

<label>BGCSE Certificate</label>
<input type="file" name="bgcse">
<?php if(!empty($docs['bgcse'])){ ?>
<p class="success">Uploaded: <?php echo $docs['bgcse']; ?></p>
<?php } ?>

<label>Reference Letter</label>
<input type="file" name="reference">
<?php if(!empty($docs['reference'])){ ?>
<p class="success">Uploaded: <?php echo $docs['reference']; ?></p>
<?php } ?>

<label>Other Documents</label>
<input type="file" name="other">
<?php if(!empty($docs['other'])){ ?>
<p class="success">Uploaded: <?php echo $docs['other']; ?></p>
<?php } ?>

<?php } ?>

<!-- STEP 12 -->
<?php if($step==12){ ?>
<h3>Declaration</h3>

<label>
<input type="checkbox" name="declaration"> 
I hereby declare that all the information submitted by me in this application form is correct...
</label>

<br><br>

<!-- VERIFY BUTTON -->
<button type="button" onclick="verifyApplication()" style="background:#555;">
✔ Verify Application
</button>

<div id="verifyResult" style="margin-top:10px;"></div>

<br><br>

<!-- SUBMIT -->
<button name="submit" onclick="return checkVerified()">
Submit Application
</button>

<?php } ?>

<br><br>

<button name="save" style="background:#2e86de;">💾 Save</button>
<button name="delete" style="background:red;">🗑 Delete Application</button>

</form>
</div>

<!-- VERIFY SCRIPT -->
<script>
function verifyApplication(){

    let errors = [];
    let fields = document.querySelectorAll("input, select");

    fields.forEach(field=>{
        if(field.name && field.type !== "file" && field.type !== "button"){

            if(field.type === "checkbox"){
                if(field.name === "declaration" && !field.checked){
                    errors.push("You must accept declaration");
                }
            }

            else if(field.value.trim() === ""){
                field.style.border = "2px solid red";
                errors.push(field.name + " required");
            } else {
                field.style.border = "1px solid #ccc";
            }
        }
    });

    let box = document.getElementById("verifyResult");

    if(errors.length > 0){
        box.innerHTML = `<p class="error">Fix highlighted fields before submitting</p>`;
    } else {
        box.innerHTML = `<p class="success">✔ Application Validated</p>`;
    }
}
</script>

<script>
function goStep(step){
    document.getElementById("go_to_step").value = step;
    document.getElementById("mainForm").submit();
}
</script>

<script>
let verified = false;

function verifyApplication(){

    let fields = document.querySelectorAll("#mainForm input, #mainForm select");

    verified = true;

    fields.forEach(f => {

        // ignore hidden, buttons, files
        if(f.type === "hidden" || f.type === "button" || f.type === "file") return;

        // ignore fields not visible (other steps)
        if(f.offsetParent === null) return;

        // ignore empty optional arrays (like company[])
        if(f.name && f.name.includes("[]") && f.value.trim() === "") return;

        // checkbox (only declaration matters)
        if(f.type === "checkbox"){
            if(f.name === "declaration" && !f.checked){
                verified = false;
            }
        }

        else if(f.value.trim() === ""){
            verified = false;
            f.style.border = "2px solid red";
        } else {
            f.style.border = "1px solid #ccc";
        }

    });

    document.getElementById("verifyResult").innerHTML =
        verified
        ? "<p class='success'>✔ Application Validated</p>"
        : "<p class='error'>Complete all required fields</p>";
}

function checkVerified(){
    if(!verified){
        alert("Verify application first");
        return false;
    }
    return confirm("Submit application? You cannot edit after.");
}
</script>
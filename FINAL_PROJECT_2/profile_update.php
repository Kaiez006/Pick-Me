<?php
session_start();

$servername = 'MSI\SQLEXPRESS';
$connectionOptions = [
    "Database" => "DLSU",
    "UID" => "",
    "PWD" => ""
];

$connect = sqlsrv_connect($servername, $connectionOptions);
if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

if (!isset($_SESSION['Acc_No'])) {
    header("Location: login.html");
    exit();
}

$acc_no = $_SESSION['Acc_No'];
$fname = $_POST['fname'] ?? '';
$lname = $_POST['lname'] ?? '';
$mobile = $_POST['mobile'] ?? '';
$city = $_POST['city'] ?? '';
$preferred_format = $_POST['preferred_format'] ?? '';
$skill_level = $_POST['skill_level'] ?? '';

// 1. Update Personal Details
$sql1 = "UPDATE pickme_details
         SET first_name = '$fname', last_name = '$lname', mobile_no = '$mobile', city = '$city'
         WHERE Acc_No = '$acc_no'";
$result1 = sqlsrv_query($connect, $sql1);
if ($result1 === false) {
    die(print_r(sqlsrv_errors(), true));
}

// 2. Update Skill Level & Preferred Pickleball Category
$sql2 = "UPDATE pickme_role_info
         SET skill_level = '$skill_level', preferred_format = '$preferred_format'
         WHERE Acc_No = '$acc_no'";
$result2 = sqlsrv_query($connect, $sql2);
if ($result2 === false) {
    die(print_r(sqlsrv_errors(), true));
}

// 3. Optional New Avatar Upload
$destination = "UPLOADS/";
if (!is_dir($destination)) {
    mkdir($destination, 0777, true);
}

if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
    $filename = basename($_FILES['image']['name']);
    $targetfilepath = $destination . $filename;
    $ALLOWFILE = array('jpg', 'jpeg', 'png', 'jfif');
    $filetype = strtolower(pathinfo($targetfilepath, PATHINFO_EXTENSION));

    if (in_array($filetype, $ALLOWFILE)) {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetfilepath)) {
            $checkImg = sqlsrv_query($connect, "SELECT Upload_No FROM pickme_images WHERE Acc_No = '$acc_no'");
            $hasImg = sqlsrv_fetch_array($checkImg, SQLSRV_FETCH_ASSOC);

            if ($hasImg) {
                $sql3 = "UPDATE pickme_images
                         SET FILENAME = '$filename', FILEPATH = '$targetfilepath', DATE_UPLOADED = GETDATE()
                         WHERE Acc_No = '$acc_no'";
            } else {
                $sql3 = "INSERT INTO pickme_images (FILENAME, FILEPATH, DATE_UPLOADED, Acc_No)
                         VALUES ('$filename', '$targetfilepath', GETDATE(), '$acc_no')";
            }
            sqlsrv_query($connect, $sql3);
            $_SESSION['avatar'] = $targetfilepath;
        }
    }
}

// Sync Session Values
$_SESSION['fname'] = $fname;
$_SESSION['lname'] = $lname;
$_SESSION['city'] = $city;
$_SESSION['skill_level'] = $skill_level;

header("Location: profile.php");
exit();
?>
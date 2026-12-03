<?php
$servername = 'MSI\SQLEXPRESS';
$connectionOptions = [
    "Database" => "DLSU",
    "UID" => "",
    "PWD" => ""
];

// Establish SQL Server connection
$connect = sqlsrv_connect($servername, $connectionOptions);
if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

// 1) Account Credentials & Role
$role = $_POST['role'] ?? 'Player';
$email = $_POST['email'] ?? '';
$password = $_POST['pass'] ?? '';

// Check if an account with this email already exists
$sqlCheck = "SELECT Acc_No FROM pickme_accounts WHERE email = '$email'";
$resCheck = sqlsrv_query($connect, $sqlCheck);
if ($resCheck === false) {
    die(print_r(sqlsrv_errors(), true));
}

if (sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC)) {
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Account Already Created</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: #161817;
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
    }
    .bubbly-font, h1 { font-family: 'Fredoka', cursive, sans-serif; }
    .card-white {
      background: #ffffff; border: 1.5px solid #161817; border-radius: 32px;
      padding: 2.75rem 2.25rem; max-width: 540px; width: 100%;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07); text-align: center;
    }
    .error-pill-badge {
      display: inline-flex; align-items: center; gap: 0.45rem;
      background-color: #fee2e2; color: #b91c1c; border: 1.5px solid #b91c1c;
      border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem;
      font-weight: 700; text-transform: uppercase;
    }
    .btn-neon-cta {
      background-color: #bfff00; color: #161817; border: 1.5px solid #161817;
      border-radius: 999px; padding: 0.75rem 1.75rem; font-weight: 700;
      box-shadow: 0 5px 0 #161817; text-decoration: none;
    }
    .btn-pill-outline {
      background-color: #ffffff; color: #161817; border: 1.5px solid #161817;
      border-radius: 999px; padding: 0.75rem 1.5rem; font-weight: 600; text-decoration: none;
    }
  </style>
</head>
<body class="px-3 py-5">
  <div class="card-white">
    <span class="error-pill-badge bubbly-font mb-3">
      <i class="fa-solid fa-circle-exclamation"></i> Duplicate Account
    </span>
    <h1 class="h2 fw-bold mb-2">Account Already Created</h1>
    <p class="text-muted mb-4">
      An account with the email <strong><?php echo htmlspecialchars($email); ?></strong> is already created. Please log in or register using a different email address.
    </p>
    <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
      <a href="login.html" class="btn btn-neon-cta bubbly-font">Log In Now</a>
      <a href="register.html" class="btn btn-pill-outline bubbly-font">Try Another Email</a>
    </div>
  </div>
</body>
</html>
<?php
    exit();
}

// 2) Personal Details
$fname = $_POST['fname'] ?? '';
$lname = $_POST['lname'] ?? '';
$mobile = $_POST['mobile'] ?? '';
$city = $_POST['city'] ?? '';

// 3) Pickleball / Facility Profile & File Upload
$skill_level = ($role === 'Admin') ? '' : ($_POST['skill_level'] ?? '');
$facility_name = $_POST['facility_name'] ?? '';

// Insert into pickme_accounts (Primary Table)
$sql = "INSERT INTO pickme_accounts (email, pass, role)
        VALUES ('$email', '$password', '$role')";
$result = sqlsrv_query($connect, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}

// Retrieve newly generated Acc_No primary key
$sqlpk = "SELECT MAX(Acc_No) AS Acc_ID FROM pickme_accounts";
$resultpk = sqlsrv_query($connect, $sqlpk);
if ($resultpk === false) {
    die(print_r(sqlsrv_errors(), true));
}
$pkarray = sqlsrv_fetch_array($resultpk, SQLSRV_FETCH_ASSOC);
$accountnumber = $pkarray['Acc_ID'];

// Insert into pickme_details (Foreign Key: Acc_No)
$sql1 = "INSERT INTO pickme_details (first_name, last_name, mobile_no, city, Acc_No)
         VALUES ('$fname', '$lname', '$mobile', '$city', '$accountnumber')";
$result1 = sqlsrv_query($connect, $sql1);
if ($result1 === false) {
    die(print_r(sqlsrv_errors(), true));
}

// Insert into pickme_role_info (Foreign Key: Acc_No)
$sql2 = "INSERT INTO pickme_role_info (skill_level, facility_name, Acc_No)
         VALUES ('$skill_level', '$facility_name', '$accountnumber')";
$result2 = sqlsrv_query($connect, $sql2);
if ($result2 === false) {
    die(print_r(sqlsrv_errors(), true));
}

// Handle ID / Profile Image Upload into pickme_images
$destination = "UPLOADS/";
if (!is_dir($destination)) {
    mkdir($destination, 0777, true);
}

if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
    $filename = basename($_FILES['image']['name']);
    $targetfilepath = $destination . $filename;
    $ALLOWFILE = array('jpg', 'png', 'pdf', 'jpeg', 'jfif');
    $filetype = strtolower(pathinfo($targetfilepath, PATHINFO_EXTENSION));

    if (in_array($filetype, $ALLOWFILE)) {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetfilepath)) {
            $sql3 = "INSERT INTO pickme_images (FILENAME, FILEPATH, DATE_UPLOADED, Acc_No)
                     VALUES ('$filename', '$targetfilepath', GETDATE(), '$accountnumber')";
            $result3 = sqlsrv_query($connect, $sql3);
            if ($result3 === false) {
                die(print_r(sqlsrv_errors(), true));
            }
        }
    } else {
        die("Invalid file format. Only JPG, JPEG, PNG, PDF, and JFIF are allowed. <a href='register.html'>Go Back</a>");
    }
}


header("Location: success.php?accid=" . $accountnumber);
exit();
?>
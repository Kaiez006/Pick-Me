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

$email = trim($_POST['email'] ?? '');
$pass = $_POST['pass'] ?? '';

$sql = "SELECT a.Acc_No, a.email, a.role, d.first_name, d.last_name
        FROM pickme_accounts a
        LEFT JOIN pickme_details d ON a.Acc_No = d.Acc_No
        WHERE a.email = ? AND a.pass = ?";
$res = sqlsrv_query($connect, $sql, [$email, $pass]);
if ($res === false) {
    die(print_r(sqlsrv_errors(), true));
}

$user = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if ($user) {
    $_SESSION['Acc_No'] = $user['Acc_No'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';

    if ($user['role'] === 'Admin') {
        header("Location: manager_dashboard.php");
    } else {
        header("Location: courts.php");
    }
    exit();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Invalid Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: #161817;
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; display: flex; flex-direction: column;
    }
    .bubbly-font, .brand-font, h1 { font-family: 'Fredoka', cursive, sans-serif; }
    .navbar-pill-wrapper { padding-top: 1.35rem; padding-left: 1rem; padding-right: 1rem; }
    .navbar-glass-pill {
      max-width: 1080px; margin: 0 auto; background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.85);
      border-radius: 999px; padding: 0.45rem 0.65rem 0.45rem 1.25rem;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
    }
    .btn-pill-dark {
      background-color: #161817; color: #ffffff; border: 1.5px solid #161817;
      border-radius: 999px; padding: 0.45rem 1.25rem; font-size: 0.88rem; font-weight: 600;
      text-decoration: none;
    }
    .error-wrapper {
      flex: 1; display: flex; align-items: center; justify-content: center;
      padding: 2.5rem 1.25rem;
    }
    .card-white {
      background: #ffffff; border: 1.5px solid #161817; border-radius: 32px;
      padding: 2.75rem 2.25rem; max-width: 520px; width: 100%;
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
<body>
  <div class="navbar-pill-wrapper">
    <nav class="navbar navbar-glass-pill">
      <div class="container-fluid px-0">
        <a class="navbar-brand d-flex align-items-center gap-2 text-dark" href="frontpage.html">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="background-color: #bfff00; border: 1.5px solid #161817; width: 32px; height: 32px;">
            <i class="fa-solid fa-table-tennis-paddle-ball" style="font-size: 0.85rem;"></i>
          </span>
          <span class="brand-font fs-5 fw-bold">PICK ME</span>
        </a>
        <a href="frontpage.html" class="btn-pill-dark bubbly-font">Front Page</a>
      </div>
    </nav>
  </div>

  <main class="error-wrapper">
    <div class="card-white">
      <span class="error-pill-badge bubbly-font mb-3">
        <i class="fa-solid fa-triangle-exclamation"></i> Authentication Failed
      </span>
      <h1 class="h2 fw-bold mb-2">Invalid Email or Password</h1>
      <p class="text-muted mb-4">
        The email address or password you entered did not match our records. Double-check your credentials and try again.
      </p>
      <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
        <a href="login.html" class="btn btn-neon-cta bubbly-font">Try Again</a>
        <a href="register.html" class="btn btn-pill-outline bubbly-font">Create Account</a>
      </div>
    </div>
  </main>
</body>
</html>
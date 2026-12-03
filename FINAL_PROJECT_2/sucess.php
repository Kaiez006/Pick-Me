<?php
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

$account = $_GET['accid'] ?? '';
if ($account === '') {
    $sqlA = "SELECT MAX(Acc_No) AS ACCNO FROM pickme_accounts";
    $answer = sqlsrv_query($connect, $sqlA);
    $row = sqlsrv_fetch_array($answer, SQLSRV_FETCH_ASSOC);
    $account = $row['ACCNO'] ?? '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Account Created Successfully</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: #161817;
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
    }
    .bubbly-font, h1, legend { font-family: 'Fredoka', cursive, sans-serif; }
    .card-white {
      background: #ffffff; border: 1.5px solid #161817; border-radius: 32px;
      padding: 2.5rem; max-width: 620px; width: 100%;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .neon-pill-badge {
      display: inline-flex; align-items: center; gap: 0.45rem;
      background-color: #bfff00; color: #161817; border: 1.5px solid #161817;
      border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem;
      font-weight: 700; text-transform: uppercase;
    }
    .form-control-clean {
      background-color: #fafafa; border: 1.5px solid #d4d4d8;
      border-radius: 14px; padding: 0.75rem 1rem;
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
    <div class="text-center mb-4">
      <span class="neon-pill-badge bubbly-font mb-2">
        <i class="fa-solid fa-circle-check"></i> Registration Complete
      </span>
      <h1 class="h3 fw-bold mt-2">Account created successfully. Your registration number is <?php echo htmlspecialchars($account); ?>.</h1>
    </div>

    <fieldset class="p-3 rounded-4 mb-4" style="background: #fafafa; border: 1.5px solid #d4d4d8;">
      <legend class="fs-6 fw-bold text-uppercase px-2">Search Record</legend>
      <form method="GET" action="search.php" class="row g-2 align-items-center">
        <div class="col-12">
          <label class="small fw-bold text-muted text-uppercase">Input Registration Number here:</label>
        </div>
        <div class="col-sm-8">
          <input type="number" name="accid" id="accid" class="form-control form-control-clean" value="<?php echo htmlspecialchars($account); ?>" required>
        </div>
        <div class="col-sm-4 d-grid">
          <button type="submit" class="btn btn-neon-cta bubbly-font">Search User</button>
        </div>
      </form>
    </fieldset>

    <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
      <a href="login.html" class="btn btn-neon-cta bubbly-font text-center">Proceed to Log In</a>
      <a href="allrecords.php" class="btn btn-pill-outline bubbly-font text-center">View All Accounts</a>
    </div>
  </div>
</body>
</html>
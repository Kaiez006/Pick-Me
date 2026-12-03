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

$ACC_ID = $_GET['accid'] ?? '';

$sql = "SELECT a.Acc_No, a.role, a.email,
               d.first_name, d.last_name, d.mobile_no, d.city,
               r.skill_level, r.facility_name,
               i.FILEPATH
        FROM pickme_accounts a
        LEFT JOIN pickme_details d ON a.Acc_No = d.Acc_No
        LEFT JOIN pickme_role_info r ON a.Acc_No = r.Acc_No
        LEFT JOIN pickme_images i ON a.Acc_No = i.Acc_No
        WHERE a.Acc_No = '$ACC_ID'";

$answer = sqlsrv_query($connect, $sql);
if ($answer === false) {
    die(print_r(sqlsrv_errors(), true));
}
$row = sqlsrv_fetch_array($answer, SQLSRV_FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | User Record</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: #161817;
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; display: flex; align-items: center; justify-content: center;
    }
    .bubbly-font, h1, legend { font-family: 'Fredoka', cursive, sans-serif; }
    .card-white {
      background: #ffffff; border: 1.5px solid #161817; border-radius: 32px;
      padding: 2.5rem; max-width: 650px; width: 100%;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .form-label-clean {
      font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #525553;
    }
    .form-control-clean {
      background-color: #fafafa; border: 1.5px solid #d4d4d8;
      border-radius: 14px; padding: 0.7rem 1rem;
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
    <h1 class="h2 fw-bold mb-3">User Record</h1>

    <?php if ($row): ?>
      <?php if (!empty($row['FILEPATH'])): ?>
        <div class="mb-3">
          <img src="<?php echo htmlspecialchars($row['FILEPATH']); ?>" alt="Profile Picture" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid #161817;">
        </div>
      <?php endif; ?>

      <fieldset class="mb-4">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label form-label-clean">Account Number:</label>
            <input type="number" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['Acc_No']); ?>" readonly>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Account Role:</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['role']); ?>" readonly>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">First Name:</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['first_name']); ?>" readonly>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Last Name:</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['last_name']); ?>" readonly>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Mobile No.:</label>
            <input type="tel" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['mobile_no']); ?>" readonly>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">City:</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['city']); ?>" readonly>
          </div>
          <div class="col-12">
            <label class="form-label form-label-clean"><?php echo ($row['role'] === 'Admin') ? 'Managed Facility:' : 'Skill Level:'; ?></label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars(($row['role'] === 'Admin') ? $row['facility_name'] : $row['skill_level']); ?>" readonly>
          </div>
        </div>
      </fieldset>
    <?php else: ?>
      <p class="text-danger fw-bold">No account record found for Account Number #<?php echo htmlspecialchars($ACC_ID); ?>.</p>
    <?php endif; ?>

    <div class="d-flex gap-3">
      <a href="allrecords.php" class="btn btn-neon-cta bubbly-font">All Records</a>
      <a href="login.html" class="btn btn-pill-outline bubbly-font">Log In</a>
    </div>
  </div>
</body>
</html>
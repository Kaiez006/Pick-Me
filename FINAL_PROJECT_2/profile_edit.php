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

$sql = "SELECT d.first_name, d.last_name, d.mobile_no, d.city,
               r.skill_level, r.preferred_format
        FROM pickme_details d
        LEFT JOIN pickme_role_info r ON d.Acc_No = r.Acc_No
        WHERE d.Acc_No = '$acc_no'";
$res = sqlsrv_query($connect, $sql);
$row = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Edit Player Profile</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    :root {
      --surface-white: #ffffff; --surface-soft: #fafafa;
      --ink-dark: #161817; --ink-muted: #525553; --neon-green: #bfff00;
      --border-subtle: rgba(22, 24, 23, 0.12);
    }
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: var(--ink-dark);
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; display: flex; flex-direction: column;
    }
    .bubbly-font, .brand-font, h1 { font-family: 'Fredoka', cursive, sans-serif; }
    .navbar-pill-wrapper { padding-top: 1.35rem; position: sticky; top: 0; z-index: 30; padding-left: 1rem; padding-right: 1rem; }
    .navbar-glass-pill {
      max-width: 1080px; margin: 0 auto; background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.85);
      border-radius: 999px; padding: 0.45rem 0.65rem 0.45rem 1.25rem;
    }
    .navbar-glass-pill .nav-link { color: var(--ink-dark); font-weight: 700; font-size: 0.88rem; padding: 0.35rem 0.75rem; border-radius: 999px; }
    .navbar-glass-pill .nav-link.active { background-color: var(--neon-green); border: 1px solid var(--ink-dark); }
    .nav-toggle-checkbox { display: none; }
    .btn-pill-dark { background-color: var(--ink-dark); color: #ffffff; border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.25rem; font-size: 0.88rem; font-weight: 600; }
    .page-wrapper { max-width: 780px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white {
      background-color: var(--surface-white); border: 1.5px solid var(--ink-dark);
      border-radius: 32px; padding: 2.5rem 2.25rem;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .neon-pill-badge { display: inline-flex; align-items: center; gap: 0.45rem; background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }
    .form-label-clean { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 0.4rem; }
    .form-control-clean, .form-select-clean { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 14px; padding: 0.75rem 1rem; }
    .btn-neon-cta { background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.85rem 2rem; font-weight: 700; box-shadow: 0 6px 0 var(--ink-dark); }
    .btn-pill-outline { background-color: #ffffff; color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.85rem 1.75rem; font-weight: 600; text-decoration: none; }
    .footer-monotone { border-top: 1px solid var(--border-subtle); max-width: 960px; width: 100%; margin: 0 auto; padding: 1.75rem 1.25rem 2.25rem; }
    @media (max-width: 991px) {
      .navbar-glass-pill { border-radius: 24px; }
      .nav-toggle-checkbox:checked ~ .navbar-collapse { display: block; }
    }
  </style>
</head>
<body>

  <div class="navbar-pill-wrapper">
    <nav class="navbar navbar-expand-lg navbar-glass-pill">
      <div class="container-fluid px-0">
        <a class="navbar-brand d-flex align-items-center gap-2 text-dark" href="courts.php">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); width: 32px; height: 32px;">
            <i class="fa-solid fa-table-tennis-paddle-ball" style="font-size: 0.85rem;"></i>
          </span>
          <span class="brand-font fs-5 fw-bold">PICK ME</span>
        </a>

        <input type="checkbox" id="navToggle" class="nav-toggle-checkbox">
        <label for="navToggle" class="navbar-toggler border-0 mb-0" style="cursor: pointer;">
          <span class="navbar-toggler-icon"></span>
        </label>

        <div class="collapse navbar-collapse" id="mainNav">
          <ul class="navbar-nav mx-auto gap-1 gap-lg-2 align-items-center my-3 my-lg-0">
            <li class="nav-item"><a class="nav-link" href="courts.html">Search Courts</a></li>
            <li class="nav-item"><a class="nav-link" href="courts.php">All Venues &amp; Courts</a></li>
            <li class="nav-item"><a class="nav-link" href="openplay.php">Open Play</a></li>
            <li class="nav-item"><a class="nav-link" href="my_dashboard.php">My Bookings</a></li>
            <li class="nav-item"><a class="nav-link active" href="profile.php">Profile</a></li>
            <?php if (($_SESSION['role'] ?? '') === 'Admin'): ?>
              <li class="nav-item"><a class="nav-link" href="manager_dashboard.php">Manager Panel</a></li>
            <?php endif; ?>
          </ul>
          <div class="text-center">
            <a href="logout.php" class="btn btn-pill-dark bubbly-font">Logout</a>
          </div>
        </div>
      </div>
    </nav>
  </div>

  <main class="page-wrapper">
    <div class="card-white">
      <span class="neon-pill-badge bubbly-font mb-2">
        <i class="fa-solid fa-pen-to-square"></i> Profile Setup &amp; Update
      </span>
      <h1 class="h2 fw-bold mt-2 mb-4">Update Your Details</h1>

      <form action="profile_update.php" method="POST" enctype="multipart/form-data">
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label form-label-clean">First Name *</label>
            <input type="text" name="fname" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['first_name'] ?? ''); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Last Name *</label>
            <input type="text" name="lname" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['last_name'] ?? ''); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Mobile Number *</label>
            <input type="tel" name="mobile" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['mobile_no'] ?? ''); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">City *</label>
            <input type="text" name="city" class="form-control form-control-clean" value="<?php echo htmlspecialchars($row['city'] ?? ''); ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Skill Level</label>
            <select name="skill_level" class="form-select form-select-clean">
              <option value="Beginner (2.0–2.5)" <?php echo (($row['skill_level'] ?? '') === 'Beginner (2.0–2.5)') ? 'selected' : ''; ?>>Beginner (2.0–2.5)</option>
              <option value="Intermediate (3.0–3.5)" <?php echo (($row['skill_level'] ?? '') === 'Intermediate (3.0–3.5)') ? 'selected' : ''; ?>>Intermediate (3.0–3.5)</option>
              <option value="Advanced (4.0+)" <?php echo (($row['skill_level'] ?? '') === 'Advanced (4.0+)') ? 'selected' : ''; ?>>Advanced (4.0+)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Preferred Pickleball Category</label>
            <select name="preferred_format" class="form-select form-select-clean">
              <option value="Open Play Doubles" <?php echo (($row['preferred_format'] ?? '') === 'Open Play Doubles') ? 'selected' : ''; ?>>Open Play Doubles</option>
              <option value="Mixed Doubles" <?php echo (($row['preferred_format'] ?? '') === 'Mixed Doubles') ? 'selected' : ''; ?>>Mixed Doubles</option>
              <option value="Singles" <?php echo (($row['preferred_format'] ?? '') === 'Singles') ? 'selected' : ''; ?>>Singles</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label form-label-clean">Upload New Profile Picture (Optional)</label>
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.jfif" class="form-control form-control-clean">
          </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
          <a href="profile.php" class="btn btn-pill-outline bubbly-font text-center">Cancel</a>
          <button type="submit" class="btn btn-neon-cta bubbly-font">Save Changes</button>
        </div>
      </form>
    </div>
  </main>

  <footer class="footer-monotone d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-2">
      <span class="brand-font fs-4 fw-bold text-dark">PICK ME</span>
      <span class="small text-muted ms-2">&copy; 2026 Pickleball Court Booking &amp; Open Play</span>
    </div>
  </footer>
</body>
</html>
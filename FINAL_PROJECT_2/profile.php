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

$sql = "SELECT a.Acc_No, a.email, a.role,
               d.first_name, d.last_name, d.mobile_no, d.city,
               r.skill_level, r.facility_name, r.preferred_format,
               i.FILEPATH
        FROM pickme_accounts a
        LEFT JOIN pickme_details d ON a.Acc_No = d.Acc_No
        LEFT JOIN pickme_role_info r ON a.Acc_No = r.Acc_No
        LEFT JOIN pickme_images i ON a.Acc_No = i.Acc_No
        WHERE a.Acc_No = '$acc_no'";
$res = sqlsrv_query($connect, $sql);
$profile = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | My Profile</title>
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
    .info-box { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 16px; padding: 1rem 1.25rem; }
    .btn-neon-cta { background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.8rem 2rem; font-weight: 700; box-shadow: 0 6px 0 var(--ink-dark); text-decoration: none; }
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
      <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
          <?php if (!empty($profile['FILEPATH'])): ?>
            <img src="<?php echo htmlspecialchars($profile['FILEPATH']); ?>" alt="Profile Picture" style="width: 84px; height: 84px; border-radius: 50%; object-fit: cover; border: 2px solid #161817;">
          <?php else: ?>
            <div class="d-flex align-items-center justify-content-center rounded-circle" style="width: 84px; height: 84px; background: var(--neon-green); border: 2px solid #161817;">
              <i class="fa-solid fa-user fs-2"></i>
            </div>
          <?php endif; ?>
          <div>
            <span class="neon-pill-badge bubbly-font mb-1">Account #<?php echo htmlspecialchars($profile['Acc_No']); ?> &bull; <?php echo htmlspecialchars($profile['role']); ?></span>
            <h1 class="h2 fw-bold mb-0"><?php echo htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']); ?></h1>
            <span class="small text-muted"><?php echo htmlspecialchars($profile['email']); ?></span>
          </div>
        </div>
        <a href="profile_edit.php" class="btn btn-neon-cta bubbly-font text-center">Edit Profile</a>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <div class="info-box">
            <span class="small fw-bold text-uppercase text-muted d-block">Mobile Number</span>
            <strong class="fs-6"><?php echo htmlspecialchars($profile['mobile_no'] ?? 'Not set'); ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="info-box">
            <span class="small fw-bold text-uppercase text-muted d-block">City</span>
            <strong class="fs-6"><?php echo htmlspecialchars($profile['city'] ?? 'Not set'); ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="info-box">
            <span class="small fw-bold text-uppercase text-muted d-block">Skill Level</span>
            <strong class="fs-6"><?php echo htmlspecialchars($profile['skill_level'] ?? 'Not set'); ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="info-box">
            <span class="small fw-bold text-uppercase text-muted d-block">Preferred Category / Facility</span>
            <strong class="fs-6"><?php echo htmlspecialchars($profile['preferred_format'] ?: ($profile['facility_name'] ?: 'Doubles / Open Play')); ?></strong>
          </div>
        </div>
      </div>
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
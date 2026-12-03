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

$court_id = $_GET['court_id'] ?? '';
$selected_date = $_GET['date'] ?? date('Y-m-d');

$sql = "SELECT c.court_id, c.court_name, c.surface_type, c.hourly_rate,
               v.venue_name, v.city, v.address, v.court_environment, v.open_time, v.close_time
        FROM pickme_courts c
        INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
        WHERE c.court_id = '$court_id'";
$res = sqlsrv_query($connect, $sql);
$court = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if (!$court) {
    die("Court not found. <a href='courts.php'>Back to Courts</a>");
}

// Fetch already booked or blocked slots for that court & date
$sqlTaken = "SELECT start_time, end_time, 'Booked' AS slot_type
             FROM pickme_bookings
             WHERE court_id = '$court_id' AND booking_date = '$selected_date' AND status <> 'Cancelled'
             UNION ALL
             SELECT start_time, end_time, reason AS slot_type
             FROM pickme_blocked_hours
             WHERE court_id = '$court_id' AND block_date = '$selected_date'";
$resTaken = sqlsrv_query($connect, $sqlTaken);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Reserve Court Slot</title>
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
    .bubbly-font, .brand-font, h1, h2, legend { font-family: 'Fredoka', cursive, sans-serif; }
    .navbar-pill-wrapper { padding-top: 1.35rem; position: sticky; top: 0; z-index: 30; padding-left: 1rem; padding-right: 1rem; }
    .navbar-glass-pill {
      max-width: 1080px; margin: 0 auto; background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.85);
      border-radius: 999px; padding: 0.45rem 0.65rem 0.45rem 1.25rem;
    }
    .navbar-glass-pill .nav-link { color: var(--ink-dark); font-weight: 700; font-size: 0.88rem; padding: 0.35rem 0.75rem; border-radius: 999px; }
    .nav-toggle-checkbox { display: none; }
    .btn-pill-dark { background-color: var(--ink-dark); color: #ffffff; border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.25rem; font-size: 0.88rem; font-weight: 600; }
    .page-wrapper { max-width: 820px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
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
            <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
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
        <i class="fa-solid fa-calendar-check"></i> Private Court Rental
      </span>
      <h1 class="h2 fw-bold mt-2 mb-1"><?php echo htmlspecialchars($court['venue_name'] . ' — ' . $court['court_name']); ?></h1>
      <p class="small text-muted mb-4">
        <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($court['address'] . ', ' . $court['city']); ?>
        &bull; <strong><?php echo htmlspecialchars($court['court_environment']); ?></strong>
        &bull; Rate: <strong>&#8369;<?php echo number_format((float)$court['hourly_rate'], 2); ?> / hr</strong>
      </p>

      <div class="p-3 rounded-4 mb-4" style="background: #fafafa; border: 1.5px solid #d4d4d8;">
        <strong class="small text-uppercase d-block mb-1">Unavailable Windows on <?php echo htmlspecialchars($selected_date); ?>:</strong>
        <?php
        $takenItems = [];
        while ($t = sqlsrv_fetch_array($resTaken, SQLSRV_FETCH_ASSOC)) {
            $sT = ($t['start_time'] instanceof DateTime) ? $t['start_time']->format('g:i A') : '';
            $eT = ($t['end_time'] instanceof DateTime) ? $t['end_time']->format('g:i A') : '';
            $takenItems[] = $sT . ' – ' . $eT . ' (' . htmlspecialchars($t['slot_type']) . ')';
        }
        echo count($takenItems) > 0
            ? '<span class="small text-danger fw-bold">' . implode(' | ', $takenItems) . '</span>'
            : '<span class="small text-success fw-bold">All operating hours are currently open on this date!</span>';
        ?>
      </div>

      <form action="book_process.php" method="POST">
        <input type="hidden" name="court_id" value="<?php echo $court['court_id']; ?>">
        <input type="hidden" name="hourly_rate" value="<?php echo $court['hourly_rate']; ?>">

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label form-label-clean">Reservation Date *</label>
            <input type="date" name="booking_date" class="form-control form-control-clean" value="<?php echo htmlspecialchars($selected_date); ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Start Time *</label>
            <select name="start_time" class="form-select form-select-clean" required>
              <option value="06:00">06:00 AM</option>
              <option value="07:00">07:00 AM</option>
              <option value="08:00" selected>08:00 AM</option>
              <option value="09:00">09:00 AM</option>
              <option value="10:00">10:00 AM</option>
              <option value="13:00">01:00 PM</option>
              <option value="14:00">02:00 PM</option>
              <option value="15:00">03:00 PM</option>
              <option value="16:00">04:00 PM</option>
              <option value="17:00">05:00 PM</option>
              <option value="18:00">06:00 PM</option>
              <option value="19:00">07:00 PM</option>
              <option value="20:00">08:00 PM</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">End Time *</label>
            <select name="end_time" class="form-select form-select-clean" required>
              <option value="07:00">07:00 AM</option>
              <option value="08:00">08:00 AM</option>
              <option value="09:00">09:00 AM</option>
              <option value="10:00" selected>10:00 AM</option>
              <option value="11:00">11:00 AM</option>
              <option value="12:00">12:00 PM</option>
              <option value="15:00">03:00 PM</option>
              <option value="16:00">04:00 PM</option>
              <option value="17:00">05:00 PM</option>
              <option value="18:00">06:00 PM</option>
              <option value="19:00">07:00 PM</option>
              <option value="20:00">08:00 PM</option>
              <option value="21:00">09:00 PM</option>
              <option value="22:00">10:00 PM</option>
            </select>
          </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
          <a href="courts.php" class="btn btn-pill-outline bubbly-font text-center">Back to Courts</a>
          <button type="submit" class="btn btn-neon-cta bubbly-font">Confirm Court Booking</button>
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
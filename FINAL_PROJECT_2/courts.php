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

$location = $_GET['location'] ?? '';
$court_name = $_GET['court_name'] ?? '';
$date = $_GET['date'] ?? date('Y-m-d');

$sql = "SELECT c.court_id, c.court_name, c.surface_type, c.hourly_rate, c.status, c.court_image,
               v.venue_name, v.city, v.address, v.court_environment, v.open_time, v.close_time, v.cover_image
        FROM pickme_courts c
        INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
        WHERE c.status = 'Available'";

if ($location !== '') {
    $sql .= " AND (v.city LIKE '%$location%' OR v.address LIKE '%$location%')";
}
if ($court_name !== '') {
    $sql .= " AND (c.court_name LIKE '%$court_name%' OR v.venue_name LIKE '%$court_name%')";
}

$sql .= " ORDER BY v.venue_name ASC, c.court_name ASC";
$result = sqlsrv_query($connect, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | All Venues &amp; Available Courts</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:ital,wght@0,400;0,600;0,700;1,400;1,600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    :root {
      --bg-monotone: #f4f5f4;
      --surface-white: #ffffff;
      --surface-soft: #fafafa;
      --ink-dark: #161817;
      --ink-muted: #525553;
      --neon-green: #bfff00;
      --border-subtle: rgba(22, 24, 23, 0.12);
    }
    * { box-sizing: border-box; }
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: var(--ink-dark);
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; overflow-x: hidden; display: flex; flex-direction: column;
    }
    .bubbly-font, .brand-font, h1, h2, h3, legend { font-family: 'Fredoka', cursive, sans-serif; }
    .navbar-pill-wrapper { padding-top: 1.35rem; position: sticky; top: 0; z-index: 30; padding-left: 1rem; padding-right: 1rem; }
    .navbar-glass-pill {
      max-width: 1080px; margin: 0 auto; background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.85); border-radius: 999px;
      padding: 0.45rem 0.65rem 0.45rem 1.25rem; box-shadow: 0 10px 30px rgba(22, 24, 23, 0.06);
    }
    .navbar-glass-pill .nav-link { color: var(--ink-dark); font-weight: 700; font-size: 0.88rem; padding: 0.35rem 0.75rem; border-radius: 999px; }
    .navbar-glass-pill .nav-link.active { background-color: var(--neon-green); color: var(--ink-dark); border: 1px solid var(--ink-dark); }
    .nav-toggle-checkbox { display: none; }
    .btn-pill-dark {
      background-color: var(--ink-dark); color: #ffffff; border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.45rem 1.25rem; font-size: 0.88rem; font-weight: 600;
    }
    .page-wrapper { max-width: 1080px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white {
      background-color: var(--surface-white); border: 1.5px solid var(--ink-dark);
      border-radius: 32px; padding: 2.5rem 2.25rem;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07); position: relative; overflow: hidden;
    }
    .court-card-img {
      width: 100%; height: 185px; object-fit: cover;
      border-radius: 18px; border: 1.5px solid var(--ink-dark);
    }
    .neon-pill-badge {
      display: inline-flex; align-items: center; gap: 0.45rem;
      background-color: var(--neon-green); color: var(--ink-dark);
      border: 1.5px solid var(--ink-dark); border-radius: 999px;
      padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    }
    .soft-pill-badge {
      display: inline-flex; align-items: center; background-color: var(--surface-soft);
      color: var(--ink-dark); border: 1px solid var(--border-subtle);
      border-radius: 999px; padding: 0.35rem 0.9rem; font-size: 0.78rem; font-weight: 700;
    }
    .page-title { font-size: clamp(2rem, 4vw, 2.85rem); font-weight: 600; line-height: 1.08; margin-bottom: 0.65rem; }
    .page-title span { font-style: italic; background: linear-gradient(transparent 60%, var(--neon-green) 60%); padding: 0 0.2rem; }
    .form-label-clean { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 0.4rem; }
    .form-control-clean { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 14px; padding: 0.75rem 1rem; }
    .btn-neon-cta {
      background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.8rem 1.85rem; font-weight: 700; box-shadow: 0 6px 0 var(--ink-dark);
    }
    .btn-neon-sm {
      background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.5rem 1.35rem; font-size: 0.88rem; font-weight: 700; box-shadow: 0 4px 0 var(--ink-dark);
    }
    .btn-pill-outline {
      background-color: #ffffff; color: var(--ink-dark); border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.8rem 1.65rem; font-weight: 600;
    }
    .schedule-pill-box { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 14px; padding: 0.65rem 0.9rem; font-size: 0.85rem; }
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
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); color: var(--ink-dark); width: 32px; height: 32px;">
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
            <li class="nav-item"><a class="nav-link active" href="courts.php">All Venues &amp; Courts</a></li>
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
    <div class="card-white mb-5">
      <span class="neon-pill-badge bubbly-font mb-3">
        <i class="fa-solid fa-magnifying-glass"></i> Live Availability for <?php echo htmlspecialchars($date); ?>
      </span>
      <h1 class="page-title">Discover <span>Pickleball</span> Courts</h1>
      <p class="text-muted mb-4">Filter courts by city/location, search by court name, and pick a play date.</p>

      <form action="courts.php" method="GET">
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label form-label-clean">Location / City</label>
            <input type="text" name="location" class="form-control form-control-clean" value="<?php echo htmlspecialchars($location); ?>" placeholder="e.g., Dasmariñas, Imus">
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Court or Venue Name</label>
            <input type="text" name="court_name" class="form-control form-control-clean" value="<?php echo htmlspecialchars($court_name); ?>" placeholder="e.g., Court 1, Vermosa">
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Interactive Date Picker *</label>
            <input type="date" name="date" class="form-control form-control-clean" value="<?php echo htmlspecialchars($date); ?>" required>
          </div>
        </div>
        <div class="d-flex flex-column flex-sm-row gap-3">
          <button type="submit" class="btn btn-neon-cta bubbly-font">Show Available Courts</button>
          <a href="courts.php" class="btn btn-pill-outline bubbly-font text-center text-decoration-none">Reset Filter</a>
        </div>
      </form>
    </div>

    <div class="row g-4">
      <?php $count = 0; ?>
      <?php while ($c = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)): ?>
        <?php
          $count++;
          $openStr = ($c['open_time'] instanceof DateTime) ? $c['open_time']->format('g:i A') : '6:00 AM';
          $closeStr = ($c['close_time'] instanceof DateTime) ? $c['close_time']->format('g:i A') : '10:00 PM';
          $displayImg = !empty($c['court_image']) ? $c['court_image'] : ($c['cover_image'] ?? '');
        ?>
        <div class="col-md-6 col-lg-4">
          <div class="card-white p-4 h-100 d-flex flex-column">
            <?php if ($displayImg !== ''): ?>
              <img src="<?php echo htmlspecialchars($displayImg); ?>" alt="<?php echo htmlspecialchars($c['court_name']); ?>" class="court-card-img mb-3">
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="neon-pill-badge bubbly-font"><?php echo htmlspecialchars($c['court_environment']); ?></span>
              <span class="soft-pill-badge"><?php echo htmlspecialchars($openStr . ' – ' . $closeStr); ?></span>
            </div>
            <h3 class="h4 fw-semibold mb-1"><?php echo htmlspecialchars($c['venue_name'] . ' — ' . $c['court_name']); ?></h3>
            <p class="small text-muted fw-semibold mb-3">
              <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($c['address'] . ', ' . $c['city']); ?>
            </p>
            <div class="schedule-pill-box mb-4">
              <i class="fa-solid fa-layer-group me-1"></i>
              <strong>Surface:</strong> <?php echo htmlspecialchars($c['surface_type']); ?>
            </div>
            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
              <div>
                <span class="small text-muted d-block fw-bold text-uppercase" style="font-size: 0.7rem;">Hourly Rate</span>
                <strong class="fs-5">&#8369;<?php echo number_format((float)$c['hourly_rate'], 2); ?> / hr</strong>
              </div>
              <a href="book_court.php?court_id=<?php echo $c['court_id']; ?>&date=<?php echo urlencode($date); ?>" class="btn btn-neon-sm bubbly-font text-decoration-none">Select Slot</a>
            </div>
          </div>
        </div>
      <?php endwhile; ?>

      <?php if ($count === 0): ?>
        <div class="col-12">
          <div class="card-white text-center">
            <h3 class="h4 fw-bold">No Courts Matched Your Filter</h3>
            <p class="text-muted mb-0">Try clearing the location or court name filter, or ask an Admin to add venues and courts in the Manager Panel.</p>
          </div>
        </div>
      <?php endif; ?>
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
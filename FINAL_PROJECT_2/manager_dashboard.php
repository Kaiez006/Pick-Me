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

if (!isset($_SESSION['Acc_No']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    die("Access Denied. Facility Manager / Admin privileges required. <a href='login.html'>Log In</a>");
}

$resVenues = sqlsrv_query($connect, "SELECT * FROM pickme_venues ORDER BY venue_id DESC");
$resCourts = sqlsrv_query($connect, "SELECT c.*, v.venue_name FROM pickme_courts c INNER JOIN pickme_venues v ON c.venue_id = v.venue_id ORDER BY c.court_id DESC");
$resBlocks = sqlsrv_query($connect, "SELECT b.*, c.court_name, v.venue_name FROM pickme_blocked_hours b INNER JOIN pickme_courts c ON b.court_id = c.court_id INNER JOIN pickme_venues v ON c.venue_id = v.venue_id ORDER BY b.block_date DESC");
$resOpenPlay = sqlsrv_query($connect, "SELECT o.*, c.court_name, v.venue_name FROM pickme_openplay o INNER JOIN pickme_courts c ON o.court_id = c.court_id INNER JOIN pickme_venues v ON c.venue_id = v.venue_id ORDER BY o.session_date DESC");
$resBookings = sqlsrv_query($connect, "SELECT b.*, d.first_name, d.last_name, c.court_name, v.venue_name FROM pickme_bookings b INNER JOIN pickme_details d ON b.Acc_No = d.Acc_No INNER JOIN pickme_courts c ON b.court_id = c.court_id INNER JOIN pickme_venues v ON c.venue_id = v.venue_id ORDER BY b.booking_id DESC");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Manager Panel</title>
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
    .bubbly-font, .brand-font, h1, h2 { font-family: 'Fredoka', cursive, sans-serif; }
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
    .page-wrapper { max-width: 1120px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white {
      background-color: var(--surface-white); border: 1.5px solid var(--ink-dark);
      border-radius: 32px; padding: 2.25rem;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .neon-pill-badge { display: inline-flex; align-items: center; gap: 0.45rem; background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }
    .btn-neon-sm { background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.15rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; }
    .btn-pill-outline-sm { background-color: #ffffff; color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.15rem; font-size: 0.85rem; font-weight: 600; text-decoration: none; }
    .btn-danger-pill-sm { background-color: #ffffff; color: #dc2626; border: 1.5px solid #dc2626; border-radius: 999px; padding: 0.4rem 1rem; font-size: 0.82rem; font-weight: 700; }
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
        <a class="navbar-brand d-flex align-items-center gap-2 text-dark" href="manager_dashboard.php">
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
            <li class="nav-item"><a class="nav-link" href="courts.php">All Venues &amp; Courts</a></li>
            <li class="nav-item"><a class="nav-link" href="openplay.php">Open Play</a></li>
            <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
            <li class="nav-item"><a class="nav-link active" href="manager_dashboard.php">Manager Panel</a></li>
          </ul>
          <div class="text-center">
            <a href="logout.php" class="btn btn-pill-dark bubbly-font">Logout</a>
          </div>
        </div>
      </div>
    </nav>
  </div>

  <main class="page-wrapper">
    <div class="card-white mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <span class="neon-pill-badge bubbly-font mb-2">
            <i class="fa-solid fa-shield-halved"></i> Admin Control Center
          </span>
          <h1 class="h2 fw-bold mb-1">Facility Manager Dashboard</h1>
          <p class="small text-muted mb-0">Manage venues, courts, maintenance blocks, Open Play sessions, and player bookings.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="manager_venue.php" class="btn btn-neon-sm bubbly-font">+ Add Venue</a>
          <a href="manager_court.php" class="btn btn-neon-sm bubbly-font">+ Add Court</a>
          <a href="manager_block_hours.php" class="btn btn-pill-outline-sm bubbly-font">+ Block Hours</a>
          <a href="manager_openplay.php" class="btn btn-neon-sm bubbly-font">+ Host Open Play</a>
        </div>
      </div>
    </div>

    <div class="card-white mb-4">
      <h2 class="h4 fw-bold mb-3">Managed Courts</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr class="small text-uppercase text-muted">
              <th>Venue</th>
              <th>Court</th>
              <th>Surface</th>
              <th>Rate</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($c = sqlsrv_fetch_array($resCourts, SQLSRV_FETCH_ASSOC)): ?>
              <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($c['venue_name']); ?></td>
                <td><?php echo htmlspecialchars($c['court_name']); ?></td>
                <td><?php echo htmlspecialchars($c['surface_type']); ?></td>
                <td>&#8369;<?php echo number_format((float)$c['hourly_rate'], 2); ?>/hr</td>
                <td><?php echo htmlspecialchars($c['status']); ?></td>
                <td class="text-end">
                  <a href="manager_court.php?edit_id=<?php echo $c['court_id']; ?>" class="btn btn-pill-outline-sm bubbly-font">Edit</a>
                  <form action="manager_action.php" method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete_court">
                    <input type="hidden" name="court_id" value="<?php echo $c['court_id']; ?>">
                    <button type="submit" class="btn btn-danger-pill-sm bubbly-font">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card-white mb-4">
      <h2 class="h4 fw-bold mb-3">Blocked Unavailable Windows</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr class="small text-uppercase text-muted">
              <th>Venue &amp; Court</th>
              <th>Date</th>
              <th>Window</th>
              <th>Reason</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($bl = sqlsrv_fetch_array($resBlocks, SQLSRV_FETCH_ASSOC)): ?>
              <?php
                $blDate = ($bl['block_date'] instanceof DateTime) ? $bl['block_date']->format('M j, Y') : '';
                $blStart = ($bl['start_time'] instanceof DateTime) ? $bl['start_time']->format('g:i A') : '';
                $blEnd = ($bl['end_time'] instanceof DateTime) ? $bl['end_time']->format('g:i A') : '';
              ?>
              <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($bl['venue_name'] . ' — ' . $bl['court_name']); ?></td>
                <td><?php echo htmlspecialchars($blDate); ?></td>
                <td><?php echo htmlspecialchars($blStart . ' – ' . $blEnd); ?></td>
                <td><?php echo htmlspecialchars($bl['reason']); ?></td>
                <td class="text-end">
                  <form action="manager_action.php" method="POST" class="d-inline">
                    <input type="hidden" name="action" value="unblock_hours">
                    <input type="hidden" name="block_id" value="<?php echo $bl['block_id']; ?>">
                    <button type="submit" class="btn btn-danger-pill-sm bubbly-font">Unblock</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card-white mb-4">
      <h2 class="h4 fw-bold mb-3">Open Play Sessions</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr class="small text-uppercase text-muted">
              <th>Session Title</th>
              <th>Court</th>
              <th>Date &amp; Time</th>
              <th>Capacity &amp; Fee</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($op = sqlsrv_fetch_array($resOpenPlay, SQLSRV_FETCH_ASSOC)): ?>
              <?php
                $opDate = ($op['session_date'] instanceof DateTime) ? $op['session_date']->format('M j, Y') : '';
                $opStart = ($op['start_time'] instanceof DateTime) ? $op['start_time']->format('g:i A') : '';
                $opEnd = ($op['end_time'] instanceof DateTime) ? $op['end_time']->format('g:i A') : '';
              ?>
              <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($op['title']); ?></td>
                <td><?php echo htmlspecialchars($op['venue_name'] . ' — ' . $op['court_name']); ?></td>
                <td><?php echo htmlspecialchars($opDate . ' (' . $opStart . ' – ' . $opEnd . ')'); ?></td>
                <td><?php echo (int)$op['max_players']; ?> players &bull; &#8369;<?php echo number_format((float)$op['fee_per_player'], 2); ?></td>
                <td class="text-end">
                  <a href="manager_openplay.php?edit_id=<?php echo $op['session_id']; ?>" class="btn btn-pill-outline-sm bubbly-font">Edit</a>
                  <form action="manager_action.php" method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete_openplay">
                    <input type="hidden" name="session_id" value="<?php echo $op['session_id']; ?>">
                    <button type="submit" class="btn btn-danger-pill-sm bubbly-font">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card-white">
      <h2 class="h4 fw-bold mb-3">All Player Reservations</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr class="small text-uppercase text-muted">
              <th>Ref Code</th>
              <th>Player</th>
              <th>Court</th>
              <th>Date &amp; Time</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($bk = sqlsrv_fetch_array($resBookings, SQLSRV_FETCH_ASSOC)): ?>
              <?php
                $bkDate = ($bk['booking_date'] instanceof DateTime) ? $bk['booking_date']->format('M j, Y') : '';
                $bkStart = ($bk['start_time'] instanceof DateTime) ? $bk['start_time']->format('g:i A') : '';
                $bkEnd = ($bk['end_time'] instanceof DateTime) ? $bk['end_time']->format('g:i A') : '';
              ?>
              <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($bk['ref_code']); ?></td>
                <td><?php echo htmlspecialchars($bk['first_name'] . ' ' . $bk['last_name']); ?></td>
                <td><?php echo htmlspecialchars($bk['venue_name'] . ' — ' . $bk['court_name']); ?></td>
                <td><?php echo htmlspecialchars($bkDate . ' (' . $bkStart . ' – ' . $bkEnd . ')'); ?></td>
                <td>&#8369;<?php echo number_format((float)$bk['total_amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($bk['status']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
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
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

// Handle booking cancellation via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    $cancel_id = $_POST['booking_id'] ?? '';
    sqlsrv_query($connect, "UPDATE pickme_bookings SET status = 'Cancelled' WHERE booking_id = '$cancel_id' AND Acc_No = '$acc_no'");
    header("Location: my_dashboard.php");
    exit();
}

// Fetch Player's Private Court Reservations
$sqlBookings = "SELECT b.booking_id, b.ref_code, b.booking_date, b.start_time, b.end_time, b.total_hours, b.total_amount, b.status,
                       c.court_name, v.venue_name
                FROM pickme_bookings b
                INNER JOIN pickme_courts c ON b.court_id = c.court_id
                INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
                WHERE b.Acc_No = '$acc_no'
                ORDER BY b.booking_date DESC, b.start_time DESC";
$resBookings = sqlsrv_query($connect, $sqlBookings);

// Fetch Player's Joined Open Play Sessions
$sqlOpenPlay = "SELECT r.slots_reserved, o.session_id, o.title, o.skill_level, o.session_date, o.start_time, o.end_time, o.fee_per_player,
                       c.court_name, v.venue_name
                FROM pickme_openplay_roster r
                INNER JOIN pickme_openplay o ON r.session_id = o.session_id
                INNER JOIN pickme_courts c ON o.court_id = c.court_id
                INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
                WHERE r.Acc_No = '$acc_no'
                ORDER BY o.session_date ASC";
$resOpenPlay = sqlsrv_query($connect, $sqlOpenPlay);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | My Bookings &amp; Open Play</title>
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
    .page-wrapper { max-width: 1060px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white {
      background-color: var(--surface-white); border: 1.5px solid var(--ink-dark);
      border-radius: 32px; padding: 2.25rem;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .neon-pill-badge { display: inline-flex; align-items: center; gap: 0.45rem; background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }
    .btn-neon-sm { background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.4rem 1.1rem; font-size: 0.82rem; font-weight: 700; text-decoration: none; }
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
            <li class="nav-item"><a class="nav-link active" href="my_dashboard.php">My Bookings</a></li>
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
      <span class="neon-pill-badge bubbly-font mb-2">
        <i class="fa-solid fa-calendar-days"></i> Player Dashboard
      </span>
      <h1 class="h2 fw-bold mt-2 mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['fname'] . ' ' . $_SESSION['lname']); ?></h1>
      <p class="small text-muted mb-4">View your private court rental receipts or manage your Open Play roster spots.</p>

      <h2 class="h4 fw-bold mb-3">My Court Reservations</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr class="small text-uppercase text-muted">
              <th>Ref Code</th>
              <th>Venue &amp; Court</th>
              <th>Date &amp; Time</th>
              <th>Total</th>
              <th>Status</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $bCount = 0; ?>
            <?php while ($b = sqlsrv_fetch_array($resBookings, SQLSRV_FETCH_ASSOC)): ?>
              <?php
                $bCount++;
                $bDate = ($b['booking_date'] instanceof DateTime) ? $b['booking_date']->format('M j, Y') : '';
                $bStart = ($b['start_time'] instanceof DateTime) ? $b['start_time']->format('g:i A') : '';
                $bEnd = ($b['end_time'] instanceof DateTime) ? $b['end_time']->format('g:i A') : '';
              ?>
              <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($b['ref_code']); ?></td>
                <td><?php echo htmlspecialchars($b['venue_name'] . ' — ' . $b['court_name']); ?></td>
                <td><?php echo htmlspecialchars($bDate . ' (' . $bStart . ' – ' . $bEnd . ')'); ?></td>
                <td class="fw-bold">&#8369;<?php echo number_format((float)$b['total_amount'], 2); ?></td>
                <td>
                  <span class="badge rounded-pill <?php echo ($b['status'] === 'Confirmed') ? 'bg-success' : 'bg-secondary'; ?>">
                    <?php echo htmlspecialchars($b['status']); ?>
                  </span>
                </td>
                <td class="text-end">
                  <a href="receipt.php?booking_id=<?php echo $b['booking_id']; ?>" class="btn btn-neon-sm bubbly-font">Receipt</a>
                  <?php if ($b['status'] === 'Confirmed'): ?>
                    <form method="POST" action="my_dashboard.php" class="d-inline">
                      <input type="hidden" name="action" value="cancel_booking">
                      <input type="hidden" name="booking_id" value="<?php echo $b['booking_id']; ?>">
                      <button type="submit" class="btn btn-danger-pill-sm bubbly-font">Cancel</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
            <?php if ($bCount === 0): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">No private court bookings yet. <a href="courts.php">Reserve a court</a>.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card-white">
      <h2 class="h4 fw-bold mb-3">My Joined Open Play Sessions</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr class="small text-uppercase text-muted">
              <th>Session</th>
              <th>Venue &amp; Court</th>
              <th>Schedule</th>
              <th>Slots</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $oCount = 0; ?>
            <?php while ($o = sqlsrv_fetch_array($resOpenPlay, SQLSRV_FETCH_ASSOC)): ?>
              <?php
                $oCount++;
                $oDate = ($o['session_date'] instanceof DateTime) ? $o['session_date']->format('M j, Y') : '';
                $oStart = ($o['start_time'] instanceof DateTime) ? $o['start_time']->format('g:i A') : '';
                $oEnd = ($o['end_time'] instanceof DateTime) ? $o['end_time']->format('g:i A') : '';
              ?>
              <tr>
                <td class="fw-bold"><?php echo htmlspecialchars($o['title']); ?></td>
                <td><?php echo htmlspecialchars($o['venue_name'] . ' — ' . $o['court_name']); ?></td>
                <td><?php echo htmlspecialchars($oDate . ' (' . $oStart . ' – ' . $oEnd . ')'); ?></td>
                <td><span class="neon-pill-badge bubbly-font"><?php echo (int)$o['slots_reserved']; ?> Slot(s)</span></td>
                <td class="text-end">
                  <form action="openplay_action.php" method="POST" class="d-inline">
                    <input type="hidden" name="action" value="leave">
                    <input type="hidden" name="session_id" value="<?php echo $o['session_id']; ?>">
                    <button type="submit" class="btn btn-danger-pill-sm bubbly-font">Leave Queue</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
            <?php if ($oCount === 0): ?>
              <tr><td colspan="5" class="text-center text-muted py-3">You haven't joined any Open Play sessions yet. <a href="openplay.php">Browse Open Play</a>.</td></tr>
            <?php endif; ?>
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
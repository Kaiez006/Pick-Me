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

// Handle private court booking cancellation
if (isset($_GET['cancel_booking'])) {
    $cancel_id = (int)$_GET['cancel_booking'];
    $sqlCancel = "UPDATE pickme_bookings SET status = 'Cancelled' WHERE booking_id = ? AND Acc_No = ?";
    sqlsrv_query($connect, $sqlCancel, [$cancel_id, $acc_no]);
    header("Location: my_dashboard.php");
    exit();
}

// Handle leaving an Open Play roster
if (isset($_GET['leave_roster'])) {
    $roster_id = (int)$_GET['leave_roster'];
    $sqlLeave = "DELETE FROM pickme_openplay_roster WHERE roster_id = ? AND Acc_No = ?";
    sqlsrv_query($connect, $sqlLeave, [$roster_id, $acc_no]);
    header("Location: my_dashboard.php");
    exit();
}

// Fetch latest player name from pickme_details
$sqlUser = "SELECT first_name, last_name FROM pickme_details WHERE Acc_No = ?";
$resUser = sqlsrv_query($connect, $sqlUser, [$acc_no]);
$userRow = ($resUser !== false) ? sqlsrv_fetch_array($resUser, SQLSRV_FETCH_ASSOC) : null;

$firstName = $userRow['first_name'] ?? $_SESSION['first_name'] ?? $_SESSION['fname'] ?? 'Player';
$lastName  = $userRow['last_name'] ?? $_SESSION['last_name'] ?? $_SESSION['lname'] ?? '';

// Fetch private court reservations
$sqlBookings = "SELECT b.booking_id, b.ref_code, b.booking_date, b.start_time, b.end_time,
                       b.total_hours, b.total_amount, b.status,
                       c.court_name, v.venue_name
                FROM pickme_bookings b
                INNER JOIN pickme_courts c ON b.court_id = c.court_id
                INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
                WHERE b.Acc_No = ?
                ORDER BY b.booking_date DESC, b.start_time DESC";
$resBookings = sqlsrv_query($connect, $sqlBookings, [$acc_no]);

// Fetch joined Open Play sessions
$sqlOpenPlay = "SELECT r.roster_id, r.slots_reserved,
                       o.session_id, o.title, o.skill_level, o.session_date,
                       o.start_time, o.end_time, o.fee_per_player,
                       c.court_name, v.venue_name
                FROM pickme_openplay_roster r
                INNER JOIN pickme_openplay o ON r.session_id = o.session_id
                INNER JOIN pickme_courts c ON o.court_id = c.court_id
                INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
                WHERE r.Acc_No = ?
                ORDER BY o.session_date DESC, o.start_time ASC";
$resOpenPlay = sqlsrv_query($connect, $sqlOpenPlay, [$acc_no]);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Player Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    :root {
      --surface-white: #ffffff; --surface-soft: #fafafa;
      --ink-dark: #161817; --ink-muted: #525553; --neon-green: #bfff00;
      --border-subtle: rgba(22, 24, 23, 0.12);
    }
    * { box-sizing: border-box; }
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
      box-shadow: 0 10px 30px rgba(22, 24, 23, 0.06);
    }
    .navbar-glass-pill .nav-link { color: var(--ink-dark); font-weight: 700; font-size: 0.88rem; padding: 0.35rem 0.75rem; border-radius: 999px; }
    .navbar-glass-pill .nav-link.active { background-color: var(--neon-green); color: var(--ink-dark); border: 1px solid var(--ink-dark); }
    .btn-pill-dark { background-color: var(--ink-dark); color: #ffffff; border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.25rem; font-size: 0.88rem; font-weight: 600; }
    .page-wrapper { max-width: 1080px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white {
      background-color: var(--surface-white); border: 1.5px solid var(--ink-dark);
      border-radius: 32px; padding: 2.5rem 2.25rem;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .neon-pill-badge {
      display: inline-flex; align-items: center; gap: 0.45rem;
      background-color: var(--neon-green); color: var(--ink-dark);
      border: 1.5px solid var(--ink-dark); border-radius: 999px;
      padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    }
    .table thead th {
      font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: 0.04em; color: var(--ink-muted); border-bottom: 1.5px solid var(--ink-dark);
    }
    .status-badge {
      display: inline-block; padding: 0.25rem 0.75rem; border-radius: 999px;
      font-size: 0.75rem; font-weight: 700; border: 1px solid var(--ink-dark);
    }
    .status-confirmed { background-color: var(--neon-green); color: var(--ink-dark); }
    .status-cancelled { background-color: #fee2e2; color: #b91c1c; border-color: #b91c1c; }
    .btn-xs-pill {
      border-radius: 999px; padding: 0.25rem 0.8rem; font-size: 0.78rem;
      font-weight: 700; border: 1.5px solid var(--ink-dark); text-decoration: none;
    }
    .footer-monotone { border-top: 1px solid var(--border-subtle); max-width: 960px; width: 100%; margin: 0 auto; padding: 1.75rem 1.25rem 2.25rem; }
    @media (max-width: 991px) {
      .navbar-glass-pill { border-radius: 24px; }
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

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
          <span class="navbar-toggler-icon"></span>
        </button>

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
    <div class="card-white mb-4">
      <span class="neon-pill-badge bubbly-font mb-3">
        <i class="fa-regular fa-calendar-check"></i> Player Dashboard
      </span>
      <h1 class="h2 fw-bold mb-1">
        Welcome, <?php echo htmlspecialchars(trim($firstName . ' ' . $lastName)); ?>
      </h1>
      <p class="small text-muted mb-4">View your private court rental receipts or manage your Open Play roster spots.</p>

      <h2 class="h5 fw-bold mb-3">My Court Reservations</h2>
      <div class="table-responsive mb-5">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Ref Code</th>
              <th>Venue &amp; Court</th>
              <th>Date &amp; Time</th>
              <th>Total</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $bookingCount = 0; ?>
            <?php if ($resBookings !== false): ?>
              <?php while ($b = sqlsrv_fetch_array($resBookings, SQLSRV_FETCH_ASSOC)): ?>
                <?php
                  $bookingCount++;
                  $bDate = ($b['booking_date'] instanceof DateTime) ? $b['booking_date']->format('M d, Y') : (string)$b['booking_date'];
                  $bStart = ($b['start_time'] instanceof DateTime) ? $b['start_time']->format('g:i A') : (string)$b['start_time'];
                  $bEnd = ($b['end_time'] instanceof DateTime) ? $b['end_time']->format('g:i A') : (string)$b['end_time'];
                  $isConfirmed = ($b['status'] === 'Confirmed');
                ?>
                <tr>
                  <td class="fw-bold"><?php echo htmlspecialchars($b['ref_code']); ?></td>
                  <td><?php echo htmlspecialchars($b['venue_name'] . ' — ' . $b['court_name']); ?></td>
                  <td><?php echo htmlspecialchars($bDate . ' • ' . $bStart . ' – ' . $bEnd); ?></td>
                  <td class="fw-bold">&#8369;<?php echo number_format((float)$b['total_amount'], 2); ?></td>
                  <td>
                    <span class="status-badge <?php echo $isConfirmed ? 'status-confirmed' : 'status-cancelled'; ?>">
                      <?php echo htmlspecialchars($b['status']); ?>
                    </span>
                  </td>
                  <td>
                    <div class="d-flex gap-2">
                      <a href="receipt.php?booking_id=<?php echo $b['booking_id']; ?>" class="btn-xs-pill bg-white text-dark">Receipt</a>
                      <?php if ($isConfirmed): ?>
                        <a href="my_dashboard.php?cancel_booking=<?php echo $b['booking_id']; ?>" class="btn-xs-pill bg-dark text-white">Cancel</a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>

            <?php if ($bookingCount === 0): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">
                  No private court bookings yet. <a href="courts.php" class="fw-bold">Reserve a court</a>.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <h2 class="h5 fw-bold mb-3">My Open Play Queue Spots</h2>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Session Title</th>
              <th>Venue &amp; Court</th>
              <th>Schedule</th>
              <th>Slots</th>
              <th>Fee</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $opCount = 0; ?>
            <?php if ($resOpenPlay !== false): ?>
              <?php while ($op = sqlsrv_fetch_array($resOpenPlay, SQLSRV_FETCH_ASSOC)): ?>
                <?php
                  $opCount++;
                  $sDate = ($op['session_date'] instanceof DateTime) ? $op['session_date']->format('M d, Y') : (string)$op['session_date'];
                  $sStart = ($op['start_time'] instanceof DateTime) ? $op['start_time']->format('g:i A') : (string)$op['start_time'];
                  $sEnd = ($op['end_time'] instanceof DateTime) ? $op['end_time']->format('g:i A') : (string)$op['end_time'];
                  $totalOpFee = (float)$op['fee_per_player'] * (int)$op['slots_reserved'];
                ?>
                <tr>
                  <td class="fw-bold"><?php echo htmlspecialchars($op['title']); ?></td>
                  <td><?php echo htmlspecialchars($op['venue_name'] . ' — ' . $op['court_name']); ?></td>
                  <td><?php echo htmlspecialchars($sDate . ' • ' . $sStart . ' – ' . $sEnd); ?></td>
                  <td><?php echo (int)$op['slots_reserved']; ?> slot(s)</td>
                  <td class="fw-bold">&#8369;<?php echo number_format($totalOpFee, 2); ?></td>
                  <td>
                    <a href="my_dashboard.php?leave_roster=<?php echo $op['roster_id']; ?>" class="btn-xs-pill bg-dark text-white">Leave Queue</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>

            <?php if ($opCount === 0): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">
                  You haven't joined any Open Play sessions yet. <a href="openplay.php" class="fw-bold">Browse Open Play</a>.
                </td>
              </tr>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
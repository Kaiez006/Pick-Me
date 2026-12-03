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

$booking_id = $_GET['booking_id'] ?? '';

$sql = "SELECT b.ref_code, b.booking_date, b.start_time, b.end_time, b.total_hours, b.total_amount, b.status,
               d.first_name, d.last_name,
               c.court_name, v.venue_name
        FROM pickme_bookings b
        INNER JOIN pickme_details d ON b.Acc_No = d.Acc_No
        INNER JOIN pickme_courts c ON b.court_id = c.court_id
        INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
        WHERE b.booking_id = '$booking_id'";

$result = sqlsrv_query($connect, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}
$r = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

$dateStr = ($r && $r['booking_date'] instanceof DateTime) ? $r['booking_date']->format('F j, Y') : '';
$startStr = ($r && $r['start_time'] instanceof DateTime) ? $r['start_time']->format('g:i A') : '';
$endStr = ($r && $r['end_time'] instanceof DateTime) ? $r['end_time']->format('g:i A') : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Official Booking Receipt</title>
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
    .receipt-wrapper { max-width: 660px; width: 100%; margin: 3rem auto; padding: 0 1.25rem; flex: 1; }
    .receipt-card-white {
      background-color: var(--surface-white); border: 2px dashed var(--ink-dark);
      border-radius: 32px; padding: 2.75rem 2.5rem;
      box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07);
    }
    .neon-pill-badge {
      display: inline-flex; align-items: center; gap: 0.45rem;
      background-color: var(--neon-green); color: var(--ink-dark);
      border: 1.5px solid var(--ink-dark); border-radius: 999px;
      padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
    }
    .form-label-clean { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 0.35rem; }
    .form-control-clean { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 14px; padding: 0.7rem 1rem; }
    .btn-neon-cta {
      background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.8rem 1.75rem; font-weight: 700; box-shadow: 0 6px 0 var(--ink-dark); text-decoration: none;
    }
    .btn-pill-outline {
      background-color: #ffffff; color: var(--ink-dark); border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.8rem 1.65rem; font-weight: 600; text-decoration: none;
    }
    .footer-monotone { border-top: 1px solid var(--border-subtle); max-width: 960px; width: 100%; margin: 0 auto; padding: 1.75rem 1.25rem 2.25rem; }
  </style>
</head>
<body>
  <main class="receipt-wrapper">
    <div class="receipt-card-white">
      <div class="text-center mb-4">
        <span class="neon-pill-badge bubbly-font mb-2">
          <i class="fa-solid fa-receipt"></i> Confirmed Reservation
        </span>
        <h1 class="brand-font h2 fw-bold mb-1">PICK ME</h1>
        <p class="small text-muted mb-0">Official Court Reservation Receipt</p>
      </div>

      <?php if ($r): ?>
        <fieldset class="mb-4">
          <div class="mb-3">
            <label class="form-label form-label-clean">Reference Code</label>
            <input type="text" class="form-control form-control-clean fw-bold" value="<?php echo htmlspecialchars($r['ref_code']); ?>" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label form-label-clean">Player Name</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?>" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label form-label-clean">Venue &amp; Court</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($r['venue_name'] . ' — ' . $r['court_name']); ?>" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label form-label-clean">Reservation Date &amp; Time</label>
            <input type="text" class="form-control form-control-clean" value="<?php echo htmlspecialchars($dateStr . ' | ' . $startStr . ' – ' . $endStr . ' (' . $r['total_hours'] . ' Hours)'); ?>" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label form-label-clean">Total Amount &amp; Status</label>
            <input type="text" class="form-control form-control-clean fw-bold" value="₱<?php echo number_format((float)$r['total_amount'], 2); ?> (<?php echo htmlspecialchars($r['status']); ?>)" readonly>
          </div>
        </fieldset>
      <?php else: ?>
        <p class="text-center text-muted">Receipt record not found.</p>
      <?php endif; ?>

      <div class="d-flex flex-column flex-sm-row justify-content-between gap-3 pt-2">
        <a href="my_dashboard.php" class="btn btn-pill-outline bubbly-font text-center">Back to My Bookings</a>
        <a href="courts.php" class="btn btn-neon-cta bubbly-font text-center">Book Another Court</a>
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
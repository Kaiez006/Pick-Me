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
    die("Access Denied. <a href='login.html'>Log In</a>");
}

$resCourts = sqlsrv_query($connect, "SELECT c.court_id, c.court_name, v.venue_name FROM pickme_courts c INNER JOIN pickme_venues v ON c.venue_id = v.venue_id ORDER BY v.venue_name ASC");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Block Unavailable Hours</title>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
  <style>
    :root {
      --surface-white: #ffffff; --surface-soft: #fafafa;
      --ink-dark: #161817; --ink-muted: #525553; --neon-green: #bfff00;
    }
    body {
      margin: 0; font-family: 'Nunito', sans-serif; color: var(--ink-dark);
      background: linear-gradient(180deg, #e5e7e6 0%, #f4f5f4 45%, #f4f5f4 100%);
      min-height: 100vh; display: flex; flex-direction: column;
    }
    .bubbly-font, h1 { font-family: 'Fredoka', cursive, sans-serif; }
    .page-wrapper { max-width: 780px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white { background-color: var(--surface-white); border: 1.5px solid var(--ink-dark); border-radius: 32px; padding: 2.5rem 2.25rem; box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07); }
    .neon-pill-badge { display: inline-flex; align-items: center; gap: 0.45rem; background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }
    .form-label-clean { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: var(--ink-muted); margin-bottom: 0.4rem; }
    .form-control-clean, .form-select-clean { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 14px; padding: 0.75rem 1rem; }
    .btn-neon-cta { background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.85rem 2rem; font-weight: 700; box-shadow: 0 6px 0 var(--ink-dark); }
    .btn-pill-outline { background-color: #ffffff; color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.85rem 1.75rem; font-weight: 600; text-decoration: none; }
  </style>
</head>
<body>
  <main class="page-wrapper">
    <div class="card-white">
      <span class="neon-pill-badge bubbly-font mb-2">
        <i class="fa-solid fa-ban"></i> Schedule Override
      </span>
      <h1 class="h2 fw-bold mt-2 mb-4">Block Unavailable Court Hours</h1>

      <form action="manager_action.php" method="POST">
        <input type="hidden" name="action" value="block_hours">

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label form-label-clean">Target Court *</label>
            <select name="court_id" class="form-select form-select-clean" required>
              <?php while ($c = sqlsrv_fetch_array($resCourts, SQLSRV_FETCH_ASSOC)): ?>
                <option value="<?php echo $c['court_id']; ?>">
                  <?php echo htmlspecialchars($c['venue_name'] . ' — ' . $c['court_name']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Block Date *</label>
            <input type="date" name="block_date" class="form-control form-control-clean" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Start Time *</label>
            <input type="time" name="start_time" class="form-control form-control-clean" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">End Time *</label>
            <input type="time" name="end_time" class="form-control form-control-clean" required>
          </div>
          <div class="col-12">
            <label class="form-label form-label-clean">Reason (Maintenance / Holiday / Tournament) *</label>
            <input type="text" name="reason" class="form-control form-control-clean" placeholder="e.g., Court Resurfacing & Net Maintenance" required>
          </div>
        </div>

        <div class="d-flex justify-content-between gap-3">
          <a href="manager_dashboard.php" class="btn btn-pill-outline bubbly-font">Cancel</a>
          <button type="submit" class="btn btn-neon-cta bubbly-font">Block Time Window</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
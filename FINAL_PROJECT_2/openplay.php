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

$group_by = $_GET['group_by'] ?? 'date';

if ($group_by === 'venue') {
    $sql = "SELECT o.session_id, o.title, o.skill_level, o.session_date, o.start_time, o.end_time, o.max_players, o.fee_per_player,
                   c.court_name, v.venue_name
            FROM pickme_openplay o
            INNER JOIN pickme_courts c ON o.court_id = c.court_id
            INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
            ORDER BY v.venue_name ASC, o.session_date ASC, o.start_time ASC";
} else {
    $sql = "SELECT o.session_id, o.title, o.skill_level, o.session_date, o.start_time, o.end_time, o.max_players, o.fee_per_player,
                   c.court_name, v.venue_name
            FROM pickme_openplay o
            INNER JOIN pickme_courts c ON o.court_id = c.court_id
            INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
            ORDER BY o.session_date ASC, o.start_time ASC";
}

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
  <title>PICK ME | Pickleball Open Play Sessions</title>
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
    .bubbly-font, .brand-font, h1, h2, h3 { font-family: 'Fredoka', cursive, sans-serif; }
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
    .page-wrapper { max-width: 1040px; width: 100%; margin: 2.75rem auto; padding: 0 1.25rem; flex: 1; }
    .card-white { background-color: var(--surface-white); border: 1.5px solid var(--ink-dark); border-radius: 32px; padding: 2.25rem; box-shadow: 0 20px 45px rgba(22, 24, 23, 0.07); }
    .neon-pill-badge { display: inline-flex; align-items: center; gap: 0.45rem; background-color: var(--neon-green); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.35rem 1rem; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; }
    .soft-pill-badge { display: inline-flex; align-items: center; background-color: var(--surface-soft); border: 1px solid var(--border-subtle); border-radius: 999px; padding: 0.35rem 0.9rem; font-size: 0.78rem; font-weight: 700; }
    .page-title { font-size: clamp(2rem, 4vw, 2.85rem); font-weight: 600; line-height: 1.08; }
    .page-title span { font-style: italic; background: linear-gradient(transparent 60%, var(--neon-green) 60%); padding: 0 0.2rem; }
    .category-divider { font-size: 1rem; font-weight: 600; text-transform: uppercase; padding-bottom: 0.65rem; border-bottom: 1.5px solid var(--ink-dark); }
    .roster-box { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 16px; padding: 0.9rem 1.1rem; font-size: 0.9rem; }
    .form-select-clean { background-color: var(--surface-soft); border: 1.5px solid #d4d4d8; border-radius: 999px; font-size: 0.88rem; font-weight: 700; padding: 0.45rem 1rem; }
    .btn-neon-sm { background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.25rem; font-size: 0.88rem; font-weight: 700; box-shadow: 0 4px 0 var(--ink-dark); }
    .btn-pill-outline-sm { background-color: #ffffff; color: var(--ink-dark); border: 1.5px solid var(--ink-dark); border-radius: 999px; padding: 0.45rem 1.15rem; font-size: 0.88rem; font-weight: 600; }
    .btn-danger-pill-sm { background-color: #ffffff; color: #dc2626; border: 1.5px solid #dc2626; border-radius: 999px; padding: 0.45rem 1.1rem; font-size: 0.88rem; font-weight: 700; }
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
            <li class="nav-item"><a class="nav-link active" href="openplay.php">Open Play</a></li>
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
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="neon-pill-badge bubbly-font mb-2">
          <i class="fa-solid fa-users"></i> Live Roster &amp; Slots
        </span>
        <h1 class="page-title mb-1">Upcoming <span>Open Play</span> Sessions</h1>
        <p class="text-muted mb-0">Inspect available slots, view registered players, and join solo or reserve multiple slots.</p>
      </div>

      <div class="d-flex align-items-center gap-2">
        <span class="small fw-bold text-uppercase text-muted">Categorize:</span>
        <a href="openplay.php?group_by=date" class="btn <?php echo ($group_by === 'date') ? 'btn-neon-sm' : 'btn-pill-outline-sm'; ?> bubbly-font text-decoration-none">By Date</a>
        <a href="openplay.php?group_by=venue" class="btn <?php echo ($group_by === 'venue') ? 'btn-neon-sm' : 'btn-pill-outline-sm'; ?> bubbly-font text-decoration-none">By Venue</a>
      </div>
    </div>

    <?php
    $currentGroup = '';
    while ($op = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)):
        $sid = $op['session_id'];
        $dateLabel = ($op['session_date'] instanceof DateTime) ? $op['session_date']->format('F j, Y') : '';
        $startLabel = ($op['start_time'] instanceof DateTime) ? $op['start_time']->format('g:i A') : '';
        $endLabel = ($op['end_time'] instanceof DateTime) ? $op['end_time']->format('g:i A') : '';

        $groupHeader = ($group_by === 'venue') ? $op['venue_name'] : ($dateLabel . ' — ' . $op['venue_name']);

        // Fetch Roster & Total Reserved Slots
        $sqlRoster = "SELECT r.slots_reserved, d.first_name, d.last_name
                      FROM pickme_openplay_roster r
                      INNER JOIN pickme_details d ON r.Acc_No = d.Acc_No
                      WHERE r.session_id = '$sid'";
        $resRoster = sqlsrv_query($connect, $sqlRoster);

        $totalReserved = 0;
        $namesList = [];
        while ($p = sqlsrv_fetch_array($resRoster, SQLSRV_FETCH_ASSOC)) {
            $sCount = (int)$p['slots_reserved'];
            $totalReserved += $sCount;
            $namesList[] = htmlspecialchars($p['first_name'] . ' ' . substr($p['last_name'], 0, 1) . '. (' . $sCount . ' slot' . ($sCount > 1 ? 's' : '') . ')');
        }
        $slotsOpen = (int)$op['max_players'] - $totalReserved;
    ?>

      <?php if ($groupHeader !== $currentGroup): ?>
        <?php $currentGroup = $groupHeader; ?>
        <h2 class="category-divider mt-4 mb-4"><?php echo htmlspecialchars($currentGroup); ?></h2>
      <?php endif; ?>

      <div class="card-white mb-4">
        <div class="row g-4 align-items-center">
          <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <span class="neon-pill-badge bubbly-font"><?php echo $slotsOpen; ?> of <?php echo (int)$op['max_players']; ?> Slots Open</span>
              <span class="soft-pill-badge"><?php echo htmlspecialchars($op['skill_level']); ?></span>
              <span class="fw-bold fs-6">&#8369;<?php echo number_format((float)$op['fee_per_player'], 2); ?> / slot</span>
            </div>
            <h3 class="h3 fw-semibold mb-1"><?php echo htmlspecialchars($op['title']); ?></h3>
            <p class="small text-muted fw-semibold mb-3">
              <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($op['venue_name'] . ' — ' . $op['court_name'] . ' • ' . $dateLabel . ' (' . $startLabel . ' – ' . $endLabel . ')'); ?>
            </p>

            <div class="roster-box">
              <strong class="d-block small text-uppercase mb-1">Registered Players (<?php echo $totalReserved . ' / ' . (int)$op['max_players']; ?>):</strong>
              <span class="text-muted fw-semibold">
                <?php echo (count($namesList) > 0) ? implode(', ', $namesList) : 'No players registered yet. Be the first to say Pick Me!'; ?>
              </span>
            </div>
          </div>

          <div class="col-lg-5 text-lg-end">
            <form action="openplay_action.php" method="POST" class="d-inline-flex flex-wrap align-items-center justify-content-lg-end gap-2 mb-2">
              <input type="hidden" name="action" value="join">
              <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
              <label class="small fw-bold text-uppercase text-muted">Slots:</label>
              <select name="slots" class="form-select-clean">
                <option value="1">1 Slot (Solo)</option>
                <option value="2">2 Slots</option>
                <option value="3">3 Slots</option>
                <option value="4">4 Slots</option>
              </select>
              <button type="submit" class="btn btn-neon-sm bubbly-font">Join Session</button>
            </form>

            <form action="openplay_action.php" method="POST" class="d-inline-block ms-1">
              <input type="hidden" name="action" value="leave">
              <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
              <button type="submit" class="btn btn-danger-pill-sm bubbly-font">Leave</button>
            </form>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </main>

  <footer class="footer-monotone d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-2">
      <span class="brand-font fs-4 fw-bold text-dark">PICK ME</span>
      <span class="small text-muted ms-2">&copy; 2026 Pickleball Court Booking &amp; Open Play</span>
    </div>
  </footer>
</body>
</html>
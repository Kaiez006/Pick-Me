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

$sort = ($_GET['sort'] ?? 'date') === 'venue' ? 'venue' : 'date';
$orderBy = ($sort === 'venue')
    ? "v.venue_name ASC, o.session_date ASC, o.start_time ASC"
    : "o.session_date ASC, v.venue_name ASC, o.start_time ASC";

$sql = "SELECT o.session_id, o.title, o.skill_level, o.session_date, o.start_time, o.end_time,
               o.max_players, o.fee_per_player,
               c.court_id, c.court_name, c.court_image,
               v.venue_name, v.city, v.cover_image
        FROM pickme_openplay o
        INNER JOIN pickme_courts c ON o.court_id = c.court_id
        INNER JOIN pickme_venues v ON c.venue_id = v.venue_id
        ORDER BY $orderBy";

$result = sqlsrv_query($connect, $sql);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}

$sessions = [];
while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
    $sid = $row['session_id'];

    $sqlRoster = "SELECT r.Acc_No, r.slots_reserved, d.first_name, d.last_name
                  FROM pickme_openplay_roster r
                  LEFT JOIN pickme_details d ON r.Acc_No = d.Acc_No
                  WHERE r.session_id = ?
                  ORDER BY r.joined_at ASC";
    $resRoster = sqlsrv_query($connect, $sqlRoster, [$sid]);

    $players = [];
    $filledSlots = 0;
    if ($resRoster !== false) {
        while ($r = sqlsrv_fetch_array($resRoster, SQLSRV_FETCH_ASSOC)) {
            $slots = (int)$r['slots_reserved'];
            $filledSlots += $slots;
            $fName = strtolower(trim($r['first_name'] ?? 'player'));
            $lInit = !empty($r['last_name']) ? ' ' . strtolower(substr(trim($r['last_name']), 0, 1)) . '.' : '';
            $slotLabel = ($slots === 1) ? '1 slot' : $slots . ' slots';
            $players[] = htmlspecialchars($fName . $lInit . ' (' . $slotLabel . ')');
        }
    }

    $row['players'] = $players;
    $row['filled_slots'] = $filledSlots;
    $sessions[] = $row;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Upcoming Open Play Sessions</title>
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
    .bubbly-font, .brand-font, h1, h2, h3 { font-family: 'Fredoka', cursive, sans-serif; }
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
    .page-title { font-size: clamp(2rem, 4vw, 2.85rem); font-weight: 600; line-height: 1.08; margin-bottom: 0.4rem; }
    .page-title span { font-style: italic; background: linear-gradient(transparent 60%, var(--neon-green) 60%); padding: 0 0.25rem; }
    .sort-pill {
      display: inline-flex; align-items: center; border-radius: 999px;
      padding: 0.4rem 1.1rem; font-size: 0.82rem; font-weight: 700;
      border: 1.5px solid var(--ink-dark); text-decoration: none; color: var(--ink-dark);
      background-color: #ffffff;
    }
    .sort-pill.active { background-color: var(--neon-green); }
    .group-divider {
      font-size: 0.82rem; font-weight: 800; letter-spacing: 0.04em;
      text-transform: uppercase; padding-bottom: 0.65rem;
      border-bottom: 1.5px solid var(--ink-dark); margin: 2rem 0 1.35rem;
    }
    .card-white {
      background-color: var(--surface-white); border: 1.5px solid var(--ink-dark);
      border-radius: 32px; padding: 1.85rem 2rem;
      box-shadow: 0 16px 35px rgba(22, 24, 23, 0.05);
    }
    .session-court-img {
      width: 230px; height: 185px; object-fit: cover; flex-shrink: 0;
      border-radius: 20px; border: 1.5px solid var(--ink-dark);
    }
    .roster-box {
      background-color: var(--surface-soft); border: 1px solid #d4d4d8;
      border-radius: 16px; padding: 0.85rem 1.1rem; max-width: 480px;
    }
    .form-select-pill {
      background-color: #ffffff; border: 1.5px solid #d4d4d8;
      border-radius: 999px; padding: 0.45rem 1.1rem; font-size: 0.85rem; font-weight: 600;
    }
    .btn-neon-sm {
      background-color: var(--neon-green); color: var(--ink-dark); border: 1.5px solid var(--ink-dark);
      border-radius: 999px; padding: 0.48rem 1.3rem; font-size: 0.86rem; font-weight: 700;
    }
    .btn-leave-pill {
      background-color: #ffffff; color: #b91c1c; border: 1.5px solid #b91c1c;
      border-radius: 999px; padding: 0.35rem 1.15rem; font-size: 0.82rem; font-weight: 700;
    }
    .footer-monotone { border-top: 1px solid var(--border-subtle); max-width: 960px; width: 100%; margin: 0 auto; padding: 1.75rem 1.25rem 2.25rem; }
    @media (max-width: 991px) {
      .navbar-glass-pill { border-radius: 24px; }
      .nav-toggle-checkbox:checked ~ .navbar-collapse { display: block; }
      .session-court-img { width: 100%; height: 200px; }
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
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
      <div>
        <span class="neon-pill-badge bubbly-font mb-3">
          <i class="fa-solid fa-users"></i> Live Roster &amp; Slots
        </span>
        <h1 class="page-title">Upcoming <span>Open Play</span> Sessions</h1>
        <p class="text-muted mb-0">Inspect available slots, view registered players, and join solo or reserve multiple slots.</p>
      </div>

      <div class="d-flex align-items-center gap-2">
        <span class="small fw-bold text-uppercase text-muted me-1">Categorize:</span>
        <a href="openplay.php?sort=date" class="sort-pill bubbly-font <?php echo ($sort === 'date') ? 'active' : ''; ?>">By Date</a>
        <a href="openplay.php?sort=venue" class="sort-pill bubbly-font <?php echo ($sort === 'venue') ? 'active' : ''; ?>">By Venue</a>
      </div>
    </div>

    <?php if (count($sessions) === 0): ?>
      <div class="card-white text-center py-5">
        <h3 class="h4 fw-bold">No Open Play Sessions Scheduled</h3>
        <p class="text-muted mb-0">Check back soon or ask a Facility Manager to publish a session in the Manager Panel.</p>
      </div>
    <?php else: ?>
      <?php $currentGroup = ''; ?>
      <?php foreach ($sessions as $s): ?>
        <?php
          $dateObj = ($s['session_date'] instanceof DateTime) ? $s['session_date'] : new DateTime((string)$s['session_date']);
          $dateFormatted = $dateObj->format('F j, Y');
          $startStr = ($s['start_time'] instanceof DateTime) ? $s['start_time']->format('g:i A') : (string)$s['start_time'];
          $endStr = ($s['end_time'] instanceof DateTime) ? $s['end_time']->format('g:i A') : (string)$s['end_time'];

          $groupHeading = ($sort === 'venue')
              ? strtoupper($s['venue_name'] . ' — ' . $dateFormatted)
              : strtoupper($dateFormatted . ' — ' . $s['venue_name']);

          $maxPlayers = (int)$s['max_players'];
          $filledSlots = (int)$s['filled_slots'];
          $openSlots = max(0, $maxPlayers - $filledSlots);
          $displayImg = !empty($s['court_image']) ? $s['court_image'] : ($s['cover_image'] ?? '');
        ?>

        <?php if ($groupHeading !== $currentGroup): ?>
          <?php $currentGroup = $groupHeading; ?>
          <div class="group-divider"><?php echo htmlspecialchars($currentGroup); ?></div>
        <?php endif; ?>

        <div class="card-white mb-4">
          <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">

            <?php if ($displayImg !== ''): ?>
              <img src="<?php echo htmlspecialchars($displayImg); ?>" alt="<?php echo htmlspecialchars($s['court_name']); ?>" class="session-court-img">
            <?php endif; ?>

            <div class="flex-grow-1">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="neon-pill-badge bubbly-font"><?php echo $openSlots; ?> OF <?php echo $maxPlayers; ?> SLOTS OPEN</span>
                <span class="soft-pill-badge"><?php echo htmlspecialchars($s['skill_level']); ?></span>
                <strong class="ms-1">&#8369;<?php echo number_format((float)$s['fee_per_player'], 2); ?> / slot</strong>
              </div>

              <h2 class="h3 fw-bold mb-1"><?php echo htmlspecialchars($s['title']); ?></h2>
              <p class="small text-muted fw-semibold mb-3">
                <i class="fa-solid fa-location-dot me-1"></i>
                <?php echo htmlspecialchars($s['venue_name'] . ' — ' . $s['court_name'] . ' • ' . $dateFormatted . ' (' . $startStr . ' – ' . $endStr . ')'); ?>
              </p>

              <div class="roster-box">
                <div class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 0.72rem;">
                  Registered Players (<?php echo $filledSlots; ?> / <?php echo $maxPlayers; ?>):
                </div>
                <div class="small text-dark">
                  <?php
                    echo count($s['players']) > 0
                        ? implode(', ', $s['players'])
                        : 'No players registered yet. Be the first to say Pick Me!';
                  ?>
                </div>
              </div>
            </div>

            <div class="d-flex flex-column align-items-lg-end gap-2">
              <form action="openplay_action.php" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="action" value="join">
                <input type="hidden" name="session_id" value="<?php echo $s['session_id']; ?>">
                <span class="small fw-bold text-uppercase text-muted">Slots:</span>
                <select name="slots" class="form-select-pill" <?php echo ($openSlots === 0) ? 'disabled' : ''; ?>>
                  <option value="1">1 Slot (Solo)</option>
                  <?php if ($openSlots >= 2): ?><option value="2">2 Slots</option><?php endif; ?>
                  <?php if ($openSlots >= 3): ?><option value="3">3 Slots</option><?php endif; ?>
                  <?php if ($openSlots >= 4): ?><option value="4">4 Slots</option><?php endif; ?>
                </select>
                <button type="submit" class="btn btn-neon-sm bubbly-font" <?php echo ($openSlots === 0) ? 'disabled' : ''; ?>>
                  <?php echo ($openSlots === 0) ? 'Full' : 'Join Session'; ?>
                </button>
              </form>

              <form action="openplay_action.php" method="POST">
                <input type="hidden" name="action" value="leave">
                <input type="hidden" name="session_id" value="<?php echo $s['session_id']; ?>">
                <button type="submit" class="btn btn-leave-pill bubbly-font">Leave</button>
              </form>
            </div>

          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <footer class="footer-monotone d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-2">
      <span class="brand-font fs-4 fw-bold text-dark">PICK ME</span>
      <span class="small text-muted ms-2">&copy; 2026 Pickleball Court Booking &amp; Open Play</span>
    </div>
  </footer>
</body>
</html>
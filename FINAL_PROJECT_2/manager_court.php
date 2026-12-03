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

$edit_id = $_GET['edit_id'] ?? '';
$court = null;
if ($edit_id !== '') {
    $resEdit = sqlsrv_query($connect, "SELECT * FROM pickme_courts WHERE court_id = '$edit_id'");
    $court = sqlsrv_fetch_array($resEdit, SQLSRV_FETCH_ASSOC);
}

$resVenues = sqlsrv_query($connect, "SELECT venue_id, venue_name FROM pickme_venues ORDER BY venue_name ASC");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Manage Court Rental</title>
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
        <i class="fa-solid fa-table-tennis-paddle-ball"></i> Court Setup
      </span>
      <h1 class="h2 fw-bold mt-2 mb-4"><?php echo $court ? 'Edit Court Rental' : 'Add New Court Rental'; ?></h1>

      <form action="manager_action.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_court">
        <input type="hidden" name="court_id" value="<?php echo htmlspecialchars($court['court_id'] ?? ''); ?>">

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label form-label-clean">Select Venue *</label>
            <select name="venue_id" class="form-select form-select-clean" required>
              <?php while ($v = sqlsrv_fetch_array($resVenues, SQLSRV_FETCH_ASSOC)): ?>
                <option value="<?php echo $v['venue_id']; ?>" <?php echo (($court['venue_id'] ?? '') == $v['venue_id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($v['venue_name']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">Court Name *</label>
            <input type="text" name="court_name" class="form-control form-control-clean" value="<?php echo htmlspecialchars($court['court_name'] ?? ''); ?>" placeholder="Court 1 (Championship)" required>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Surface Type *</label>
            <input type="text" name="surface_type" class="form-control form-control-clean" value="<?php echo htmlspecialchars($court['surface_type'] ?? 'Cushioned Acrylic'); ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Hourly Rate (PHP) *</label>
            <input type="number" step="0.01" name="hourly_rate" class="form-control form-control-clean" value="<?php echo htmlspecialchars($court['hourly_rate'] ?? '450.00'); ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Status *</label>
            <select name="status" class="form-select form-select-clean">
              <option value="Available" <?php echo (($court['status'] ?? '') === 'Available') ? 'selected' : ''; ?>>Available</option>
              <option value="Maintenance" <?php echo (($court['status'] ?? '') === 'Maintenance') ? 'selected' : ''; ?>>Maintenance</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label form-label-clean">Court Photo (JPG, JPEG, PNG, JFIF)</label>
            <input type="file" name="court_image" accept=".jpg,.jpeg,.png,.jfif" class="form-control form-control-clean">
            <?php if (!empty($court['court_image'])): ?>
              <div class="mt-2">
                <span class="small text-muted d-block mb-1">Current Court Photo:</span>
                <img src="<?php echo htmlspecialchars($court['court_image']); ?>" alt="Current Court" style="height: 110px; border-radius: 14px; border: 1.5px solid #161817; object-fit: cover;">
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="d-flex justify-content-between gap-3">
          <a href="manager_dashboard.php" class="btn btn-pill-outline bubbly-font">Cancel</a>
          <button type="submit" class="btn btn-neon-cta bubbly-font">Save Court</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
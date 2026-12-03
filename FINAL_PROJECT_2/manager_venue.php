<?php
session_start();
if (!isset($_SESSION['Acc_No']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    die("Access Denied. <a href='login.html'>Log In</a>");
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PICK ME | Register Venue</title>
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
        <i class="fa-solid fa-building"></i> Venue Management
      </span>
      <h1 class="h2 fw-bold mt-2 mb-4">Register New Pickleball Venue</h1>

      <form action="manager_action.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create_venue">
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label form-label-clean">Venue Name *</label>
            <input type="text" name="venue_name" class="form-control form-control-clean" placeholder="e.g., Dasma Dink Club" required>
          </div>
          <div class="col-md-6">
            <label class="form-label form-label-clean">City *</label>
            <input type="text" name="city" class="form-control form-control-clean" placeholder="Dasmariñas" required>
          </div>
          <div class="col-12">
            <label class="form-label form-label-clean">Complete Street Address *</label>
            <input type="text" name="address" class="form-control form-control-clean" required>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Environment *</label>
            <select name="court_environment" class="form-select form-select-clean" required>
              <option value="Indoor">Indoor</option>
              <option value="Outdoor Covered">Outdoor Covered</option>
              <option value="Outdoor Open">Outdoor Open</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Opening Time *</label>
            <input type="time" name="open_time" class="form-control form-control-clean" value="06:00" required>
          </div>
          <div class="col-md-4">
            <label class="form-label form-label-clean">Closing Time *</label>
            <input type="time" name="close_time" class="form-control form-control-clean" value="22:00" required>
          </div>
          <div class="col-12">
            <label class="form-label form-label-clean">Venue Cover Photo (Optional)</label>
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.jfif" class="form-control form-control-clean">
          </div>
        </div>
        <div class="d-flex justify-content-between gap-3">
          <a href="manager_dashboard.php" class="btn btn-pill-outline bubbly-font">Back to Panel</a>
          <button type="submit" class="btn btn-neon-cta bubbly-font">Save Venue</button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
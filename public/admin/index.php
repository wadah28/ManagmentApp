<?php
// public/admin/index.php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/users_storage.php';

// Only admins allowed
require_role('admin');

// Small helper stats
$users = load_users();
$userCount = count($users);

$dataFile = __DIR__ . '/../../data/uploads.json';
$uploads = [];
if (is_file($dataFile)) {
    $json = file_get_contents($dataFile);
    $uploads = json_decode($json, true) ?: [];
}
$uploadCount   = count($uploads);
$adminUsername = current_username();
?>
<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin-Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="#">Admin Dashboard</a>
        <div class="d-flex">
          <span class="navbar-text text-white me-3"><?= htmlspecialchars($adminUsername) ?></span>
          <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
      </div>
    </nav>

    <main class="container py-5">
      <h1 class="text-center mb-4">Willkommen, Admin!</h1>

      <!-- Small stats -->
      <div class="row text-center mb-5">
        <div class="col-md-6 mb-3">
          <div class="card border-0 shadow-sm">
            <div class="card-body">
              <h5 class="card-title">👥 Benutzer</h5>
              <p class="display-6 mb-0"><?= $userCount ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-6 mb-3">
          <div class="card border-0 shadow-sm">
            <div class="card-body">
              <h5 class="card-title">🖼 Hochgeladene Sätze</h5>
              <p class="display-6 mb-0"><?= $uploadCount ?></p>
            </div>
          </div>
        </div>
      </div>

      <!-- Navigation cards -->
      <div class="row justify-content-center g-4">
        <div class="col-md-5">
          <div class="card shadow-lg border-0 text-center h-100">
            <div class="card-body d-flex flex-column justify-content-center">
              <h4 class="card-title mb-3">👥 Benutzerverwaltung</h4>
              <p class="text-muted">Benutzer hinzufügen, Rollen ändern, löschen.</p>
              <a href="benutzer.php" class="btn btn-primary mt-3">Zur Benutzerverwaltung</a>
            </div>
          </div>
        </div>

        <div class="col-md-5">
          <div class="card shadow-lg border-0 text-center h-100">
            <div class="card-body d-flex flex-column justify-content-center">
              <h4 class="card-title mb-3">🖼 Fotos & Uploads</h4>
              <p class="text-muted">Alle Uploads durchsuchen, sortiert nach Person.</p>
              <a href="fotos.php" class="btn btn-primary mt-3">Zu den Fotos</a>
            </div>
          </div>
        </div>
      </div>
    </main>

    <footer class="text-center mt-5 text-muted">
      <small>&copy; <?= date('Y') ?> Reinigungsfirma Adminbereich</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>

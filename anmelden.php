<?php

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Nur zum Testen – nie Passwörter so ausgeben!
    $msg = 'User: ' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') .
           ' | Pass: ' . htmlspecialchars($password, ENT_QUOTES, 'UTF-8');
}
?>




<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="d-flex align-items-center justify-content-center vh-100 bg-light">

    <div class="card shadow p-4" style="width: 22rem;">
      <h3 class="text-center mb-3">Anmelden</h3>
      <form action="anmelden.php" method="post">
        <div class="mb-3">
          <label for="email" class="form-label">Email-Adresse</label>
          <input type="email" class="form-control" id="email" placeholder="name@example.com">
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Passwort</label>
          <input type="password" class="form-control" id="password" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary w-100">Einloggen</button>
      </form>
      <p class="text-center mt-3 mb-0">
        <a href="#">Passwort vergessen?</a>
      </p>
    </div>
    
    <div>
      <?= $msg ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>

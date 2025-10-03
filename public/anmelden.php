<?php
$error = "";

$adminEmail = "admin@test.de";
$adminPass  = "123456";
$mitarbeiterEmail = "user@test.de";
$mitarbeiterPass  = "654321";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  // Formulardaten holen
  $email = $_POST['email'] ?? '';
  $pass  = $_POST['password'] ?? '';

  // Validation 
  if ($email === '') {
    $error = 'Email darf nicht leer sein';
  } elseif ($pass === '') {
    $error = 'Passwort darf nicht leer sein';
  }

  // Auth
  if ($error === '') {
    if ($email === $adminEmail && $pass === $adminPass) {
      header("Location: admin.php"); exit;
    } elseif ($email === $mitarbeiterEmail && $pass === $mitarbeiterPass) {
      header("Location: mitarbeiter.php"); exit;
    } else {
      $error = "Falsche Anmeldedaten";
    }
  }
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

      <?php if ($error !== ""): ?>
        <div class="alert alert-danger py-2">
          <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') ?>" method="post" novalidate>
        <div class="mb-3">
          <label for="email" class="form-label">Email-Adresse</label>
          <input
            type="email"
            class="form-control"
            id="email"
            name="email"
            placeholder="name@example.com"
            required
          >
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Passwort</label>
          <input
            type="password"
            class="form-control"
            id="password"
            name="password"      
            placeholder="passwort"
            required
          >
        </div>
        <button type="submit" class="btn btn-primary w-100">Einloggen</button>
      </form>

      <p class="text-center mt-3 mb-0">
        <a href="#">Passwort vergessen?</a><br>
        <a href="home.php">Hauptseite</a>
      </p>
    </div>
   
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>

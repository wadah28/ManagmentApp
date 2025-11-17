<?php
// public/anmelden.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/users_storage.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass     = $_POST['password'] ?? '';

    if ($username === '') {
        $error = 'Benutzername darf nicht leer sein.';
    } elseif ($pass === '') {
        $error = 'Passwort darf nicht leer sein.';
    } else {
        $users = load_users();
        if (!isset($users[$username])) {
            $error = 'Falsche Anmeldedaten.';
        } else {
            $stored   = $users[$username]['password'];
            $role     = $users[$username]['role'] ?? 'mitarbeiter';
            $login_ok = false;

            $pepper      = defined('PASSWORD_PEPPER') ? PASSWORD_PEPPER : '';
            $pw_to_check = $pass . $pepper;

            // aktuelles Hash-Verfahren
            if (password_verify($pw_to_check, $stored)) {
                $login_ok = true;
                // ggf. rehashen
                if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                    $users[$username]['password'] = password_hash($pw_to_check, PASSWORD_DEFAULT);
                    save_users($users);
                }
            }
            // Legacy-Fall: altes sha256-Hash ohne Pepper
            elseif (strlen($stored) === 64 && hash_equals($stored, hash('sha256', $pass))) {
                $users[$username]['password'] = password_hash($pass . $pepper, PASSWORD_DEFAULT);
                save_users($users);
                $login_ok = true;
            }

            if ($login_ok) {
                $_SESSION['user'] = ['username' => $username, 'role' => $role];
                if ($role === 'admin') {
                    header('Location: admin/index.php'); 
                    exit;
                } else {
                    header('Location: mitarbeiter.php'); 
                    exit;
                }
            } else {
                $error = 'Falsche Anmeldedaten.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Anmelden</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center vh-100 bg-light">

<div class="card shadow p-4" style="width: 22rem;">
  <h3 class="text-center mb-3">Anmelden</h3>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
  <?php endif; ?>

  <form action="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') ?>" method="post" novalidate>
    <div class="mb-3">
      <label for="username" class="form-label">Benutzername</label>
      <input 
        type="text" 
        class="form-control" 
        id="username" 
        name="username" 
        value="<?= e($username) ?>" 
        placeholder="z.B. max.muster" 
        required
      >
    </div>
    <div class="mb-3">
      <label for="password" class="form-label">Passwort</label>
      <input type="password" class="form-control" id="password" name="password" placeholder="Dein Passwort" required>
    </div>
    <button type="submit" class="btn btn-primary w-100">Einloggen</button>
  </form>

  <p class="text-center mt-3 mb-0">
    <!-- Trigger as link but open modal -->
    <a href="#" id="forgotLink">Passwort vergessen?</a>
  </p>
</div>

<!-- Passwort-Info Modal -->
<div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true" aria-labelledby="forgotModalLabel">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="forgotModalLabel">Passwort zurücksetzen</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Bitte wende dich für Änderungen an die zuständige Stelle:</p>
        <ul class="mb-0">
          <li><span class="badge bg-primary me-1">Admin</span> → an die <strong>Moderation</strong> wenden.</li>
          <li><span class="badge bg-secondary me-1">Mitarbeiter</span> → an die <strong>Admins</strong> wenden.</li>
        </ul>
        <hr>
        <small class="text-muted">
          Tipp: Wenn du dir unsicher bist, welche Rolle du hast, frage kurz im Team nach.
        </small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Verstanden</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById('forgotLink').addEventListener('click', function (e) {
    e.preventDefault();
    new bootstrap.Modal(document.getElementById('forgotModal')).show();
  });
</script>
</body>
</html>

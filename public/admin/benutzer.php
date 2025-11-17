<?php
// public/admin/benutzer.php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/users_storage.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin'); // Zugriffsschutz

// CSRF token
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_admin'];

$messages = [];
$errors = [];

function count_admins(array $users): int {
    $c = 0;
    foreach ($users as $u) {
        if (($u['role'] ?? '') === 'admin') $c++;
    }
    return $c;
}

$me    = current_username();
$users = load_users();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($csrf, $token)) {
        $errors[] = 'Ungültige Anfrage (CSRF).';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_user') {
            $username = trim($_POST['username'] ?? '');
            $pass     = $_POST['password'] ?? '';
            $role     = $_POST['role'] ?? 'mitarbeiter';

            // Sehr einfache Username-Validierung: 3–50 Zeichen, Buchstaben/Zahlen/._-
            if ($username === '' || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
                $errors[] = 'Bitte einen gültigen Benutzernamen angeben (3–50 Zeichen, nur Buchstaben, Ziffern, Punkt, Unterstrich, Bindestrich).';
            } elseif (strlen($pass) < 8) {
                $errors[] = 'Passwort muss mindestens 8 Zeichen lang sein.';
            } elseif (isset($users[$username])) {
                $errors[] = 'Benutzer existiert bereits.';
            } else {
                $pepper = defined('PASSWORD_PEPPER') ? PASSWORD_PEPPER : '';
                $hash   = password_hash($pass . $pepper, PASSWORD_DEFAULT);
                $users[$username] = [
                    'password' => $hash,
                    'role'     => $role,
                ];
                if (save_users($users)) {
                    $messages[] = "Benutzer " . e($username) . " angelegt.";
                } else {
                    $errors[] = 'Fehler beim Speichern.';
                }
            }
        }
        elseif ($action === 'change_role') {
            $target = $_POST['target'] ?? '';
            $newrole = $_POST['newrole'] ?? '';
            if ($target === '' || !isset($users[$target])) {
                $errors[] = 'Benutzer nicht gefunden.';
            } elseif (!in_array($newrole, ['admin','mitarbeiter'])) {
                $errors[] = 'Ungültige Rolle.';
            } else {
                if ($target === $me && $newrole !== 'admin') {
                    $errors[] = 'Du kannst dir nicht selbst die Admin-Rechte entziehen.';
                } else {
                    if (($users[$target]['role'] ?? '') === 'admin' && $newrole !== 'admin') {
                        $admins = count_admins($users);
                        if ($admins <= 1) {
                            $errors[] = 'Operation nicht erlaubt: mindestens ein Admin muss bestehen bleiben.';
                        }
                    }
                }
                if (empty($errors)) {
                    $users[$target]['role'] = $newrole;
                    if (save_users($users)) {
                        $messages[] = 'Rolle von ' . e($target) . ' geändert.';
                    } else {
                        $errors[] = 'Fehler beim Speichern.';
                    }
                }
            }
        }
        elseif ($action === 'reset_password') {
            $target = $_POST['target'] ?? '';
            $newpw  = $_POST['newpassword'] ?? '';
            if ($target === '' || !isset($users[$target])) {
                $errors[] = 'Benutzer nicht gefunden.';
            } elseif (strlen($newpw) < 8) {
                $errors[] = 'Neues Passwort muss mindestens 8 Zeichen haben.';
            } else {
                $pepper = defined('PASSWORD_PEPPER') ? PASSWORD_PEPPER : '';
                $users[$target]['password'] = password_hash($newpw . $pepper, PASSWORD_DEFAULT);
                if (save_users($users)) {
                    $messages[] = 'Passwort für ' . e($target) . ' zurückgesetzt.';
                } else {
                    $errors[] = 'Fehler beim Speichern.';
                }
            }
        }
        elseif ($action === 'delete_user') {
            $target = $_POST['target'] ?? '';
            if ($target === '' || !isset($users[$target])) {
                $errors[] = 'Benutzer nicht gefunden.';
            } elseif ($target === $me) {
                $errors[] = 'Du kannst dich nicht selbst löschen.';
            } else {
                if (($users[$target]['role'] ?? '') === 'admin') {
                    $admins = count_admins($users);
                    if ($admins <= 1) {
                        $errors[] = 'Löschen nicht erlaubt: mindestens ein Admin muss bestehen bleiben.';
                    }
                }
                if (empty($errors)) {
                    unset($users[$target]);
                    if (save_users($users)) {
                        $messages[] = 'Benutzer ' . e($target) . ' gelöscht.';
                    } else {
                        $errors[] = 'Fehler beim Speichern.';
                    }
                }
            }
        }
        else {
            $errors[] = 'Unbekannte Aktion.';
        }
    }
    // Reload users after changes
    $users = load_users();
}

$adminUsername = $me;
?>
<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin — Benutzerverwaltung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      .shadow-soft { box-shadow: 0 .5rem 1rem rgba(0,0,0,.08); }
      .table thead th { position: sticky; top: 0; background: #fff; z-index: 1; }
      .badge-you { font-size: .75rem; }
    </style>
  </head>
  <body class="bg-light">
    <!-- NAV -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="./index.php">🧹 Admin</a>
        <div class="ms-auto d-flex align-items-center gap-3">
          <a href="./index.php" class="btn btn-outline-light btn-sm">Dashboard</a>
          <span class="navbar-text text-white small"><?= htmlspecialchars($adminUsername) ?></span>
          <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
      </div>
    </nav>

    <main class="container py-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
          <h1 class="h4 mb-0">Benutzerverwaltung</h1>
          <small class="text-muted">Benutzer anlegen, Rollen ändern, Passwörter zurücksetzen</small>
        </div>
        <div class="d-flex gap-2 mt-2 mt-md-0">
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">+ Neuer Benutzer</button>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger shadow-soft">
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($messages)): ?>
        <div class="alert alert-success shadow-soft">
          <?php foreach ($messages as $m): ?>
            <div><?= e($m) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Search + table card -->
      <div class="card border-0 shadow-soft">
        <div class="card-body">
          <div class="row g-2 align-items-center mb-3">
            <div class="col-sm-6">
              <div class="input-group">
                <span class="input-group-text">🔎</span>
                <input type="text" id="filterInput" class="form-control" placeholder="Suche nach Benutzername oder Rolle…">
              </div>
            </div>
            <div class="col-sm-6 text-sm-end small text-muted">
              Insgesamt: <?= count($users) ?> Benutzer
            </div>
          </div>

          <div class="table-responsive" style="max-height: 60vh;">
            <table class="table table-sm align-middle">
              <thead class="table-light">
                <tr>
                  <th style="width:45%">Benutzername</th>
                  <th style="width:20%">Rolle</th>
                  <th class="text-end" style="width:35%">Aktionen</th>
                </tr>
              </thead>
              <tbody id="userTableBody">
              <?php if (empty($users)): ?>
                <tr><td colspan="3" class="text-muted">Keine Benutzer gefunden.</td></tr>
              <?php else: ?>
                <?php foreach ($users as $username => $data):
                  $role = $data['role'] ?? 'mitarbeiter';
                ?>
                  <tr data-username="<?= e($username) ?>" data-role="<?= e($role) ?>">
                    <td>
                      <?= e($username) ?>
                      <?php if ($username === $me): ?>
                        <span class="badge bg-info text-dark badge-you ms-1">Du</span>
                      <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $role==='admin'?'bg-primary':'bg-secondary' ?>"><?= e($role) ?></span></td>
                    <td class="text-end">
                      <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                          Aktionen
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                          <li>
                            <button 
                              class="dropdown-item"
                              data-bs-toggle="modal"
                              data-bs-target="#roleModal"
                              data-username="<?= e($username) ?>"
                              data-role="<?= e($role) ?>">
                              Rolle ändern
                            </button>
                          </li>
                          <li>
                            <button 
                              class="dropdown-item"
                              data-bs-toggle="modal"
                              data-bs-target="#resetModal"
                              data-username="<?= e($username) ?>">
                              Passwort zurücksetzen
                            </button>
                          </li>
                          <li><hr class="dropdown-divider"></li>
                          <li>
                            <button 
                              class="dropdown-item text-danger"
                              data-bs-toggle="modal"
                              data-bs-target="#deleteModal"
                              data-username="<?= e($username) ?>">
                              Löschen
                            </button>
                          </li>
                        </ul>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>

    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post">
          <div class="modal-header">
            <h5 class="modal-title">Neuen Benutzer anlegen</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="create_user">

            <div class="mb-2">
              <label class="form-label">Benutzername</label>
              <input type="text" name="username" class="form-control" required>
              <div class="form-text">3–50 Zeichen, Buchstaben/Ziffern/._-</div>
            </div>
            <div class="mb-2">
              <label class="form-label">Passwort</label>
              <input type="password" name="password" class="form-control" minlength="8" required>
              <div class="form-text">Mindestens 8 Zeichen.</div>
            </div>
            <div class="mb-2">
              <label class="form-label">Rolle</label>
              <select name="role" class="form-select">
                <option value="mitarbeiter" selected>Mitarbeiter</option>
                <option value="admin">Admin</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Abbrechen</button>
            <button class="btn btn-success" type="submit">Anlegen</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Change Role Modal -->
    <div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post">
          <div class="modal-header">
            <h5 class="modal-title">Rolle ändern</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="change_role">
            <input type="hidden" name="target" id="roleTarget">
            <div class="mb-2">
              <label class="form-label">Benutzer</label>
              <input type="text" id="roleTargetLabel" class="form-control" disabled>
            </div>
            <div class="mb-2">
              <label class="form-label">Neue Rolle</label>
              <select name="newrole" id="roleSelect" class="form-select">
                <option value="mitarbeiter">Mitarbeiter</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="small text-muted">Hinweis: Mindestens ein Admin muss bestehen bleiben.</div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Abbrechen</button>
            <button class="btn btn-primary" type="submit">Speichern</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post">
          <div class="modal-header">
            <h5 class="modal-title">Passwort zurücksetzen</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="target" id="resetTarget">
            <div class="mb-2">
              <label class="form-label">Benutzer</label>
              <input type="text" id="resetTargetLabel" class="form-control" disabled>
            </div>
            <div class="mb-2">
              <label class="form-label">Neues Passwort</label>
              <input type="password" name="newpassword" class="form-control" minlength="8" required>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Abbrechen</button>
            <button class="btn btn-warning" type="submit">Zurücksetzen</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="post">
          <div class="modal-header">
            <h5 class="modal-title">Benutzer löschen</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="target" id="deleteTarget">
            <p class="mb-0">Benutzer <strong id="deleteTargetLabel"></strong> wirklich löschen?</p>
            <small class="text-muted">Hinweis: Mindestens ein Admin muss bestehen bleiben.</small>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Abbrechen</button>
            <button class="btn btn-danger" type="submit">Löschen</button>
          </div>
        </form>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      // Client-Suche
      document.getElementById('filterInput').addEventListener('input', function () {
        var q = this.value.toLowerCase();
        var rows = document.querySelectorAll('#userTableBody tr');
        rows.forEach(function (tr) {
          var username = tr.getAttribute('data-username') || '';
          var role     = tr.getAttribute('data-role') || '';
          var hit = username.toLowerCase().includes(q) || role.toLowerCase().includes(q);
          tr.style.display = hit ? '' : 'none';
        });
      });

      // Modals: Username/Zustand injizieren
      var roleModal   = document.getElementById('roleModal');
      var resetModal  = document.getElementById('resetModal');
      var deleteModal = document.getElementById('deleteModal');

      roleModal.addEventListener('show.bs.modal', function (ev) {
        var btn      = ev.relatedTarget;
        var username = btn.getAttribute('data-username');
        var role     = btn.getAttribute('data-role') || 'mitarbeiter';
        document.getElementById('roleTarget').value      = username;
        document.getElementById('roleTargetLabel').value = username;
        var select = document.getElementById('roleSelect');
        select.value = role;
      });

      resetModal.addEventListener('show.bs.modal', function (ev) {
        var btn      = ev.relatedTarget;
        var username = btn.getAttribute('data-username');
        document.getElementById('resetTarget').value      = username;
        document.getElementById('resetTargetLabel').value = username;
      });

      deleteModal.addEventListener('show.bs.modal', function (ev) {
        var btn      = ev.relatedTarget;
        var username = btn.getAttribute('data-username');
        document.getElementById('deleteTarget').value          = username;
        document.getElementById('deleteTargetLabel').textContent = username;
      });
    </script>
  </body>
</html>

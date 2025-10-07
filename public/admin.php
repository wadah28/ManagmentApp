<?php
// public/admin.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/users_storage.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin'); // Zugriffsschutz

// CSRF token für Admin-Formulare
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_admin'];

$messages = [];
$errors = [];

/**
 * Hilfen
 */
function count_admins(array $users): int {
    $c = 0;
    foreach ($users as $u) {
        if (($u['role'] ?? '') === 'admin') $c++;
    }
    return $c;
}

$me = current_user_email(); // aus includes/auth.php

// Load users
$users = load_users();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($csrf, $token)) {
        $errors[] = 'Ungültige Anfrage (CSRF).';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_user') {
            $email = trim($_POST['email'] ?? '');
            $pass  = $_POST['password'] ?? '';
            $role  = $_POST['role'] ?? 'mitarbeiter';

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Bitte gültige Email angeben.';
            } elseif (strlen($pass) < 8) {
                $errors[] = 'Passwort muss mindestens 8 Zeichen lang sein.';
            } elseif (isset($users[$email])) {
                $errors[] = 'Benutzer existiert bereits.';
            } else {
                $pepper = defined('PASSWORD_PEPPER') ? PASSWORD_PEPPER : '';
                $hash = password_hash($pass . $pepper, PASSWORD_DEFAULT);
                $users[$email] = ['password' => $hash, 'role' => $role];
                if (save_users($users)) {
                    $messages[] = "Benutzer " . e($email) . " angelegt.";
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
                // Schutz: nicht sich selbst zum mitarbeiter machen ohne weiteren Admin
                if ($target === $me && $newrole !== 'admin') {
                    $errors[] = 'Du kannst dich nicht selbst entziehen (Verlust der Admin-Rechte).';
                } else {
                    // wenn wir einen Admin downgraden, prüfen ob noch andere Admins existieren
                    if ($users[$target]['role'] === 'admin' && $newrole !== 'admin') {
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
                // wenn Ziel Admin ist, prüfen ob mehr als 1 Admin existiert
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

    // Reload users from storage in case save_users changed them
    $users = load_users();
}
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin — Benutzerverwaltung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Admin: Benutzerverwaltung</h2>
        <div>
            <a href="home.php" class="btn btn-secondary btn-sm">Zurück</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($messages)): ?>
        <div class="alert alert-success">
            <?php foreach ($messages as $m): ?>
                <div><?= e($m) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-7">
            <div class="card mb-3">
                <div class="card-header">Bestehende Benutzer</div>
                <div class="card-body p-0">
                    <table class="table mb-0 table-sm">
                        <thead>
                        <tr>
                            <th>Email</th>
                            <th>Rolle</th>
                            <th class="text-end">Aktionen</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="3">Keine Benutzer gefunden.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $email => $data): ?>
                                <tr>
                                    <td><?= e($email) ?> <?php if ($email === $me): ?><span class="badge bg-info text-dark">Du</span><?php endif; ?></td>
                                    <td><?= e($data['role'] ?? 'mitarbeiter') ?></td>
                                    <td class="text-end">
                                        <!-- Role Change Form -->
                                        <form class="d-inline-block" method="post" style="display:inline-block;">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="change_role">
                                            <input type="hidden" name="target" value="<?= e($email) ?>">
                                            <select name="newrole" class="form-select form-select-sm d-inline-block" style="width:auto; vertical-align:middle; display:inline-block;">
                                                <option value="mitarbeiter" <?= ($data['role'] ?? '') === 'mitarbeiter' ? 'selected' : '' ?>>Mitarbeiter</option>
                                                <option value="admin" <?= ($data['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                            <button class="btn btn-sm btn-primary" type="submit">Ändern</button>
                                        </form>

                                        <!-- Reset Password Form -->
                                        <form method="post" class="d-inline-block" style="display:inline-block; margin-left:6px;">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="target" value="<?= e($email) ?>">
                                            <input type="password" name="newpassword" placeholder="Neues Passwort" class="form-control form-control-sm d-inline-block" style="width:180px; display:inline-block;">
                                            <button class="btn btn-sm btn-warning" type="submit">Reset</button>
                                        </form>

                                        <!-- Delete Form -->
                                        <form method="post" class="d-inline-block" style="display:inline-block; margin-left:6px;">
                                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="target" value="<?= e($email) ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" onclick="return confirm('Benutzer <?= e($email) ?> wirklich löschen?')">Löschen</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header">Neuen Benutzer anlegen</div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="action" value="create_user">
                        <div class="mb-2">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Passwort</label>
                            <input type="password" name="password" class="form-control" required>
                            <div class="form-text">Mindestens 8 Zeichen empfohlen.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rolle</label>
                            <select name="role" class="form-select">
                                <option value="mitarbeiter" selected>Mitarbeiter</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button class="btn btn-success w-100" type="submit">Anlegen</button>
                    </form>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">Hinweise</div>
                <div class="card-body">
                    <ul class="small mb-0">
                        <li>Passwörter werden sicher gehasht (password_hash).</li>
                        <li>Du kannst dich nicht selbst löschen oder ohne Admin zurückstufen.</li>
                        <li>Beim Reset wird das Passwort sofort aktualisiert.</li>
                        <li>Änderungen werden in <code>data/users.json</code> gespeichert.</li>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

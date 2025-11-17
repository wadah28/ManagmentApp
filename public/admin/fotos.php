<?php
// public/admin/fotos.php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin'); // only admins

$adminUsername = current_username();
$dataFile = __DIR__ . '/../../data/uploads.json';

// load upload log
$entries = [];
if (is_file($dataFile)) {
  $raw = file_get_contents($dataFile);
  $entries = json_decode($raw, true) ?: [];
}

// read filters
$q        = trim($_GET['search'] ?? '');
$userView = trim($_GET['user']   ?? '');
$from     = trim($_GET['from']   ?? ''); // YYYY-MM-DD
$to       = trim($_GET['to']     ?? ''); // YYYY-MM-DD

// normalize date bounds to timestamps (inclusive range)
$fromTs = $from ? strtotime($from . ' 00:00:00') : null;
$toTs   = $to   ? strtotime($to   . ' 23:59:59') : null;

// filter entries by date (uploaded_at)
$filtered = array_filter($entries, function ($e) use ($fromTs, $toTs) {
  $ts = strtotime($e['uploaded_at'] ?? '');
  if (!$ts) return false; // ignore broken rows
  if ($fromTs !== null && $ts < $fromTs) return false;
  if ($toTs   !== null && $ts > $toTs)   return false;
  return true;
});

// group by username and also keep flat per user (for gallery)
$byUser = [];
foreach ($filtered as $e) {
  $username = $e['username'] ?? '';
  if ($username === '') continue;
  if (!isset($byUser[$username])) {
    $byUser[$username] = [
      'username' => $username,
      'sets'     => 0,
      'photos'   => 0,
      'last'     => 0,
      'files'    => [], // flattened for gallery
    ];
  }
  $byUser[$username]['sets']++;
  $countFiles = is_array($e['files'] ?? null) ? count($e['files']) : 0;
  $byUser[$username]['photos'] += $countFiles;

  $ts = strtotime($e['uploaded_at'] ?? '');
  if ($ts && $ts > $byUser[$username]['last']) $byUser[$username]['last'] = $ts;

  // flatten: store each file with stored_name & taken_at
  foreach (($e['files'] ?? []) as $f) {
    if (!is_array($f)) continue;
    $byUser[$username]['files'][] = [
      'stored_name' => $f['stored_name'] ?? '',
      'taken_at'    => $f['taken_at'] ?? '',
      'uploaded_at' => $e['uploaded_at'] ?? '',
    ];
  }
}

// filter users by search (username contains)
if ($q !== '') {
  $qLower = strtolower($q);
  $byUser = array_filter($byUser, function ($u) use ($qLower) {
    return str_contains(strtolower($u['username']), $qLower);
  });
}

// sort cards by last upload desc
uasort($byUser, function ($a, $b) {
  return ($b['last'] <=> $a['last']);
});

function h($s)
{
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="de">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin — Fotos & Uploads</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .shadow-soft {
      box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08);
    }

    .card-hover:hover {
      transform: translateY(-2px);
      transition: .15s ease;
    }

    .thumb {
      width: 140px;
      height: 140px;
      object-fit: cover;
    }

    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
      gap: .5rem;
    }
  </style>
</head>

<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold" href="./index.php">🧹 Admin</a>
      <div class="ms-auto d-flex align-items-center gap-3">
        <a href="./index.php" class="btn btn-outline-light btn-sm">Dashboard</a>
        <span class="navbar-text text-white small"><?= h($adminUsername) ?></span>
        <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
      <div>
        <h1 class="h4 mb-1">Fotos & Uploads</h1>
        <small class="text-muted">Nach Benutzer gruppiert, Filter nach Zeitraum</small>
      </div>
      <?php if ($userView): ?>
        <a href="fotos.php?<?= http_build_query(array_filter(['search' => $q, 'from' => $from, 'to' => $to])) ?>" class="btn btn-secondary btn-sm">← Zur Übersicht</a>
      <?php endif; ?>
    </div>

    <!-- Filter -->
    <form class="card border-0 shadow-soft mb-4" method="get" action="fotos.php">
      <div class="card-body">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label">Suche (Benutzername)</label>
            <input type="text" class="form-control" name="search" value="<?= h($q) ?>" placeholder="z.B. max.muster">
          </div>
          <div class="col-md-3">
            <label class="form-label">Von (inkl.)</label>
            <input type="date" class="form-control" name="from" value="<?= h($from) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label">Bis (inkl.)</label>
            <input type="date" class="form-control" name="to" value="<?= h($to) ?>">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100" type="submit">Filtern</button>
          </div>
        </div>
      </div>
    </form>

    <?php if ($userView): ?>
      <?php
      $u = $byUser[$userView] ?? null;
      if (!$u) {
        echo '<div class="alert alert-warning">Keine Daten für diesen Benutzer im ausgewählten Zeitraum.</div>';
        $userSets = [];
      } else {
        // alle Sets dieses Users im gefilterten Zeitraum
        $userSets = array_values(array_filter($filtered, function ($e) use ($userView) {
          return ($e['username'] ?? '') === $userView;
        }));

        // neueste Sets zuerst (nach uploaded_at)
        usort($userSets, function ($a, $b) {
          $ta = strtotime($a['uploaded_at'] ?? '') ?: 0;
          $tb = strtotime($b['uploaded_at'] ?? '') ?: 0;
          return $tb <=> $ta;
        });
      }
      ?>


      <?php if ($u): ?>
        <div class="card border-0 shadow-soft mb-3">
          <div class="card-body">
            <div class="d-flex justify-content-between flex-wrap">
              <div>
                <h5 class="mb-0"><?= h($u['username']) ?></h5>
                <small class="text-muted">
                  Fotos: <?= (int)$u['photos'] ?> · Sets: <?= (int)$u['sets'] ?>
                  <?php if ($u['last']): ?> · Letzter Upload: <?= date('d.m.Y H:i', $u['last']) ?><?php endif; ?>
                </small>
              </div>
            </div>
          </div>
        </div>

        <!-- Gallery grouped by upload sets -->
        <div class="card border-0 shadow-soft">
          <div class="card-body">
            <?php if (empty($userSets)): ?>
              <div class="text-muted">Keine Fotos im Zeitraum.</div>
            <?php else: ?>
              <?php foreach ($userSets as $setIndex => $set): ?>
                <?php
                $setTs   = strtotime($set['uploaded_at'] ?? '') ?: null;
                $files   = is_array($set['files'] ?? null) ? $set['files'] : [];
                $count   = count($files);

                // optional: Fotos innerhalb eines Sets nach taken_at / uploaded_at sortieren
                usort($files, function ($a, $b) {
                  $ta = strtotime($a['taken_at'] ?? $a['uploaded_at'] ?? '') ?: 0;
                  $tb = strtotime($b['taken_at'] ?? $b['uploaded_at'] ?? '') ?: 0;
                  return $tb <=> $ta;
                });
                ?>

                <div class="mb-4 pb-3 border-bottom">
                  <div class="d-flex justify-content-between align-items-baseline flex-wrap mb-2">
                    <div>
                      <h6 class="mb-0">
                        Upload #<?= $setIndex + 1 ?>
                      </h6>
                      <small class="text-muted">
                        <?= $setTs ? 'Hochgeladen am ' . date('d.m.Y H:i', $setTs) : 'Zeitpunkt unbekannt' ?>
                        · Fotos: <?= (int)$count ?>
                      </small>
                    </div>
                    <?php if (!empty($set['note'] ?? null)): ?>
                      <small class="text-muted fst-italic">
                        <?= h($set['note']) ?>
                      </small>
                    <?php endif; ?>
                  </div>

                  <?php if ($count === 0): ?>
                    <div class="text-muted small">Keine Fotos in diesem Set gespeichert.</div>
                  <?php else: ?>
                    <div class="grid">
                      <?php foreach ($files as $f):
                        $name = $f['stored_name'] ?? '';
                        if (!$name) continue;
                        $src = '../download.php?file=' . urlencode($name);
                      ?>
                        <a href="<?= h($src) ?>" target="_blank" rel="noopener" class="d-block">
                          <img class="thumb rounded" src="<?= h($src) ?>" alt="Foto">
                        </a>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      <?php endif; ?>

    <?php else: ?>
      <!-- Cards grouped by user -->
      <?php if (empty($byUser)): ?>
        <div class="alert alert-info">Keine Uploads für diese Filter.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($byUser as $u): ?>
            <div class="col-sm-6 col-lg-4 col-xl-3">
              <div class="card border-0 shadow-soft card-hover h-100">
                <div class="card-body d-flex flex-column">
                  <h6 class="mb-1 text-truncate" title="<?= h($u['username']) ?>"><?= h($u['username']) ?></h6>
                  <div class="text-muted small mb-2">
                    Fotos: <?= (int)$u['photos'] ?> · Sets: <?= (int)$u['sets'] ?>
                  </div>
                  <div class="mt-auto d-grid gap-2">
                    <a class="btn btn-primary btn-sm" href="fotos.php?<?= http_build_query(array_filter(['user' => $u['username'], 'search' => $q, 'from' => $from, 'to' => $to])) ?>">
                      Ansehen
                    </a>
                  </div>
                </div>
                <?php if ($u['last']): ?>
                  <div class="card-footer bg-white small text-muted">
                    Letzter Upload: <?= date('d.m.Y H:i', $u['last']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <footer class="text-center mt-5 mb-3 text-muted">
    <small>&copy; <?= date('Y') ?> Reinigungsfirma – Adminbereich</small>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>

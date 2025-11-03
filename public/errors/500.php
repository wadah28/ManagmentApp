<?php
// public/errors/500.php
http_response_code(500);
?>
<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <title>500 — Interner Fehler</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      .shadow-soft { box-shadow: 0 .5rem 1rem rgba(0,0,0,.08); }
      .big-emoji { font-size: 3.5rem; line-height: 1; }
    </style>
  </head>
  <body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/"><span class="me-1">🧹</span>Reinigungsfirma</a>
        <div class="ms-auto">
          <a href="/anmelden.php" class="btn btn-outline-light btn-sm">Anmelden</a>
        </div>
      </div>
    </nav>

    <main class="container py-5">
      <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-8">
          <div class="card border-0 shadow-soft">
            <div class="card-body p-4 p-md-5 text-center">
              <div class="big-emoji mb-3">🛠️</div>
              <h1 class="h3 mb-2">Ups — da ist etwas schiefgelaufen</h1>
              <p class="text-muted mb-4">
                Ein interner Fehler ist aufgetreten. Bitte versuche es später erneut
                oder kontaktiere das Team, wenn das Problem bestehen bleibt.
              </p>
              <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="/" class="btn btn-primary">⬅️ Zur Startseite</a>
                <a href="/anmelden.php" class="btn btn-outline-secondary">🔐 Zum Login</a>
              </div>
              <hr class="my-4">
              <small class="text-muted">Fehler-Code: 500</small>
            </div>
          </div>
        </div>
      </div>
    </main>

    <footer class="text-center text-muted my-4">
      <small>&copy; <?= date('Y') ?> Reinigungsfirma</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>

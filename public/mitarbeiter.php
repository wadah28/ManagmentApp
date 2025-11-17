<?php
// public/mitarbeiter.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

require_login('anmelden.php');

$me = current_user_email();

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Kleine eigene KPIs aus data/uploads.json
$dataFile    = __DIR__ . '/../data/uploads.json';
$mySets      = 0;           // Anzahl Upload-Sätze dieses Users
$myPhotos    = 0;           // Fotos gesamt dieses Users
$myTodaySets = 0;           // Sätze heute
$myLastTs    = 0;           // letzter Upload (Timestamp)
$today       = date('Y-m-d');

if (is_file($dataFile)) {
    $rows = json_decode(file_get_contents($dataFile), true) ?: [];
    foreach ($rows as $row) {
        if (($row['user_email'] ?? '') !== $me) continue;

        $mySets++;
        $files     = is_array($row['files'] ?? null) ? count($row['files']) : 0;
        $myPhotos += $files;

        $ts = strtotime($row['uploaded_at'] ?? '');
        if ($ts) {
            if (date('Y-m-d', $ts) === $today) $myTodaySets++;
            if ($ts > $myLastTs) $myLastTs = $ts;
        }
    }
}

// Upload-Limits anzeigen (hilfreich für Handy-Fotos)
$uploadMax = ini_get('upload_max_filesize') ?: '—';
$postMax   = ini_get('post_max_size') ?: '—';
?>
<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <title>Mitarbeiter — Dashboard &amp; Fotos</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body {
        background: radial-gradient(circle at top, #f8fafc 0, #e9ecef 40%, #dee2e6 100%);
        min-height: 100vh;
      }
      .shadow-soft { box-shadow: 0 .5rem 1rem rgba(0,0,0,.06); }
      .thumb { width: 140px; height: 140px; object-fit: cover; }
      .grid  { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px,1fr)); gap: .75rem; }
      .kpi .display-6 { line-height: 1; }
      .kpi-icon {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        background: rgba(13, 110, 253, .08);
      }
    </style>
  </head>
  <body>
    <!-- NAV -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
      <div class="container-fluid">
        <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="#">
          <span class="fs-4">🧹</span>
          <span>Mitarbeiterbereich</span>
        </a>
        <div class="ms-auto d-flex align-items-center gap-3">
          <span class="navbar-text text-white-50 small">
            <?= h($me) ?>
          </span>
          <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
      </div>
    </nav>

    <main class="container py-4">

      <!-- Headline -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
          <h1 class="h4 mb-1">Mitarbeiter-Dashboard</h1>
          <small class="text-body-secondary">
            Überblick über deine Foto-Uploads
          </small>
        </div>
        <small class="text-body-secondary">
          <?= date('d.m.Y, H:i') ?> Uhr
        </small>
      </div>

      <!-- KPIs -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="text-body-secondary small">Meine Upload-Sätze</div>
                <div class="kpi-icon">🗂</div>
              </div>
              <div class="display-6 fw-semibold"><?= (int)$mySets ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="text-body-secondary small">Meine Fotos gesamt</div>
                <div class="kpi-icon">🖼</div>
              </div>
              <div class="display-6 fw-semibold"><?= (int)$myPhotos ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="text-body-secondary small">Heute (Sätze)</div>
                <div class="kpi-icon">📅</div>
              </div>
              <div class="display-6 fw-semibold"><?= (int)$myTodaySets ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft h-100">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start mb-1">
                <div class="text-body-secondary small">Letzter Upload</div>
                <div class="kpi-icon">⏱</div>
              </div>
              <div class="display-6 fw-semibold">
                <?= $myLastTs ? date('d.m.', $myLastTs) : '—' ?>
              </div>
              <div class="text-body-secondary small">
                <?= $myLastTs ? date('H:i', $myLastTs).' Uhr' : 'Noch keine Uploads' ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Centerpiece: Foto-Aktion -->
      <div class="card border-0 shadow-soft mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <h2 class="h5 mb-1">Fotos aufnehmen &amp; senden</h2>
            <small class="text-body-secondary">
              Deine Auswahl erscheint unten als Vorschau. Einzelne Bilder kannst du vor dem Senden entfernen.
            </small>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button id="btnCamera" class="btn btn-primary" type="button">
              📷 Kamera / Galerie
            </button>
            <button id="btnSend" class="btn btn-success d-none" type="button">
              📤 Senden
            </button>
          </div>
        </div>
      </div>

      <!-- Upload-Limits -->
      <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-4">
          <div class="card border-0 shadow-soft">
            <div class="card-body">
              <h6 class="mb-2">Technische Hinweise</h6>
              <div class="small text-body-secondary">
                <div>Max. Dateigröße pro Foto (Server): <strong><?= h($uploadMax) ?></strong></div>
                <div>Max. Gesamtgröße pro Anfrage: <strong><?= h($postMax) ?></strong></div>
                <div class="mt-2">
                  Tipp: Lieber mehrere kleinere Uploads machen, wenn sehr viele Fotos anfallen.
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Preview -->
      <div class="card border-0 shadow-soft mb-4">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center gap-2">
            <h5 class="mb-0">Ausgewählte Fotos</h5>
            <span id="photoCountBadge" class="badge bg-secondary d-none"></span>
          </div>
          <small class="text-body-secondary">
            Tippe auf <span class="badge bg-danger">×</span>, um ein Foto zu entfernen.
          </small>
        </div>
        <div class="card-body">
          <div id="previewContainer" class="grid"></div>
          <div id="emptyHint" class="text-body-secondary">Noch keine Fotos ausgewählt.</div>
        </div>
      </div>

      <!-- Hidden mobile input -->
      <input
        id="mobileInput"
        type="file"
        accept="image/*"
        capture="environment"
        multiple
        class="d-none"
      >
    </main>

    <!-- Desktop Hinweis -->
    <div class="modal fade" id="desktopInfoModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Kamera nur am Handy</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body">
            Dieses Formular unterstützt die Kamera nur auf mobilen Geräten.
            Bitte öffne die Seite auf deinem Smartphone oder wähle auf dem Handy Fotos aus der Galerie.
          </div>
        </div>
      </div>
    </div>

    <!-- Bestätigen -->
    <div class="modal fade" id="confirmSendModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Fotos senden?</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body">
            Willst du die ausgewählten Fotos wirklich senden? Danach wird die Liste geleert.
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Abbrechen</button>
            <button type="button" id="btnConfirmSend" class="btn btn-primary">Ja, senden</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Meldungen -->
    <div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="messageTitle">Meldung</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body" id="messageBody">...</div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/exif-js"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        const btnCamera        = document.getElementById("btnCamera");
        const btnSend          = document.getElementById("btnSend");
        const mobileInput      = document.getElementById("mobileInput");
        const desktopModal     = document.getElementById("desktopInfoModal");
        const confirmSendModal = document.getElementById("confirmSendModal");
        const btnConfirmSend   = document.getElementById("btnConfirmSend");
        const previewContainer = document.getElementById("previewContainer");
        const emptyHint        = document.getElementById("emptyHint");
        const messageModal     = document.getElementById("messageModal");
        const messageTitle     = document.getElementById("messageTitle");
        const messageBody      = document.getElementById("messageBody");
        const photoCountBadge  = document.getElementById("photoCountBadge");

        function showPopup(title, body) {
          messageTitle.textContent = title || "Meldung";
          if (typeof body === "object") body = JSON.stringify(body, null, 2);
          messageBody.textContent = body;
          new bootstrap.Modal(messageModal).show();
        }

        window.onerror = function (msg, src, line) {
          showPopup("JavaScript-Fehler", msg + "\n" + src + ":" + line);
        };

        const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        const photos   = [];

        function updateEmptyState() {
          const hasPhotos = photos.length > 0;
          emptyHint.style.display = hasPhotos ? "none" : "block";
          btnSend.classList.toggle("d-none", !hasPhotos);

          if (hasPhotos) {
            photoCountBadge.textContent = photos.length + " Foto" + (photos.length > 1 ? "s" : "");
            photoCountBadge.classList.remove("d-none");
          } else {
            photoCountBadge.classList.add("d-none");
          }
        }

        btnCamera.addEventListener("click", function () {
          if (isMobile) {
            mobileInput.click();
          } else {
            new bootstrap.Modal(desktopModal).show();
          }
        });

        mobileInput.addEventListener("change", function () {
          const files = mobileInput.files;
          if (!files || !files.length) return;

          Array.prototype.forEach.call(files, function (file) {
            addThumbnail(file);
            const photoObj = { file: file, takenAt: null, name: file.name };
            photos.push(photoObj);
            fillExifLater(file, photoObj);
          });

          mobileInput.value = "";
          updateEmptyState();
        });

        function addThumbnail(file) {
          const url  = URL.createObjectURL(file);
          const img  = document.createElement("img");
          img.src    = url;
          img.alt    = "Foto";
          img.className = "thumb rounded border";

          const wrap = document.createElement("div");
          wrap.className = "position-relative";

          const removeBtn = document.createElement("button");
          removeBtn.type = "button";
          removeBtn.className = "btn btn-sm btn-danger position-absolute top-0 end-0 m-1";
          removeBtn.textContent = "×";
          removeBtn.title = "Entfernen";
          removeBtn.addEventListener("click", function () {
            let idx = -1;
            for (let i = 0; i < photos.length; i++) {
              if (photos[i].file === file) { idx = i; break; }
            }
            if (idx >= 0) photos.splice(idx, 1);
            wrap.remove();
            updateEmptyState();
          });

          wrap.appendChild(img);
          wrap.appendChild(removeBtn);
          previewContainer.appendChild(wrap);
        }

        function fillExifLater(file, photoObj) {
          const fallbackDate = new Date(file.lastModified).toISOString();
          if (typeof EXIF === "undefined") {
            photoObj.takenAt = fallbackDate;
            return;
          }
          EXIF.getData(file, function () {
            const dtOriginal  = EXIF.getTag(this, "DateTimeOriginal");
            const dtDigitized = EXIF.getTag(this, "CreateDate");
            photoObj.takenAt = dtOriginal || dtDigitized || fallbackDate;
          });
        }

        // Senden bestätigen
        btnSend.addEventListener("click", function () {
          new bootstrap.Modal(confirmSendModal).show();
        });

        // Wirklich senden
        btnConfirmSend.addEventListener("click", function () {
          if (photos.length === 0) {
            showPopup("Hinweis", "Keine Fotos zum Senden.");
            return;
          }
          const inst = bootstrap.Modal.getInstance(confirmSendModal);
          if (inst) inst.hide();

          const photosToSend = photos.slice(0);
          const formData     = new FormData();
          for (let i = 0; i < photosToSend.length; i++) {
            const p = photosToSend[i];
            formData.append("photos[]", p.file, p.name || ("photo-" + i + ".jpg"));
            formData.append("photos_taken_at[]", p.takenAt || "");
          }

          // UI während Upload deaktivieren
          btnSend.disabled = true;
          btnSend.textContent = "Senden…";

          const xhr = new XMLHttpRequest();
          xhr.open("POST", "upload.php", true);
          xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
              const text = xhr.responseText || "(keine Antwort)";
              try { showPopup("Server-Antwort (" + xhr.status + ")", JSON.parse(text)); }
              catch(e){ showPopup("Server-Antwort (" + xhr.status + ")", text); }

              if (xhr.status === 200) {
                previewContainer.innerHTML = "";
                photos.length = 0;
                updateEmptyState();
              }
              btnSend.disabled = false;
              btnSend.textContent = "📤 Senden";
            }
          };
          xhr.onerror = function () {
            showPopup("Fehler", "Upload fehlgeschlagen (Netzwerk / Server nicht erreichbar).");
            btnSend.disabled = false;
            btnSend.textContent = "📤 Senden";
          };
          xhr.send(formData);
        });

        updateEmptyState();
      });
    </script>
  </body>
</html>

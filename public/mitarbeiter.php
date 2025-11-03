<?php
// public/mitarbeiter.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

require_login('anmelden.php');

$me = current_user_email();

// Kleine eigene KPIs aus data/uploads.json
$dataFile = __DIR__ . '/../data/uploads.json';
$mySets = 0;           // Anzahl Upload-Sätze dieses Users
$myPhotos = 0;         // Fotos gesamt dieses Users
$myTodaySets = 0;      // Sätze heute
$myLastTs = 0;         // letzter Upload (Timestamp)
$today = date('Y-m-d');

if (is_file($dataFile)) {
    $rows = json_decode(file_get_contents($dataFile), true) ?: [];
    foreach ($rows as $row) {
        if (($row['user_email'] ?? '') !== $me) continue;
        $mySets++;
        $files = is_array($row['files'] ?? null) ? count($row['files']) : 0;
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
    <title>Mitarbeiter — Dashboard & Fotos</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      .shadow-soft { box-shadow: 0 .5rem 1rem rgba(0,0,0,.08); }
      .thumb { width: 140px; height: 140px; object-fit: cover; }
      .grid  { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px,1fr)); gap: .5rem; }
      .kpi .display-6 { line-height: 1; }
    </style>
  </head>
  <body class="bg-light">
    <!-- NAV -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="#"> Mitarbeiter</a>
        <div class="ms-auto d-flex align-items-center gap-3">
          <span class="navbar-text text-white small"><?= htmlspecialchars($me) ?></span>
          <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
      </div>
    </nav>

    <main class="container py-4">

      <!-- Headline -->
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Mitarbeiter-Dashboard</h1>
        <small class="text-muted"><?= date('d.m.Y, H:i') ?> Uhr</small>
      </div>

      <!-- KPIs -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft">
            <div class="card-body">
              <div class="text-muted small">🗂 Meine Upload-Sätze</div>
              <div class="display-6"><?= (int)$mySets ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft">
            <div class="card-body">
              <div class="text-muted small">🖼 Meine Fotos gesamt</div>
              <div class="display-6"><?= (int)$myPhotos ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft">
            <div class="card-body">
              <div class="text-muted small">📅 Heute (Sätze)</div>
              <div class="display-6"><?= (int)$myTodaySets ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="card kpi border-0 shadow-soft">
            <div class="card-body">
              <div class="text-muted small">⏱ Letzter Upload</div>
              <div class="display-6"><?= $myLastTs ? date('d.m.', $myLastTs) : '—' ?></div>
              <div class="text-muted small"><?= $myLastTs ? date('H:i', $myLastTs).' Uhr' : '' ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Centerpiece: Foto-Aktion -->
      <div class="card border-0 shadow-soft mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
          <div class="mb-2 mb-md-0">
            <h2 class="h5 mb-1">Fotos aufnehmen & senden</h2>
            <small class="text-muted">
              Deine Auswahl erscheint unten als Vorschau. Einzelne Bilder kannst du vor dem Senden entfernen. 
            </small>
          </div>
          <div class="d-flex gap-2">
            <button id="btnCamera" class="btn btn-primary" type="button">📷 Aufnehmen</button>
            <button id="btnSend" class="btn btn-success d-none" type="button">📤 Senden</button>
          </div>
        </div>
      </div>

      <!-- Preview -->
      <div class="card border-0 shadow-soft">
        <div class="card-header bg-white border-0">
          <h5 class="mb-0">Ausgewählte Fotos</h5>
        </div>
        <div class="card-body">
          <div id="previewContainer" class="grid"></div>
          <div id="emptyHint" class="text-muted">Noch keine Fotos ausgewählt.</div>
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
            Bitte öffne die Seite auf deinem Smartphone.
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
        var btnCamera        = document.getElementById("btnCamera");
        var btnSend          = document.getElementById("btnSend");
        var mobileInput      = document.getElementById("mobileInput");
        var desktopModal     = document.getElementById("desktopInfoModal");
        var confirmSendModal = document.getElementById("confirmSendModal");
        var btnConfirmSend   = document.getElementById("btnConfirmSend");
        var previewContainer = document.getElementById("previewContainer");
        var emptyHint        = document.getElementById("emptyHint");
        var messageModal     = document.getElementById("messageModal");
        var messageTitle     = document.getElementById("messageTitle");
        var messageBody      = document.getElementById("messageBody");

        function showPopup(title, body) {
          messageTitle.textContent = title || "Meldung";
          if (typeof body === "object") body = JSON.stringify(body, null, 2);
          messageBody.textContent = body;
          new bootstrap.Modal(messageModal).show();
        }

        window.onerror = function (msg, src, line) {
          showPopup("JavaScript-Fehler", msg + "\n" + src + ":" + line);
        };

        var isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        var photos   = [];

        function updateEmptyState() {
          var hasPhotos = photos.length > 0;
          emptyHint.style.display = hasPhotos ? "none" : "block";
          btnSend.classList.toggle("d-none", !hasPhotos);
        }

        btnCamera.addEventListener("click", function () {
          if (isMobile) {
            mobileInput.click();
          } else {
            new bootstrap.Modal(desktopModal).show();
          }
        });

        mobileInput.addEventListener("change", function () {
          var files = mobileInput.files;
          if (!files || !files.length) return;

          Array.prototype.forEach.call(files, function (file) {
            addThumbnail(file);
            var photoObj = { file: file, takenAt: null, name: file.name };
            photos.push(photoObj);
            fillExifLater(file, photoObj);
          });

          mobileInput.value = "";
          updateEmptyState();
        });

        function addThumbnail(file) {
          var url  = URL.createObjectURL(file);
          var img  = document.createElement("img");
          img.src  = url;
          img.alt  = "Foto";
          img.className = "thumb rounded border";

          var wrap = document.createElement("div");
          wrap.className = "position-relative";

          var removeBtn = document.createElement("button");
          removeBtn.type = "button";
          removeBtn.className = "btn btn-sm btn-danger position-absolute top-0 end-0 m-1";
          removeBtn.textContent = "×";
          removeBtn.title = "Entfernen";
          removeBtn.addEventListener("click", function () {
            var idx = -1;
            for (var i = 0; i < photos.length; i++) {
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
          var fallbackDate = new Date(file.lastModified).toISOString();
          if (typeof EXIF === "undefined") {
            photoObj.takenAt = fallbackDate;
            return;
          }
          EXIF.getData(file, function () {
            var dtOriginal  = EXIF.getTag(this, "DateTimeOriginal");
            var dtDigitized = EXIF.getTag(this, "CreateDate");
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
          var inst = bootstrap.Modal.getInstance(confirmSendModal);
          if (inst) inst.hide();

          var photosToSend = photos.slice(0);
          var formData     = new FormData();
          for (var i = 0; i < photosToSend.length; i++) {
            var p = photosToSend[i];
            formData.append("photos[]", p.file, p.name || ("photo-" + i + ".jpg"));
            formData.append("photos_taken_at[]", p.takenAt || "");
          }

          var xhr = new XMLHttpRequest();
          xhr.open("POST", "upload.php", true);
          xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
              var text = xhr.responseText || "(keine Antwort)";
              try { showPopup("Server-Antwort (" + xhr.status + ")", JSON.parse(text)); }
              catch(e){ showPopup("Server-Antwort (" + xhr.status + ")", text); }

              if (xhr.status === 200) {
                previewContainer.innerHTML = "";
                photos.length = 0;
                updateEmptyState();
              }
            }
          };
          xhr.onerror = function () {
            showPopup("Fehler", "Upload fehlgeschlagen (Netzwerk / Server nicht erreichbar).");
          };
          xhr.send(formData);
        });

        updateEmptyState();
      });
    </script>
  </body>
</html>

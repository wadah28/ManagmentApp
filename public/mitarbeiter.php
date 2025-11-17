<?php
// public/mitarbeiter.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

require_login('anmelden.php');

$me = current_username(); // vorher: current_user_email()

function h(string $s): string
{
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
    // vorher: if (($row['user_email'] ?? '') !== $me) continue;
    if (($row['username'] ?? '') !== $me) continue;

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

    .shadow-soft {
      box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .06);
    }

    .thumb {
      width: 140px;
      height: 140px;
      object-fit: cover;
    }

    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
      gap: .75rem;
    }

    .kpi .display-6 {
      line-height: 1;
    }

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
              <?= $myLastTs ? date('H:i', $myLastTs) . ' Uhr' : 'Noch keine Uploads' ?>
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
            📷 Kamera
          </button>
          <button id="btnSend" class="btn btn-success d-none" type="button">
            📤 Senden
          </button>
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
      class="d-none">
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
          Dieses Formular unterstützt nur die Kamera nur auf mobilen Geräten.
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
    document.addEventListener("DOMContentLoaded", function() {
      var btnCamera = document.getElementById("btnCamera");
      var btnSend = document.getElementById("btnSend");
      var mobileInput = document.getElementById("mobileInput");
      var desktopModal = document.getElementById("desktopInfoModal");
      var confirmSendModal = document.getElementById("confirmSendModal");
      var btnConfirmSend = document.getElementById("btnConfirmSend");
      var previewContainer = document.getElementById("previewContainer");
      var emptyHint = document.getElementById("emptyHint");
      var messageModal = document.getElementById("messageModal");
      var messageTitle = document.getElementById("messageTitle");
      var messageBody = document.getElementById("messageBody");

      // HTML escapen für technische Details
      function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function(ch) {
          switch (ch) {
            case "&":
              return "&amp;";
            case "<":
              return "&lt;";
            case ">":
              return "&gt;";
            case '"':
              return "&quot;";
            case "'":
              return "&#39;";
          }
        });
      }

      /**
       * Popup:
       * - friendlyMessage: kurze Bestätigung / Fehlermeldung für normale User
       * - details: alles Technische (Status, Rohantwort, etc.), nur sichtbar, wenn man klickt
       */
      function showPopup(title, friendlyMessage, details) {
        messageTitle.textContent = title || "Meldung";

        var html = "";
        if (friendlyMessage) {
          html += "<p>" + escapeHtml(friendlyMessage) + "</p>";
        }

        if (details) {
          var detailsText = (typeof details === "string") ?
            details :
            JSON.stringify(details, null, 2);

          var detailsId = "details-" + Date.now();

          html += '' +
            '<button type="button" class="btn btn-link p-0" ' +
            'data-bs-toggle="collapse" data-bs-target="#' + detailsId + '">' +
            'Technische Details anzeigen' +
            '</button>' +
            '<div class="collapse mt-2" id="' + detailsId + '">' +
            '  <pre class="small mb-0">' + escapeHtml(detailsText) + '</pre>' +
            '</div>';
        }

        messageBody.innerHTML = html || "<p>Keine weiteren Informationen.</p>";
        new bootstrap.Modal(messageModal).show();
      }

      // JavaScript-Fehler freundlich + technisch
      window.onerror = function(msg, src, line) {
        showPopup(
          "JavaScript-Fehler",
          "Es ist ein Fehler im Browser-Skript aufgetreten.",
          msg + "\n" + src + ":" + line
        );
      };

      var isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
      var photos = [];

      function updateEmptyState() {
        var hasPhotos = photos.length > 0;
        emptyHint.style.display = hasPhotos ? "none" : "block";
        btnSend.classList.toggle("d-none", !hasPhotos);
      }

      btnCamera.addEventListener("click", function() {
        if (isMobile) {
          mobileInput.click();
        } else {
          new bootstrap.Modal(desktopModal).show();
        }
      });

      mobileInput.addEventListener("change", function() {
        var files = mobileInput.files;
        if (!files || !files.length) return;

        Array.prototype.forEach.call(files, function(file) {
          addThumbnail(file);
          var photoObj = {
            file: file,
            takenAt: null,
            name: file.name
          };
          photos.push(photoObj);
          fillExifLater(file, photoObj);
        });

        mobileInput.value = "";
        updateEmptyState();
      });

      function addThumbnail(file) {
        var url = URL.createObjectURL(file);
        var img = document.createElement("img");
        img.src = url;
        img.alt = "Foto";
        img.className = "thumb rounded border";

        var wrap = document.createElement("div");
        wrap.className = "position-relative";

        var removeBtn = document.createElement("button");
        removeBtn.type = "button";
        removeBtn.className = "btn btn-sm btn-danger position-absolute top-0 end-0 m-1";
        removeBtn.textContent = "×";
        removeBtn.title = "Entfernen";
        removeBtn.addEventListener("click", function() {
          var idx = -1;
          for (var i = 0; i < photos.length; i++) {
            if (photos[i].file === file) {
              idx = i;
              break;
            }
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
        EXIF.getData(file, function() {
          var dtOriginal = EXIF.getTag(this, "DateTimeOriginal");
          var dtDigitized = EXIF.getTag(this, "CreateDate");
          photoObj.takenAt = dtOriginal || dtDigitized || fallbackDate;
        });
      }

      // Senden bestätigen
      btnSend.addEventListener("click", function() {
        new bootstrap.Modal(confirmSendModal).show();
      });

      // Wirklich senden (mit fetch statt XHR)
      btnConfirmSend.addEventListener("click", function() {
        if (photos.length === 0) {
          showPopup("Hinweis", "Keine Fotos zum Senden.");
          return;
        }

        var inst = bootstrap.Modal.getInstance(confirmSendModal);
        if (inst) inst.hide();

        var photosToSend = photos.slice(0);
        var formData = new FormData();
        for (var i = 0; i < photosToSend.length; i++) {
          var p = photosToSend[i];
          formData.append("photos[]", p.file, p.name || ("photo-" + i + ".jpg"));
          formData.append("photos_taken_at[]", p.takenAt || "");
        }

        // NEU: fetch statt XMLHttpRequest, Popup nur Bestätigung + optional Details
        fetch("upload.php", {
            method: "POST",
            body: formData
          })
          .then(function(response) {
            return response.text().then(function(text) {
              var details;
              try {
                var json = JSON.parse(text);
                details = {
                  status: response.status,
                  json: json
                };
              } catch (e) {
                details = {
                  status: response.status,
                  body: text
                };
              }

              if (response.ok) {
                showPopup(
                  "Upload erfolgreich",
                  "Deine Fotos wurden erfolgreich gesendet.",
                  details
                );
                // Nur bei Erfolg: Liste leeren
                previewContainer.innerHTML = "";
                photos.length = 0;
                updateEmptyState();
              } else {
                showPopup(
                  "Fehler beim Upload",
                  "Der Server hat einen Fehler zurückgegeben.",
                  details
                );
              }
            });
          })
          .catch(function(error) {
            showPopup(
              "Netzwerkfehler",
              "Upload fehlgeschlagen (Netzwerk / Server nicht erreichbar).",
              String(error)
            );
          });
      });

      updateEmptyState();
    });
  </script>

</body>

</html>

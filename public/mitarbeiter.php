<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_login('anmelden.php');
?>
<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <title>Fotos hinzufügen</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <main class="container py-4">
      <h1 class="mb-4">Fotos hinzufügen</h1>

      <button id="btnCamera" class="btn btn-primary mb-3" type="button">
        📷 Foto aufnehmen / auswählen
      </button>

      <button id="btnSend" class="btn btn-success mb-3 d-none" type="button">
        📤 Senden
      </button>

      <div id="previewContainer" class="d-flex flex-wrap gap-2"></div>

      <!-- nur Handy -->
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

    <!-- 🔔 allgemeines Popup für Fehler/Antworten -->
    <div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="messageTitle">Meldung</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
          </div>
          <div class="modal-body" id="messageBody">
            ...
          </div>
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
        var messageModal     = document.getElementById("messageModal");
        var messageTitle     = document.getElementById("messageTitle");
        var messageBody      = document.getElementById("messageBody");

        // zum Anzeigen von Meldungen
        function showPopup(title, body) {
          messageTitle.textContent = title || "Meldung";
          // wenn body JSON ist → string draus machen
          if (typeof body === "object") {
            body = JSON.stringify(body, null, 2);
          }
          messageBody.textContent = body;
          var mm = new bootstrap.Modal(messageModal);
          mm.show();
        }

        // globale Fehler sichtbar machen
        window.onerror = function (msg, src, line, col, err) {
          showPopup("JavaScript-Fehler", msg + "\n" + src + ":" + line);
        };

        var isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        var photos   = [];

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
            // anzeigen
            addThumbnail(file);

            // sofort merken
            var photoObj = {
              file: file,
              takenAt: null,
              name: file.name
            };
            photos.push(photoObj);

            // EXIF nachladen
            fillExifLater(file, photoObj);
          });

          // iOS reset
          mobileInput.value = "";

          if (photos.length > 0) {
            btnSend.classList.remove("d-none");
          }
        });

        function addThumbnail(file) {
          var url = URL.createObjectURL(file);
          var img = document.createElement("img");
          img.src = url;
          img.alt = "Foto";
          img.className = "img-thumbnail";
          img.style.maxWidth = "140px";
          img.style.maxHeight = "140px";
          previewContainer.appendChild(img);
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
            photoObj.takenAt  = dtOriginal || dtDigitized || fallbackDate;
          });
        }

        // "Senden" -> nur Modal anzeigen
        btnSend.addEventListener("click", function () {
          var cm = new bootstrap.Modal(confirmSendModal);
          cm.show();
        });

        // "Ja, senden"
        btnConfirmSend.addEventListener("click", function () {
          if (photos.length === 0) {
            showPopup("Hinweis", "Keine Fotos zum Senden.");
            return;
          }

          // Modal schließen
          var inst = bootstrap.Modal.getInstance(confirmSendModal);
          if (inst) inst.hide();

          // Snapshot
          var photosToSend = photos.slice(0);
          var formData     = new FormData();

          for (var i = 0; i < photosToSend.length; i++) {
            var p = photosToSend[i];
            formData.append("photos[]", p.file, p.name || ("photo-" + i + ".jpg"));
            formData.append("photos_taken_at[]", p.takenAt || "");
          }

          // XHR
          var xhr = new XMLHttpRequest();
          xhr.open("POST", "upload.php", true);
          xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
              // wir zeigen IMMER das, was der Server geschickt hat
              var text = xhr.responseText || "(keine Antwort)";
              // versuch JSON zu parsen
              try {
                var obj = JSON.parse(text);
                showPopup("Server-Antwort (" + xhr.status + ")", JSON.stringify(obj, null, 2));
              } catch (e) {
                showPopup("Server-Antwort (" + xhr.status + ")", text);
              }

              if (xhr.status === 200) {
                // nur dann leeren
                previewContainer.innerHTML = "";
                photos.length = 0;
                btnSend.classList.add("d-none");
              }
            }
          };
          xhr.onerror = function () {
            showPopup("Fehler", "Upload fehlgeschlagen (Netzwerk / CORS / Server nicht erreichbar).");
          };
          xhr.send(formData);
        });
      });
    </script>
  </body>
</html>

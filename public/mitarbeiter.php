<!doctype html>
<html lang="de">
  <head>
    <meta charset="utf-8">
    <title>Foto hinzufügen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">
    <div class="container py-4">
      <h1 class="mb-4">Foto hinzufügen</h1>

      <!-- ⬇️ kein data-bs-toggle mehr -->
      <button id="btnCamera" class="btn btn-primary" type="button">
        📷 Kamera
      </button>

      <!-- Vorschau -->
      <img id="preview" class="img-fluid rounded d-none mt-3" alt="Preview">

      <!-- Kamera-Modal (nur Desktop / Geräte mit Kamera) -->
      <div class="modal fade" id="cameraModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Kamera</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
            </div>
            <div class="modal-body text-center">
              <video id="video" autoplay playsinline class="w-100 bg-dark rounded d-none" style="max-height: 320px;"></video>
              <p id="noCamMsg" class="text-muted d-none mt-3">
                Keine Kamera verfügbar.
              </p>
            </div>
            <div class="modal-footer">
              <button id="btnSnap" class="btn btn-primary d-none" type="button">📸 Foto aufnehmen</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ⬇️ nur für PHONE -->
      <input
        id="mobileInput"
        type="file"
        accept="image/*"
        capture="environment"
        class="d-none"
      >
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      const btnCamera   = document.getElementById("btnCamera");
      const preview     = document.getElementById("preview");
      const video       = document.getElementById("video");
      const btnSnap     = document.getElementById("btnSnap");
      const noCamMsg    = document.getElementById("noCamMsg");
      const mobileInput = document.getElementById("mobileInput");
      const cameraModal = document.getElementById("cameraModal");
      let stream = null;

      // simple mobile check
      const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);

      // 1) button click
      btnCamera.addEventListener("click", () => {
        if (isMobile) {
          // 📱 direkt nativen Dialog öffnen
          mobileInput.click();
        } else {
          // 💻 Desktop: Modal öffnen
          const modal = new bootstrap.Modal(cameraModal);
          modal.show();
        }
      });

      // 2) mobile selected photo
      mobileInput.addEventListener("change", () => {
        const file = mobileInput.files[0];
        if (!file) return;
        const url = URL.createObjectURL(file);
        preview.src = url;
        preview.classList.remove("d-none");
      });

      // 3) when modal shown -> try camera
      cameraModal.addEventListener("shown.bs.modal", async () => {
        // reset state
        video.classList.add("d-none");
        btnSnap.classList.add("d-none");
        noCamMsg.classList.add("d-none");

        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
          try {
            stream = await navigator.mediaDevices.getUserMedia({
              video: { facingMode: "environment" }
            });
            video.srcObject = stream;
            video.classList.remove("d-none");
            btnSnap.classList.remove("d-none");
            return;
          } catch (err) {
            console.log("Kamera-Fehler:", err);
          }
        }

        // no camera on desktop
        noCamMsg.classList.remove("d-none");
      });

      // 4) snapshot from video (desktop)
      btnSnap.addEventListener("click", () => {
        if (!video.srcObject) return;

        const canvas = document.createElement("canvas");
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext("2d");
        ctx.drawImage(video, 0, 0);

        preview.src = canvas.toDataURL("image/jpeg", 0.9);
        preview.classList.remove("d-none");

        const modal = bootstrap.Modal.getInstance(cameraModal);
        modal.hide();

        if (stream) {
          stream.getTracks().forEach(t => t.stop());
          stream = null;
        }
      });

      // 5) stop cam when modal closed
      cameraModal.addEventListener("hidden.bs.modal", () => {
        if (stream) {
          stream.getTracks().forEach(t => t.stop());
          stream = null;
        }
        video.srcObject = null;
      });
    </script>
  </body>
</html>

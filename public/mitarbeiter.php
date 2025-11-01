<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <title>Foto hinzufügen</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
  </head>
  <body class="bg-light">
    <div class="container py-4">
      <h1 class="mb-4">Foto hinzufügen</h1>

      <div class="d-flex gap-2 mb-3">
        <button id="btnCamera" class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cameraModal">
          📷 Kamera
        </button>
      </div>

      <!-- Verstecktes file input: iPhone-Fallback -->
      <input
        id="fileInput"
        type="file"
        accept="image/*"
        capture="environment"
        class="d-none"
      >

      <!-- Vorschau -->
      <img id="preview" class="img-fluid rounded d-none" alt="Preview">

      <!-- Kamera-Modal -->
      <div class="modal fade" id="cameraModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Kamera</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
            </div>
            <div class="modal-body text-center">
              <video id="video" autoplay playsinline class="w-100 bg-dark rounded" style="max-height: 320px;"></video>
              <p id="noCamMsg" class="text-muted d-none mt-3">
                Kamera nicht verfügbar – bitte Foto auswählen.
              </p>
            </div>
            <div class="modal-footer">
              <button id="btnSnap" class="btn btn-primary" type="button">Foto aufnehmen</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
      const preview = document.getElementById("preview");
      const video = document.getElementById("video");
      const btnSnap = document.getElementById("btnSnap");
      const fileInput = document.getElementById("fileInput");
      const noCamMsg = document.getElementById("noCamMsg");
      const cameraModal = document.getElementById('cameraModal');

      // Wenn User im Fallback ein Foto auswählt → anzeigen
      fileInput.addEventListener("change", () => {
        const file = fileInput.files[0];
        if (!file) return;
        const url = URL.createObjectURL(file);
        preview.src = url;
        preview.classList.remove("d-none");
        // Modal schließen, falls offen
        const modal = bootstrap.Modal.getInstance(cameraModal);
        if (modal) modal.hide();
      });

      // Modal geöffnet → Kamera versuchen
      cameraModal.addEventListener('shown.bs.modal', async () => {
        // versuche getUserMedia
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
          try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: true });
            video.srcObject = stream;
            video.classList.remove("d-none");
            noCamMsg.classList.add("d-none");
            return;
          } catch (err) {
            // iOS über HTTP: hier landen wir meistens
            console.log("getUserMedia failed:", err);
          }
        }

        // Fallback: zeige Meldung und öffne Datei-Dialog vom Handy
        video.classList.add("d-none");
        noCamMsg.classList.remove("d-none");
        // Direkt Dateiauswahl triggern (iPhone zeigt Kamera an)
        fileInput.click();
      });

      // Foto aus Video “schnappen” (nur wenn wir wirklich ein Video haben)
      btnSnap.addEventListener("click", () => {
        if (!video.srcObject) {
          // kein Stream → einfach Fallback nutzen
          fileInput.click();
          return;
        }

        const canvas = document.createElement("canvas");
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext("2d");
        ctx.drawImage(video, 0, 0);

        preview.src = canvas.toDataURL("image/jpeg", 0.9);
        preview.classList.remove("d-none");

        const modal = bootstrap.Modal.getInstance(cameraModal);
        modal.hide();

        // Kamera stoppen
        const stream = video.srcObject;
        if (stream) stream.getTracks().forEach(t => t.stop());
      });

      // Modal geschlossen → Kamera stoppen
      cameraModal.addEventListener('hidden.bs.modal', () => {
        const stream = video.srcObject;
        if (stream) stream.getTracks().forEach(t => t.stop());
        video.srcObject = null;
      });
    </script>
  </body>
</html>

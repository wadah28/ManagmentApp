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
        <!-- <button id="btnPick" class="btn btn-outline-secondary" type="button">
           Foto auswählen
        </button> -->
        <button id="btnCamera" class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cameraModal">
          📷 Kamera
        </button>
      </div>

      <!-- Verstecktes file input -->
      <input
        id="fileInput"
        type="file"
        accept="image/*"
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
            </div>
            <div class="modal-footer">
              <button id="btnSnap" class="btn btn-primary" type="button">Foto aufnehmen</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bootstrap Bundle (mit Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
      // const btnPick = document.getElementById("btnPick");
      // const fileInput = document.getElementById("fileInput");
      const preview = document.getElementById("preview");
      const video = document.getElementById("video");
      const btnSnap = document.getElementById("btnSnap");

      // 1) Normaler Dateipicker
      // btnPick.addEventListener("click", () => fileInput.click());

      // fileInput.addEventListener("change", () => {
      //   const file = fileInput.files[0];
      //   if (!file) return;
      //   const url = URL.createObjectURL(file);
      //   preview.src = url;
      //   preview.classList.remove("d-none");
      // });

      // 2) Kamera starten, wenn Modal aufgeht
      const cameraModal = document.getElementById('cameraModal');
      cameraModal.addEventListener('shown.bs.modal', async () => {
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
          try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: true });
            video.srcObject = stream;
          } catch (err) {
            alert("Kamera nicht verfügbar. Bitte Datei auswählen.");
          }
        } else {
          alert("Kamera wird von diesem Browser nicht unterstützt.");
        }
      });

      // 3) Foto aus Video “schnappen”
      btnSnap.addEventListener("click", () => {
        const canvas = document.createElement("canvas");
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext("2d");
        ctx.drawImage(video, 0, 0);

        // Vorschau setzen
        preview.src = canvas.toDataURL("image/jpeg", 0.9);
        preview.classList.remove("d-none");

        // Modal schließen
        const modal = bootstrap.Modal.getInstance(cameraModal);
        modal.hide();

        // Kamera stoppen
        const stream = video.srcObject;
        if (stream) {
          stream.getTracks().forEach(t => t.stop());
        }
      });

      // Kamera beim Schließen stoppen
      cameraModal.addEventListener('hidden.bs.modal', () => {
        const stream = video.srcObject;
        if (stream) {
          stream.getTracks().forEach(t => t.stop());
        }
      });
    </script>
  </body>
</html>

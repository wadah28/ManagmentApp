<?php
// public/upload.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo "not logged in";
    exit;
}

$userEmail = current_user_email();

// Client hat nichts geschickt?
if (empty($_FILES['photos'])) {
    http_response_code(400);
    echo "no files";
    exit;
}

/*
 * 1) Upload-Verzeichnis
 *    Du sagst: "uploads ist outside as it is serverside"
 *    → also: /projekt-reinigungsfirma/uploads  (eine Ebene über public)
 *
 *    Falls du dir irgendwann in config.php sowas definierst:
 *    define('UPLOAD_DIR', __DIR__ . '/../uploads');
 *    dann nehmen wir das, sonst Standard.
 */
$uploadDir = defined('UPLOAD_DIR_IMG')
    ? UPLOAD_DIR_IMG
    : __DIR__ . '/../uploads';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

/*
 * 2) Datenverzeichnis (JSON) – auch außerhalb public
 */
$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}
$jsonFile = $dataDir . '/uploads.json';

/*
 * 3) vorhandene JSON-Daten laden
 */
$allUploads = [];
if (is_file($jsonFile)) {
    $jsonContent = file_get_contents($jsonFile);
    if ($jsonContent !== false && $jsonContent !== '') {
        $decoded = json_decode($jsonContent, true);
        if (is_array($decoded)) {
            $allUploads = $decoded;
        }
    }
}

/*
 * Hilfsfunktion: BSSID-ähnlichen Namen erzeugen
 */
function make_bssid_like_name(string $email, int $index, string $ext): string {
    $seed = $email . microtime(true) . $index . random_int(0, 999999);
    $hash = substr(sha1($seed), 0, 12);   // 12 hex chars, looks like MAC
    $ext  = ltrim($ext, '.');
    return $hash . '.' . $ext;
}

$filesMeta = [];

foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
    $err = $_FILES['photos']['error'][$i];

    // Upload-Fehler?
    if ($err !== UPLOAD_ERR_OK) {
        $filesMeta[] = [
            'error'     => $err,
            'error_msg' => upload_error_message($err),
        ];
        continue;
    }

    if (!is_uploaded_file($tmp)) {
        $filesMeta[] = [
            'error'     => 'not_uploaded_file',
            'error_msg' => 'tmp file was not an uploaded file',
        ];
        continue;
    }

    // Originalname + Extension
    $origName = $_FILES['photos']['name'][$i] ?: ('photo-' . $i . '.jpg');
    $ext      = pathinfo($origName, PATHINFO_EXTENSION);
    if ($ext === '') {
        $ext = 'jpg';
    }

    // unser eindeutiger “BSSID”-Name
    $storedName = make_bssid_like_name($userEmail, $i, $ext);
    $dest       = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $storedName;

    // falls der Name zufällig existiert → paar mal neu versuchen
    $tries = 0;
    while (file_exists($dest) && $tries < 5) {
        $storedName = make_bssid_like_name($userEmail, $i + $tries + 1, $ext);
        $dest       = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $storedName;
        $tries++;
    }

    // Datei verschieben
    move_uploaded_file($tmp, $dest);

    // Datum vom Client
    $takenAt = $_POST['photos_taken_at'][$i] ?? '';

    // Wir speichern im JSON KEINEN public-URL, weil das ja außerhalb liegt.
    // Stattdessen: Dateiname + serverseitiger Pfad
    $filesMeta[] = [
        'original_name' => $origName,
        'stored_name'   => $storedName,
        'server_path'   => $dest,       // absoluter/relativer Serverpfad
        'taken_at'      => $takenAt,
        'error'         => 0,
    ];
}

/*
 * Prüfen, ob wenigstens 1 Datei geklappt hat
 */
$ok = false;
foreach ($filesMeta as $fm) {
    if (isset($fm['error']) && $fm['error'] === 0) {
        $ok = true;
        break;
    }
}

if (!$ok) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'msg'    => 'no valid files – maybe too big or wrong tmp file',
        'files'  => $filesMeta,
        'limits' => [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size'       => ini_get('post_max_size'),
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/*
 * neuen Eintrag anhängen
 */
$allUploads[] = [
    'uploaded_at' => date('Y-m-d H:i:s'),
    'user_email'  => $userEmail,
    'files'       => $filesMeta,
];

/*
 * zurückschreiben
 */
file_put_contents(
    $jsonFile,
    json_encode($allUploads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status' => 'ok',
    'saved'  => $filesMeta,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);


// ================= helper =================
function upload_error_message(int $code): string {
    return match ($code) {
        UPLOAD_ERR_INI_SIZE   => 'Datei ist größer als upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE  => 'Datei ist größer als MAX_FILE_SIZE im Formular',
        UPLOAD_ERR_PARTIAL    => 'Datei wurde nur teilweise hochgeladen',
        UPLOAD_ERR_NO_FILE    => 'Keine Datei hochgeladen',
        UPLOAD_ERR_NO_TMP_DIR => 'Kein temporäres Verzeichnis vorhanden',
        UPLOAD_ERR_CANT_WRITE => 'Fehler beim Schreiben der Datei',
        UPLOAD_ERR_EXTENSION  => 'Upload durch Erweiterung gestoppt',
        default               => 'Unbekannter Upload-Fehler',
    };
}

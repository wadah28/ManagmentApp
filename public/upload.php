<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo "not logged in";
    exit;
}

$username = current_username();

// Keine Dateien?
if (empty($_FILES['photos'])) {
    http_response_code(400);
    echo "no files";
    exit;
}

// Upload-Verzeichnis
$uploadDir = defined('UPLOAD_DIR_IMG')
    ? UPLOAD_DIR_IMG
    : __DIR__ . '/uploads';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);

$jsonFile = $dataDir . '/uploads.json';

// Bestehende Uploads laden
$allUploads = is_file($jsonFile)
    ? (json_decode(file_get_contents($jsonFile), true) ?: [])
    : [];

// Hilfsfunktion: Dateiname生成
function make_name(string $user, int $i, string $ext) {
    $seed = $user . microtime(true) . $i . random_int(0,999999);
    return substr(sha1($seed), 0, 12) . "." . ltrim($ext,'.');
}

$filesClean = []; // nur minimal gespeichert!

foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
    if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) {
        continue;
    }
    if (!is_uploaded_file($tmp)) continue;

    // Extension
    $orig = $_FILES['photos']['name'][$i];
    $ext  = pathinfo($orig, PATHINFO_EXTENSION) ?: "jpg";

    // Neues Hash-Filename
    $stored = make_name($username, $i, $ext);
    $dest   = $uploadDir . "/" . $stored;

    move_uploaded_file($tmp, $dest);

    // Minimales File-Objekt
    $filesClean[] = [
        "stored_name" => $stored,
        "taken_at" => $_POST['photos_taken_at'][$i] ?? ""
    ];
}

// nichts geklappt?
if (empty($filesClean)) {
    http_response_code(400);
    echo json_encode(["status"=>"error","msg"=>"no valid files"]);
    exit;
}

// Eintrag anhängen — MINIMAL
$allUploads[] = [
    "uploaded_at" => date("Y-m-d H:i:s"),
    "username"    => $username,
    "files"       => $filesClean
];

// JSON speichern
file_put_contents(
    $jsonFile,
    json_encode($allUploads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo json_encode([
    "status" => "ok",
    "saved"  => $filesClean
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

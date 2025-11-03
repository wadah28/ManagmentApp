<?php
// public/download.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ .'/../includes/auth.php';

// nur eingeloggte Nutzer, oder nur Admin – wie du magst
require_login();         // oder: require_role('admin');

$file = $_GET['file'] ?? '';

// sehr simple Whitelist: nur sichere Dateinamen
if ($file === '' || !preg_match('/^[A-Za-z0-9.-]+$/', $file)) {
    http_response_code(400);
    echo 'Ungültiger Dateiname.';
    exit;
}

// Pfad in uploads (liegt außerhalb von public/)
$path = __DIR__ . '/uploads/' . $file;

if (!is_file($path)) {
    http_response_code(404);
    echo 'Datei nicht gefunden.';
    exit;
}

// MIME-Typ bestimmen
$mime = function_exists('mime_content_type')
    ? mime_content_type($path)
    : 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . basename($file) . '"');
header('X-Content-Type-Options: nosniff');

readfile($path);
exit;
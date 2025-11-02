<?php
// includes/users_storage.php
// Saubere, sichere Lese/Schreib-Funktionen für data/users.json
define('USERS_FILE', __DIR__ . '/../data/users.json');

function load_users(?string $path = null) : array {
    $path = $path ?? USERS_FILE;
    if (!file_exists($path)) return [];
    $json = @file_get_contents($path);
    if ($json === false) return [];
    $arr = json_decode($json, true);
    return is_array($arr) ? $arr : [];
}

function save_users(array $users, ?string $path = null) : bool {
    $path = $path ?? USERS_FILE;
    $dir = dirname($path);

    if (!is_dir($dir)) {
        if (!mkdir($dir, 0750, true)) return false;
    }

    $tmp = tempnam($dir, 'ujson_');
    if ($tmp === false) return false;

    $json = json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) { @unlink($tmp); return false; }

    $fp = @fopen($tmp, 'c');
    if ($fp === false) { @unlink($tmp); return false; }

    if (!flock($fp, LOCK_EX)) { fclose($fp); @unlink($tmp); return false; }
    ftruncate($fp, 0);
    $written = fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    if ($written === false) { @unlink($tmp); return false; }

    if (!rename($tmp, $path)) { @unlink($tmp); return false; }

    @chmod($path, 0640);
    return true;
}
?>
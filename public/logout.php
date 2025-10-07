<?php
// public/logout.php (einfache Variante)
session_start();

// Alle Session-Daten löschen
$_SESSION = [];

// Cookie löschen wenn gesetzt
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Zur Login-Seite weiterleiten
header('Location: anmelden.php');
exit;
?>